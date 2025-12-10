<?php

// declare(strict_types=1);

namespace App\Controller\Finanzas;

use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Viaje;
use App\Entity\Gasto;
use App\Entity\AportacionBote;

use App\Form\GastoForm;

use App\Repository\UsuarioRepository;
use App\Repository\ViajeRepository;
use App\Repository\ParticipanteRepository;
use App\Repository\GastoRepository;
use App\Repository\AportacionBoteRepository;
use App\Repository\ActividadRepository;
use App\Repository\AlojamientoRepository;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

use Ramsey\Uuid\Uuid;

use Psr\Log\LoggerInterface;
use App\Service\PermisosViajeService;


#[Route('/finanzas', name: 'finanzas_')]
#[IsGranted('ROLE_USER')]
class FinanzasController extends AbstractController {
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ViajeRepository $viajeRepository,
        private ParticipanteRepository $participanteRepository,
        private UsuarioRepository $usuarioRepository,
        private LoggerInterface $logger,
        private GastoRepository $gastoRepository,
        private AportacionBoteRepository $aportacionBoteRepository,
        private ActividadRepository $actividadRepository,
        private AlojamientoRepository $alojamientoRepository,
        private PermisosViajeService $permisosViajeService,
    ) {
    }


    /**
     * Vista principal/índice de finanzas del viaje
     */
    #[Route('/{id}', name: 'index')]
    public function index(string $id): Response {

        $userIdentifier = $this->getUser()->getUserIdentifier();

        // Obtener usuario autenticado
        $usuario = $this->usuarioRepository->findOneBy(['username' => $userIdentifier]);
        if (!$usuario) {
            $this->logger->warning('[FinanzasController->index] Usuario no autenticado, redirigiendo al home.');
            return $this->redirectToRoute('home');
        }

        // Verificar que el viaje existe y el usuario tiene permisos
        $viaje = $this->viajeRepository->find($id);
        if (!$viaje) {
            $this->logger->error('[FinanzasController->index] El viaje solicitado no existe.');
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        $perm = $this->permisosViajeService->verificarPermisos($viaje, 'participante');
        if (!isset($perm['success']) || !$perm['success']) {
            $this->logger->warning('[FinanzasController->index] Usuario no tiene acceso al viaje');
            $this->addFlash('error', $perm['error'] ?? 'No tienes acceso a este viaje.');
            return $this->redirectToRoute('home');
        }

        $totalGastos =  $this->gastoRepository->calcularTotalGastos($id);
        $totalBote = $this->aportacionBoteRepository->calcularTotalBote($id);
        $gastosPorCategoria = $this->gastoRepository->calcularGastosPorCategoria($id);
        $gastosPorUsuario = $this->gastoRepository->calcularGastosPorUsuario($id);
        $aportacionesPorUsuario = $this->aportacionBoteRepository->calcularAportacionesPorUsuario($id);
        $aportaciones = $this->aportacionBoteRepository->findBy(['viaje' => $viaje]);

        // Obtener gastos para calcular total compartidos
        $gastos = $this->gastoRepository->findPorViaje($id);
        $totalGastosCompartidos = 0;
        foreach ($gastos as $gasto) {
            if ($gasto->isEsCompartido()) {
                $totalGastosCompartidos += (float) $gasto->getImporte();
            }
        }

        // Calcular presupuesto estimado automático (igual que en presupuesto)
        $participantes = $this->participanteRepository->findParticipantesAceptados($id);
        $numParticipantes = max(count($participantes), 1);

        $actividades = $this->actividadRepository->findBy(['viaje' => $viaje]);
        $alojamientos = $this->alojamientoRepository->findBy(['viaje' => $viaje]);

        // Calcular presupuesto de actividades por persona
        $presupuestoActividadesPorPersona = 0;
        foreach ($actividades as $actividad) {
            $precio = $actividad->getCosteReal() ?? $actividad->getPrecioEstimado();
            if ($precio !== null && $precio !== '') {
                $presupuestoActividadesPorPersona += (float) $precio;
            }
        }

        // Calcular presupuesto de alojamientos por persona
        $presupuestoAlojamientosPorPersona = 0;
        foreach ($alojamientos as $alojamiento) {
            $precio = $alojamiento->getCosteReal() ?? $alojamiento->getPrecioEstimado();
            if ($precio !== null && $precio !== '') {
                $presupuestoAlojamientosPorPersona += (float) $precio;
            }
        }

        $presupuestoPorPersona = $presupuestoActividadesPorPersona + $presupuestoAlojamientosPorPersona;
        $presupuestoTotalCalculado = $presupuestoPorPersona * $numParticipantes;

        // Actualizar el presupuesto total en la entidad viaje
        $viaje->setPresupuestoTotal((string)$presupuestoTotalCalculado);
        $this->entityManager->flush();

        // Calcular balance por usuario (lo que pagó vs lo que debe)
        $participantes = $this->participanteRepository->findParticipantesAceptados($id);
        $numParticipantes = count($participantes);

        // Calcular balance por usuario
        $balances = [];
        foreach ($participantes as $participante) {
            $usuario = $participante->getUsuario();
            $usuarioId = $usuario->getId();

            $gastoPagado = 0;
            $aportacionHecha = 0;

            // Buscar gasto pagado por el usuario
            foreach ($gastosPorUsuario as $gastoUser) {
                if ($gastoUser['id'] === $usuarioId) {
                    $gastoPagado = (float) $gastoUser['total_pagado'];
                    break;
                }
            }

            // Buscar aportación hecha por el usuario
            foreach ($aportacionesPorUsuario as $aportUser) {
                if ($aportUser['id'] === $usuarioId) {
                    $aportacionHecha = (float) $aportUser['total_aportado'];
                    break;
                }
            }

            // Cálculo del balance
            $gastoCompartidoProporcion = $numParticipantes > 0 ? $totalGastosCompartidos / $numParticipantes : 0;
            $balance = $gastoPagado + $aportacionHecha - $gastoCompartidoProporcion;

            $balances[] = [
                'usuario' => $usuario,
                'gastoPagado' => $gastoPagado,
                'aportacionHecha' => $aportacionHecha,
                'debeRecibirPagar' => $balance,
                'estado' => $balance > 0 ? 'acreedor' : ($balance < 0 ? 'deudor' : 'equilibrado')
            ];
        }

        // Renderizar vista principal de finanzas
        $this->logger->info('[FinanzasController->index] Renderizando vista principal de finanzas para el viaje ID ' . $id);
        $esAdminResp = $this->permisosViajeService->esAdmin($viaje);
        $esAdmin = isset($esAdminResp['isAdmin']) && $esAdminResp['isAdmin'];
        return $this->render('finanzas/index.html.twig', [
            'title' => 'Finanzas',
            'viaje' => $viaje,
            'totalGastos' => $totalGastos,
            'totalBote' => $totalBote,
            'gastosPorCategoria' => $gastosPorCategoria,
            'balances' => $balances,
            'aportaciones' => $aportaciones,
            'presupuestoTotalCalculado' => $presupuestoTotalCalculado,
            'esAdmin' => $esAdmin,
        ]);
    }


    /**
     * Gestión del presupuesto del viaje
     * Los precios de actividades y alojamientos son POR PERSONA
     */
    #[Route('/{id}/presupuesto', name: 'presupuesto', methods: ['GET'])]
    public function presupuesto(string $id): Response {

        $userIdentifier = $this->getUser()->getUserIdentifier();
        $usuario = $this->usuarioRepository->findOneBy(['username' => $userIdentifier]);
        if (!$usuario) {
            $this->logger->warning('[FinanzasController->presupuesto] Usuario no autenticado, redirigiendo al home.');
            return $this->redirectToRoute('home');
        }

        $viaje = $this->viajeRepository->find($id);
        if (!$viaje) {
            $this->logger->error('[FinanzasController->presupuesto] El viaje solicitado no existe.');
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        $perm = $this->permisosViajeService->verificarPermisos($viaje, 'participante');
        if (!isset($perm['success']) || !$perm['success']) {
            $this->logger->warning('[FinanzasController->presupuesto] Usuario no tiene acceso al viaje');
            $this->addFlash('error', $perm['error'] ?? 'No tienes acceso a este viaje.');
            return $this->redirectToRoute('home');
        }

        // Obtener número de participantes aceptados
        $participantes = $this->participanteRepository->findParticipantesAceptados($id);
        $numParticipantes = max(count($participantes), 1); // Mínimo 1 para evitar división por 0

        // Calcular presupuesto estimado automático (actividades + alojamientos) POR PERSONA
        $actividades =  $this->actividadRepository->findBy(['viaje' => $viaje]);
        $alojamientos = $this->alojamientoRepository->findBy(['viaje' => $viaje]);

        // Presupuesto de actividades por persona
        $presupuestoActividadesPorPersona = 0;
        $numActividades = 0;
        foreach ($actividades as $actividad) {
            $precio = $actividad->getCosteReal() ?? $actividad->getPrecioEstimado();
            if ($precio !== null && $precio !== '') {
                $presupuestoActividadesPorPersona += (float) $precio;
                $numActividades++;
            }
        }

        // Presupuesto de alojamientos por persona
        $presupuestoAlojamientosPorPersona = 0;
        $numAlojamientos = 0;
        foreach ($alojamientos as $alojamiento) {
            $precio = $alojamiento->getCosteReal() ?? $alojamiento->getPrecioEstimado();
            if ($precio !== null && $precio !== '') {
                $presupuestoAlojamientosPorPersona += (float) $precio;
                $numAlojamientos++;
            }
        }

        // Total por persona
        $presupuestoPorPersona = $presupuestoActividadesPorPersona + $presupuestoAlojamientosPorPersona;

        // Total del viaje (precio por persona × número de participantes)
        $presupuestoTotal = $presupuestoPorPersona * $numParticipantes;


        $this->logger->info('[FinanzasController->presupuesto] Renderizando vista de presupuesto para el viaje ID ' . $id);
        $esAdminResp = $this->permisosViajeService->esAdmin($viaje);
        $esAdmin = isset($esAdminResp['isAdmin']) && $esAdminResp['isAdmin'];
        return $this->render('finanzas/presupuesto.html.twig', [
            'viaje' => $viaje,
            'numActividades' => $numActividades,
            'numAlojamientos' => $numAlojamientos,
            'presupuestoActividadesPorPersona' => $presupuestoActividadesPorPersona,
            'presupuestoAlojamientosPorPersona' => $presupuestoAlojamientosPorPersona,
            'presupuestoPorPersona' => $presupuestoPorPersona,
            'numParticipantes' => $numParticipantes,
            'presupuestoTotal' => $presupuestoTotal,
            'esAdmin' => $esAdmin,
        ]);
    }


    /**
     * Vista de la cartera de gastos del viaje
     */
    #[Route('/{id}/cartera', name: 'cartera')]
    public function cartera(string $id): Response {

        $userIdentifier = $this->getUser()->getUserIdentifier();
        $usuario = $this->usuarioRepository->findOneBy(['username' => $userIdentifier]);
        if (!$usuario) {
            $this->logger->warning('[FinanzasController->cartera] Usuario no autenticado, redirigiendo al home.');

            $this->logger->warning('[FinanzasController->cartera] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }
        $viaje = $this->viajeRepository->find($id);
        if (!$viaje) {
            $this->logger->error('[FinanzasController->cartera] El viaje solicitado no existe.');
            $this->addFlash('error', 'El viaje solicitado no existe.');

            $this->logger->warning('[FinanzasController->cartera] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }

        $perm = $this->permisosViajeService->verificarPermisos($viaje, 'participante');
        if (!isset($perm['success']) || !$perm['success']) {
            $this->logger->warning('[FinanzasController->cartera] Usuario no tiene acceso al viaje');
            $this->addFlash('error', $perm['error'] ?? 'No tienes acceso a este viaje.');
            return $this->redirectToRoute('home');
        }

        $gastos = $this->gastoRepository->findPorViaje($id);
        $totalGastos = $this->gastoRepository->calcularTotalGastos($id);


        $gastosPorUsuario = $this->gastoRepository->calcularGastosPorUsuario($id);
        $gastosPorCategoria = $this->gastoRepository->calcularGastosPorCategoria($id);
        $gastosCompartidos = $this->gastoRepository->findGastosCompartidos($id);

        // Calcular distribución de gastos compartidos
        $participantes = $this->participanteRepository->findParticipantesAceptados($id);
        $numParticipantes = count($participantes);
        $totalCompartido = array_sum(array_map(fn($g) => (float)$g->getImporte(), $gastosCompartidos));
        $gastoPorPersona = $numParticipantes > 0 ? $totalCompartido / $numParticipantes : 0;

        // Preparar estadísticas
        $estadisticas = [
            'por_categoria' => []
        ];
        foreach ($gastosPorCategoria as $cat) {
            $estadisticas['por_categoria'][$cat['categoria']] = [
                'cantidad' => $cat['cantidad'] ?? 0,
                'total' => $cat['total'] ?? 0
            ];
        }

        // Calcular gastos totales por participante (todos los gastos que haya pagado)
        $balances = [];
        foreach ($participantes as $participante) {
            $usuario = $participante->getUsuario();

            // Usar método del repositorio para obtener el total de gastos pagados por el usuario en este viaje
            $totalGastos = $this->gastoRepository->getTotalGastosPagadosPorUsuarioEnViaje($viaje, $usuario);

            $balances[] = [
                'usuario' => $usuario,
                'totalPagado' => (float) $totalGastos,
            ];
        }

        // Agregar Bote común como "participante" usando repositorio
        $totalGastosBote = $this->gastoRepository->getTotalPagadoConBoteEnViaje($viaje);

        $balances[] = [
            'usuario' => (object)['nombre' => 'Bote común'],
            'totalGastado' => (float) $totalGastosBote
        ];

        // Agregar Gastos compartidos como "participante" usando repositorio
        $totalGastosCompartidos = $this->gastoRepository->getTotalGastosCompartidosEnViaje($viaje);

        $balances[] = [
            'usuario' => (object)['nombre' => 'Gastos compartidos'],
            'totalGastado' => (float) $totalGastosCompartidos
        ];

        // Crear formulario para nuevo gasto
        $form = $this->createForm(GastoForm::class, null, ['viaje' => $viaje, 'es_edicion' => false]);

        $this->logger->info('[FinanzasController->cartera] Renderizando vista de cartera de gastos para el viaje ID ' . $id);
        $esAdminResp = $this->permisosViajeService->esAdmin($viaje);
        $esAdmin = isset($esAdminResp['isAdmin']) && $esAdminResp['isAdmin'];
        return $this->render('finanzas/gastos/gastos.html.twig', [
            'title' => 'Cartera de gastos',
            'viaje' => $viaje,
            'gastos' => $gastos,
            'totalGastos' => $totalGastos,
            'gastosPorUsuario' => $gastosPorUsuario,
            'gastosCompartidos' => $gastosCompartidos,
            'gastoPorPersona' => $gastoPorPersona,
            'participantes' => $participantes,
            'estadisticas' => $estadisticas,
            'balances' => $balances,
            'form' => $form->createView(),
            'usuario_id' => $usuario->getId(),
            'esAdmin' => $esAdmin,
        ]);
    }


    /**
     * Crear un nuevo gasto para el viaje
     */
    #[Route('/{id}/gastos/crear', name: 'gastos_crear')]
    public function crearGasto(string $id, Request $request): Response {

        $userIdentifier = $this->getUser()->getUserIdentifier();
        $usuario = $this->usuarioRepository->findOneBy(['username' => $userIdentifier]);
        if (!$usuario) {
            $this->logger->warning('[FinanzasController->crearGasto] Usuario no autenticado, redirigiendo al home.');
            return $this->redirectToRoute('home');
        }

        // Verificar que el viaje existe y el usuario tiene permisos
        $viaje = $this->viajeRepository->find($id);
        if (!$viaje) {
            $this->logger->error('[FinanzasController->crearGasto] El viaje solicitado no existe.');
            $this->addFlash('error', 'El viaje solicitado no existe.');

            $this->logger->warning('[FinanzasController->crearGasto] El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        $perm = $this->permisosViajeService->verificarPermisos($viaje, 'participante');
        if (!isset($perm['success']) || !$perm['success']) {
            $this->logger->warning('[FinanzasController->crearGasto] Usuario no tiene acceso al viaje');
            $this->addFlash('error', $perm['error'] ?? 'No tienes acceso a este viaje.');
            return $this->redirectToRoute('home');
        }

        // Crear formulario y manejar la solicitud
        $gasto = new Gasto();
        $form = $this->createForm(GastoForm::class, $gasto, ['viaje' => $viaje]);
        $form->handleRequest($request);

        // Procesar formulario  
        if ($form->isSubmitted() && $form->isValid()) {
            $this->logger->info('[FinanzasController->crearGasto] Formulario de gasto válido');

            // Procesar el tipo de pago seleccionado
            $tipoPago = $form->get('tipo_pago')->getData();

            switch ($tipoPago) {
                case 'personal':
                    $gasto->setEsCompartido(false);
                    $gasto->setPagadoConBote(false);
                    // El pagador ya está asignado por el formulario
                    break;

                case 'compartido':
                    $gasto->setEsCompartido(true);
                    $gasto->setPagadoConBote(false);
                    $gasto->setPagador(null); // Los gastos compartidos no tienen pagador específico
                    break;

                case 'bote':
                    $gasto->setEsCompartido(false);
                    $gasto->setPagadoConBote(true);
                    $gasto->setPagador(null); // Los gastos de bote no tienen pagador específico
                    break;
            }

            $gasto->setId(Uuid::uuid4()->toString());
            $gasto->setViaje($viaje);

            $this->logger->info('[FinanzasController->crearGasto] Datos del formulario:', [
                'descripcion' => $gasto->getDescripcion(),
                'importe' => $gasto->getImporte(),
                'categoria' => $gasto->getCategoria(),
                'tipo_pago' => $tipoPago,
                'pagador_id' => $gasto->getPagador() ? $gasto->getPagador()->getId() : 'NULL',
                'fecha' => $gasto->getFecha()->format('Y-m-d'),
                'es_compartido' => $gasto->isEsCompartido(),
                'pagado_con_bote' => $gasto->isPagadoConBote()
            ]);

            $this->entityManager->persist($gasto);
            $this->entityManager->flush();

            $this->logger->info('[FinanzasController->crearGasto] Gasto registrado correctamente');
            $this->addFlash('success', 'Gasto registrado correctamente');

            $this->logger->info('[FinanzasController->crearGasto] Redirigiendo a la vista de la cartera de gastos.');
            return $this->redirectToRoute('finanzas_cartera', ['id' => $id]);
        } elseif ($form->isSubmitted() && !$form->isValid()) {
            $this->logger->error('[FinanzasController->crearGasto] Formulario inválido. Errores:', [
                'errors' => (string) $form->getErrors(true, false),
                'data' => $request->request->all()
            ]);
            $this->addFlash('error', 'Hay errores en el formulario. Por favor, revisa los datos.');
        }

        // Renderizar formulario de gasto
        $this->logger->info('[FinanzasController->crearGasto] Renderizando formulario de gasto');
        return $this->render('finanzas/gastos/gasto_crear.html.twig', [
            'title' => 'Registrar gasto',
            'viaje' => $viaje,
            'form' => $form->createView(),
        ]);
    }


    /**
     * Editar un gasto existente
     */
    #[Route('/{id}/gastos/{gastoId}/editar', name: 'gastos_editar')]
    public function editarGasto(string $id, string $gastoId, Request $request): Response {

        $userIdentifier = $this->getUser()->getUserIdentifier();
        $usuario = $this->usuarioRepository->findOneBy(['username' => $userIdentifier]);
        if (!$usuario) {
            $this->logger->warning('[FinanzasController->editarGasto] Usuario no autenticado, redirigiendo al home.');
            return $this->redirectToRoute('home');
        }

        // Verificar que el viaje existe y el usuario tiene permisos
        $viaje = $this->viajeRepository->find($id);
        $gasto = $this->gastoRepository->find($gastoId);
        if (!$viaje || !$gasto) {
            $this->logger->error('[FinanzasController->editarGasto] El viaje o gasto solicitado no existe.');
            $this->addFlash('error', 'El viaje o gasto solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        // Todos los participantes pueden editar gastos

        // Crear formulario y manejar la solicitud
        $form = $this->createForm(GastoForm::class, $gasto, ['viaje' => $viaje, 'es_edicion' => true]);
        $form->handleRequest($request);


        // Procesar formulario
        if ($form->isSubmitted() && $form->isValid()) {
            // Procesar el tipo de pago seleccionado
            $tipoPago = $form->get('tipo_pago')->getData();

            switch ($tipoPago) {
                case 'personal':
                    $gasto->setEsCompartido(false);
                    $gasto->setPagadoConBote(false);
                    // El pagador ya está asignado por el formulario
                    break;

                case 'compartido':
                    $gasto->setEsCompartido(true);
                    $gasto->setPagadoConBote(false);
                    $gasto->setPagador(null); // Los gastos compartidos no tienen pagador específico
                    break;

                case 'bote':
                    $gasto->setEsCompartido(false);
                    $gasto->setPagadoConBote(true);
                    $gasto->setPagador(null); // Los gastos de bote no tienen pagador específico
                    break;
            }

            $this->entityManager->flush();
            $this->logger->info('[FinanzasController->editarGasto] Gasto actualizado correctamente');
            $this->addFlash('success', 'Gasto actualizado correctamente');

            $this->logger->info('[FinanzasController->editarGasto] Redirigiendo a la vista de la cartera de gastos.');
            return $this->redirectToRoute('finanzas_cartera', ['id' => $id]);
        }

        // Determinar el tipo de pago actual
        $tipoPagoActual = 'personal';
        if ($gasto->isEsCompartido()) {
            $tipoPagoActual = 'compartido';
        } elseif ($gasto->isPagadoConBote()) {
            $tipoPagoActual = 'bote';
        }

        // Renderizar formulario de gasto
        $this->logger->info('[FinanzasController->editarGasto] Renderizando formulario de edición de gasto');
        return $this->render('finanzas/gastos/gasto_editar.html.twig', [
            'title' => 'Editar gasto',
            'viaje' => $viaje,
            'gasto' => $gasto,
            'form' => $form->createView(),
            'tipoPagoActual' => $tipoPagoActual,
        ]);
    }


    /**
     * Eliminar un gasto existente
     */
    #[Route('/{id}/gastos/{gastoId}/eliminar', name: 'gastos_eliminar', methods: ['POST'])]
    public function eliminarGasto(string $id, string $gastoId, Request $request): Response {

        $userIdentifier = $this->getUser()->getUserIdentifier();
        $usuario = $this->usuarioRepository->findOneBy(['username' => $userIdentifier]);
        if (!$usuario) {
            $this->logger->warning('[FinanzasController->eliminarGasto] Usuario no autenticado, redirigiendo al home.');
            return $this->redirectToRoute('home');
        }

        // Verificar que el viaje existe y el usuario tiene permisos
        $viaje = $this->viajeRepository->find($id);
        $gasto = $this->gastoRepository->find($gastoId);
        if (!$viaje || !$gasto) {
            $this->logger->error('[FinanzasController->eliminarGasto] El viaje o gasto solicitado no existe.');
            $this->addFlash('error', 'El viaje o gasto solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        // Todos los participantes pueden eliminar gastos

        // Verificar token CSRF
        if (!$this->isCsrfTokenValid('eliminar_gasto_' . $gastoId, $request->request->get('_token'))) {
            $this->logger->error('[FinanzasController->eliminarGasto] Token CSRF inválido.');
            $this->addFlash('error', 'Token CSRF inválido.');
            return $this->redirectToRoute('finanzas_cartera', ['id' => $id]);
        }

        // Eliminar el gasto
        $this->entityManager->remove($gasto);
        $this->entityManager->flush();

        $this->logger->info('[FinanzasController->eliminarGasto] Gasto eliminado correctamente');
        $this->addFlash('success', 'Gasto eliminado correctamente');

        $this->logger->info('[FinanzasController->eliminarGasto] Redirigiendo a la vista de la cartera de gastos.');
        return $this->redirectToRoute('finanzas_cartera', ['id' => $id]);
    }


    /**
     * Vista del bote común del viaje
     */
    #[Route('/{id}/bote', name: 'bote')]
    public function boteComun(string $id): Response {

        $userIdentifier = $this->getUser()->getUserIdentifier();
        $usuario = $this->usuarioRepository->findOneBy(['username' => $userIdentifier]);

        if (!$usuario) {
            $this->logger->warning('[FinanzasController->boteComun] Usuario no autenticado, redirigiendo al home.');
            return $this->redirectToRoute('home');
        }

        // Verificar que el viaje existe y el usuario tiene permisos
        $viaje = $this->viajeRepository->find($id);
        if (!$viaje) {
            $this->logger->error('[FinanzasController->boteComun] El viaje solicitado no existe.');
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        $perm = $this->permisosViajeService->verificarPermisos($viaje, 'participante');
        if (!isset($perm['success']) || !$perm['success']) {
            $this->logger->warning('[FinanzasController->boteComun] Usuario no tiene acceso al viaje');
            $this->addFlash('error', $perm['error'] ?? 'No tienes acceso a este viaje.');
            return $this->redirectToRoute('home');
        }

        $aportaciones = $this->aportacionBoteRepository->findBy(['viaje' => $viaje], ['creado_en' => 'DESC']);
        $totalBote = $this->aportacionBoteRepository->calcularTotalBote($id);
        $aportacionesPorUsuario = $this->aportacionBoteRepository->calcularAportacionesPorUsuario($id);

        // Calcular gastos pagados con bote para restarlos del total aportado
        $gastosConBote = (float) $this->gastoRepository->getTotalPagadoConBoteEnViaje($viaje);
        $boteDisponible = (float) $totalBote - $gastosConBote;

        $this->logger->info('[FinanzasController->boteComun] Renderizando vista del bote común para el viaje ID ' . $id);
        $esAdminResp = $this->permisosViajeService->esAdmin($viaje);
        $esAdmin = isset($esAdminResp['isAdmin']) && $esAdminResp['isAdmin'];
        return $this->render('finanzas/bote/bote.html.twig', [
            'title' => 'Bote común',
            'viaje' => $viaje,
            'aportaciones' => $aportaciones,
            'totalBote' => $totalBote,
            'aportacionesPorUsuario' => $aportacionesPorUsuario,
            'gastosConBote' => $gastosConBote,
            'boteDisponible' => $boteDisponible,
            'esAdmin' => $esAdmin,
        ]);
    }


    /**
     * Nueva aportación (formulario)
     */
    #[Route('/{id}/bote/nueva', name: 'bote_nueva', methods: ['GET', 'POST'])]
    public function nuevaAportacion(string $id, Request $request): Response {
        $userIdentifier = $this->getUser()->getUserIdentifier();
        $usuario = $this->usuarioRepository->findOneBy(['username' => $userIdentifier]);
        if (!$usuario) {
            return $this->redirectToRoute('home');
        }

        $viaje = $this->viajeRepository->find($id);
        if (!$viaje) {
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        $perm = $this->permisosViajeService->verificarPermisos($viaje, 'participante');
        if (!isset($perm['success']) || !$perm['success']) {
            $this->logger->warning('[FinanzasController->nuevaAportacion] Usuario no tiene acceso al viaje');
            $this->addFlash('error', $perm['error'] ?? 'No tienes acceso a este viaje.');
            return $this->redirectToRoute('home');
        }

        $aportacion = new AportacionBote();
        $aportacion->setViaje($viaje);
        $aportacion->setUsuario($this->getUser());

        // Obtener participantes aceptados y extraer objetos Usuario
        $participantes = $this->participanteRepository->findParticipantesAceptados($id);
        $usuariosParticipantes = array_map(fn($p) => $p->getUsuario(), $participantes);

        $form = $this->createForm(\App\Form\AportacionesBote::class, $aportacion, [
            'usuarios_participantes' => $usuariosParticipantes
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Asegurar formato de importe con 2 decimales
            $importe = $form->get('importe')->getData();
            $aportacion->setImporte(number_format((float)$importe, 2, '.', ''));

            $this->entityManager->persist($aportacion);
            $this->entityManager->flush();

            $this->addFlash('success', 'Aportación registrada correctamente');
            return $this->redirectToRoute('finanzas_bote', ['id' => $id]);
        }

        return $this->render('finanzas/bote/bote_aportar.html.twig', [
            'viaje' => $viaje,
            'title' => 'Nueva aportación al bote',
            'form' => $form->createView()
        ]);
    }

    /**
     * Editar aportación existente
     */
    #[Route('/{id}/bote/{aportacionId}/editar', name: 'bote_editar', methods: ['GET', 'POST'])]
    public function editarAportacion(string $id, string $aportacionId, Request $request): Response {
        $userIdentifier = $this->getUser()->getUserIdentifier();
        $usuario = $this->usuarioRepository->findOneBy(['username' => $userIdentifier]);
        if (!$usuario) {
            return $this->redirectToRoute('home');
        }

        $viaje = $this->viajeRepository->find($id);
        $aportacion = $this->aportacionBoteRepository->find($aportacionId);
        if (!$viaje || !$aportacion) {
            $this->addFlash('error', 'Recurso no encontrado.');
            return $this->redirectToRoute('finanzas_bote', ['id' => $id]);
        }

        $perm = $this->permisosViajeService->verificarPermisos($viaje, 'participante');
        if (!isset($perm['success']) || !$perm['success']) {
            $this->logger->warning('[FinanzasController->editarAportacion] Usuario no tiene acceso al viaje');
            $this->addFlash('error', $perm['error'] ?? 'No tienes acceso a este viaje.');
            return $this->redirectToRoute('home');
        }

        // Obtener participantes aceptados y extraer objetos Usuario
        $participantes = $this->participanteRepository->findParticipantesAceptados($id);
        $usuariosParticipantes = array_map(fn($p) => $p->getUsuario(), $participantes);

        $form = $this->createForm(\App\Form\AportacionesBote::class, $aportacion, [
            'usuarios_participantes' => $usuariosParticipantes
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $importe = $form->get('importe')->getData();
            $aportacion->setImporte(number_format((float)$importe, 2, '.', ''));
            $this->entityManager->flush();

            $this->addFlash('success', 'Aportación actualizada correctamente');
            return $this->redirectToRoute('finanzas_bote', ['id' => $id]);
        }

        return $this->render('finanzas/bote/bote_editar.html.twig', [
            'viaje' => $viaje,
            'aportacion' => $aportacion,
            'title' => 'Editar aportación',
            'form' => $form->createView()
        ]);
    }

    /**
     * Eliminar aportación
     */
    #[Route('/{id}/bote/{aportacionId}/eliminar', name: 'bote_eliminar', methods: ['POST'])]
    public function eliminarAportacion(string $id, string $aportacionId, Request $request): Response {
        $userIdentifier = $this->getUser()->getUserIdentifier();
        $usuario = $this->usuarioRepository->findOneBy(['username' => $userIdentifier]);
        if (!$usuario) {
            return $this->redirectToRoute('home');
        }

        $viaje = $this->viajeRepository->find($id);
        $aportacion = $this->aportacionBoteRepository->find($aportacionId);
        if (!$viaje || !$aportacion) {
            $this->addFlash('error', 'Recurso no encontrado.');
            return $this->redirectToRoute('finanzas_bote', ['id' => $id]);
        }

        if (!$this->isCsrfTokenValid('eliminar_aportacion_' . $aportacionId, $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF inválido.');
            return $this->redirectToRoute('finanzas_bote', ['id' => $id]);
        }

        $this->entityManager->remove($aportacion);
        $this->entityManager->flush();

        $this->addFlash('success', 'Aportación eliminada correctamente');
        return $this->redirectToRoute('finanzas_bote', ['id' => $id]);
    }


    /**
     * Registrar una nueva aportación al bote común
     */
    #[Route('/{id}/bote/aportar', name: 'bote_aportar', methods: ['POST'])]
    public function aportarBote(string $id, Request $request): Response {

        $userIdentifier = $this->getUser()->getUserIdentifier();
        $usuario = $this->usuarioRepository->findOneBy(['username' => $userIdentifier]);
        if (!$usuario) {
            $this->logger->warning('[FinanzasController->aportarBote] Usuario no autenticado, redirigiendo al home.');
            return $this->redirectToRoute('home');
        }

        // Verificar que el viaje existe y el usuario tiene permisos
        $viaje = $this->viajeRepository->find($id);
        if (!$viaje) {
            $this->logger->error('[FinanzasController->aportarBote] El viaje solicitado no existe.');
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        $perm = $this->permisosViajeService->verificarPermisos($viaje, 'participante');
        if (!isset($perm['success']) || !$perm['success']) {
            $this->logger->warning('[FinanzasController->aportarBote] Usuario no tiene acceso al viaje');
            $this->addFlash('error', $perm['error'] ?? 'No tienes acceso a este viaje.');
            return $this->redirectToRoute('home');
        }

        // Verificar token CSRF
        if (!$this->isCsrfTokenValid('aportar_bote_' . $id, $request->request->get('_token'))) {
            $this->logger->error('[FinanzasController->aportarBote] Token CSRF inválido.');
            $this->addFlash('error', 'Token CSRF inválido.');
            return $this->redirectToRoute('finanzas_bote', ['id' => $id]);
        }

        // Obtener datos del formulario
        $cantidad = (float) $request->request->get('cantidad');
        $concepto = $request->request->get('concepto');

        // Validar cantidad
        if ($cantidad <= 0) {
            $this->logger->error('[FinanzasController->aportarBote] La cantidad debe ser mayor que 0');
            $this->addFlash('error', 'La cantidad debe ser mayor que 0');

            $this->logger->warning('[FinanzasController->aportarBote] Redirigiendo a la página del bote común.');
            return $this->redirectToRoute('finanzas_bote', ['id' => $id]);
        }

        // Crear y guardar la aportación
        $aportacion = new AportacionBote();
        $aportacion->setId(Uuid::uuid4()->toString());
        $aportacion->setViaje($viaje);
        $aportacion->setUsuario($this->getUser());
        $aportacion->setImporte((string)$cantidad);
        $aportacion->setDescripcion($concepto ?: 'Aportación al bote común');

        $this->entityManager->persist($aportacion);
        $this->entityManager->flush();

        $this->logger->info('[FinanzasController->aportarBote] Aportación registrada correctamente');
        $this->addFlash('success', 'Aportación registrada correctamente');

        $this->logger->info('[FinanzasController->aportarBote] Redirigiendo a la vista del bote común');
        return $this->redirectToRoute('finanzas_bote', ['id' => $id]);
    }



    /**
     * Liquidaciones financieras entre participantes
     * Implementa lógica de bote común: todos los gastos se dividen equitativamente
     */
    #[Route('/{id}/liquidaciones', name: 'liquidaciones', methods: ['GET'])]
    public function liquidaciones(string $id, Request $request): Response {

        $userIdentifier = $this->getUser()->getUserIdentifier();

        // Obtener usuario autenticado
        $usuario = $this->usuarioRepository->findOneBy(['username' => $userIdentifier]);
        if (!$usuario) {
            $this->logger->warning('[FinanzasController->liquidaciones] Usuario no autenticado, redirigiendo al home.');
            return $this->redirectToRoute('home');
        }

        // Verificar que el viaje existe y el usuario tiene permisos
        $viaje = $this->viajeRepository->find($id);
        if (!$viaje) {
            $this->logger->error('[FinanzasController->liquidaciones] El viaje solicitado no existe.');
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        $perm = $this->permisosViajeService->verificarPermisos($viaje, 'participante');
        if (!isset($perm['success']) || !$perm['success']) {
            $this->logger->warning('[FinanzasController->liquidaciones] Usuario no tiene acceso al viaje');
            $this->addFlash('error', $perm['error'] ?? 'No tienes acceso a este viaje.');
            return $this->redirectToRoute('home');
        }

        // 1. Obtener participantes
        $participantes = $this->participanteRepository->findParticipantesAceptados($id);
        $numParticipantes = count($participantes);

        if ($numParticipantes === 0) {
            return $this->render('finanzas/liquidaciones.html.twig', [
                'viaje' => $viaje,
                'error' => 'No hay participantes en este viaje.',
            ]);
        }

        // 2. Calcular gastos segregados por tipo
        $gastos = $this->gastoRepository->findBy(['viaje' => $viaje]);
        $totalGastosViaje = 0;
        $totalGastosCompartidos = 0;

        foreach ($gastos as $gasto) {
            $importe = (float) $gasto->getImporte();
            $totalGastosViaje += $importe;

            // Calcular solo gastos compartidos (no incluir gastos del bote)
            if ($gasto->isEsCompartido()) {
                $totalGastosCompartidos += $importe;
            }
        }

        // 3. Calcular total aportado al bote común
        $aportaciones = $this->aportacionBoteRepository->findBy(['viaje' => $viaje]);
        $totalBote = 0;
        foreach ($aportaciones as $aportacion) {
            $totalBote += (float) $aportacion->getImporte();
        }

        // 4. Calcular gastos pagados con bote (para saber cuánto se ha usado del bote)
        $gastosConBote = 0;
        foreach ($gastos as $gasto) {
            if ($gasto->isPagadoConBote()) {
                $gastosConBote += (float) $gasto->getImporte();
            }
        }
        $saldoBote = $totalBote - $gastosConBote;

        // 5. Calcular costes por persona
        $costeTotalPorPersona = $totalGastosViaje / $numParticipantes;
        $costeCompartidoPorPersona = $totalGastosCompartidos / $numParticipantes;

        // 6. Calcular balance para cada participante
        $balances = [];
        $liquidaciones = [];

        foreach ($participantes as $participante) {
            $usuarioParticipante = $participante->getUsuario();
            $userId = $usuarioParticipante->getId();

            // 6.1. Calcular aportaciones al bote por este usuario
            $aportacionUsuario = 0;
            foreach ($aportaciones as $aportacion) {
                if ($aportacion->getUsuario()->getId() === $userId) {
                    $aportacionUsuario += (float) $aportacion->getImporte();
                }
            }

            // 6.2. Calcular TODOS los gastos pagados por este usuario
            $gastosPagadosUsuario = 0;

            foreach ($gastos as $gasto) {
                if ($gasto->getPagador() && $gasto->getPagador()->getId() === $userId) {
                    $gastosPagadosUsuario += (float) $gasto->getImporte();
                }
            }

            // 6.3. Calcular total contribuido: aportaciones al bote + gastos pagados directamente
            // Incluir la parte de gastos compartidos que corresponde a cada participante
            $totalContribuido = $aportacionUsuario + $gastosPagadosUsuario + $costeCompartidoPorPersona;

            // 6.4. Calcular balance final: total contribuido - coste que le corresponde
            $balance = $totalContribuido - $costeTotalPorPersona;

            // 6.5. Clasificar como acreedor o deudor
            $estado = 'equilibrado';
            if ($balance > 0.01) {
                $estado = 'acreedor';
            } elseif ($balance < -0.01) {
                $estado = 'deudor';
            }

            $balances[$userId] = [
                'usuario' => $usuarioParticipante,
                'nombre' => $usuarioParticipante->getNombre(),
                'aportacion_bote' => $aportacionUsuario,
                'gastos_pagados' => $gastosPagadosUsuario,
                'total_contribuido' => $totalContribuido,
                'coste_total_por_persona' => $costeTotalPorPersona,
                'coste_compartido_por_persona' => $costeCompartidoPorPersona,
                'balance' => $balance,
                'estado' => $estado
            ];
        }

        // 7. Calcular liquidaciones necesarias (algoritmo mejorado considerando bote)
        $liquidaciones = $this->calcularLiquidacionesSimple($balances, $saldoBote);

        // 8. Calcular aportaciones sugeridas para equilibrar el presupuesto
        $aportacionesSugeridas = [];
        $importePrevisto = (float) $request->query->get('importe_previsto', 0);
        $faltanteParaPrevisto = 0;
        $aportacionPorUsuarioParaPrevisto = [];

        if ($importePrevisto > 0) {
            $totalNecesario = $totalGastosViaje + $importePrevisto;
            $faltanteParaPrevisto = max(0, $totalNecesario - $totalBote);
            $aportacionPorPersona = $faltanteParaPrevisto / $numParticipantes;

            foreach ($balances as $userId => $balance) {
                $aportacionPorUsuarioParaPrevisto[$userId] = round($aportacionPorPersona, 2);
            }
        }

        // Para cada usuario, calcular cuánto debería aportar para equilibrar
        foreach ($balances as $userId => $balance) {
            $deberia_aportar = max(0, $costeTotalPorPersona - $balance['aportacion_bote']);
            $aportacionesSugeridas[$userId] = round($deberia_aportar, 2);
        }

        // Log para debug
        $this->logger->info('[FinanzasController->liquidaciones] Lógica final: todos los gastos divididos + bote para equilibrar:', [
            'num_participantes' => $numParticipantes,
            'total_gastos_viaje' => $totalGastosViaje,
            'gastos_con_bote' => $gastosConBote,
            'total_bote' => $totalBote,
            'saldo_bote' => $saldoBote,
            'coste_total_por_persona' => $costeTotalPorPersona,
            'balances_count' => count($balances),
            'liquidaciones_count' => count($liquidaciones)
        ]);

        $this->logger->info('[FinanzasController->liquidaciones] Renderizando vista de liquidaciones para el viaje ID ' . $id);
        $esAdminResp = $this->permisosViajeService->esAdmin($viaje);
        $esAdmin = isset($esAdminResp['isAdmin']) && $esAdminResp['isAdmin'];

        return $this->render('finanzas/liquidaciones.html.twig', [
            'viaje' => $viaje,
            'balances' => $balances,
            'liquidaciones' => $liquidaciones,
            'total_bote' => $totalBote,
            'total_gastos_viaje' => $totalGastosViaje,
            'gastos_con_bote' => $gastosConBote,
            'saldo_bote' => $saldoBote,
            'total_gastos_compartidos' => $totalGastosCompartidos,
            'coste_total_por_persona' => $costeTotalPorPersona,
            'coste_compartido_por_persona' => $costeCompartidoPorPersona,
            'aportaciones_sugeridas' => $aportacionesSugeridas,
            'importe_previsto' => $importePrevisto,
            'faltante_para_previsto' => $faltanteParaPrevisto,
            'aportacion_por_usuario_previsto' => $aportacionPorUsuarioParaPrevisto,
            'esAdmin' => $esAdmin,
        ]);
    }




    /**
     * Algoritmo completo para calcular liquidaciones considerando el bote común
     * 1. Usar el bote para reducir balances positivos (empezando por el mayor)
     * 2. Calcular transacciones entre participantes para equilibrar
     * 3. Distribuir cualquier saldo restante equitativamente
     * @param array $balances
     * @param float $saldoBote
     * @return array
     */
    private function calcularLiquidacionesSimple(array $balances, float $saldoBote = 0): array {
        $liquidaciones = [];

        // Crear copia de balances para trabajar sin modificar el original
        $balancesAjustados = [];
        foreach ($balances as $userId => $balance) {
            $balancesAjustados[$userId] = [
                'usuario_id' => $userId,
                'nombre' => $balance['nombre'] ?? 'Participante',
                'balance' => (float) ($balance['balance'] ?? 0)
            ];
        }

        $numParticipantes = count($balancesAjustados);
        $saldoBoteRestante = $saldoBote;

        // PASO 1: Usar el saldo del bote para reducir balances positivos (del mayor al menor)
        if ($saldoBoteRestante > 0.01) {
            // Obtener balances positivos y ordenarlos por cantidad descendente
            $balancesPositivos = array_filter($balancesAjustados, function ($b) {
                return $b['balance'] > 0.01;
            });

            usort($balancesPositivos, function ($a, $b) {
                return $b['balance'] <=> $a['balance'];
            });

            foreach ($balancesPositivos as &$balancePositivo) {
                if ($saldoBoteRestante <= 0.01) break;

                $reduccion = min($balancePositivo['balance'], $saldoBoteRestante);
                if ($reduccion > 0.01) {
                    // Actualizar balance ajustado
                    $balancesAjustados[$balancePositivo['usuario_id']]['balance'] -= $reduccion;
                    $saldoBoteRestante -= $reduccion;

                    // Registrar que el bote "paga" a este usuario
                    $liquidaciones[] = [
                        'de_id' => 'bote',
                        'de_nombre' => 'Bote Común',
                        'para_id' => $balancePositivo['usuario_id'],
                        'para_nombre' => $balancePositivo['nombre'],
                        'cantidad' => round($reduccion, 2),
                        'tipo' => 'bote_a_usuario'
                    ];
                }
            }
        }

        // PASO 2: Si queda saldo del bote, distribuirlo equitativamente entre todos
        if ($saldoBoteRestante > 0.01 && $numParticipantes > 0) {
            $distribucionPorPersona = $saldoBoteRestante / $numParticipantes;

            if ($distribucionPorPersona > 0.01) {
                foreach ($balancesAjustados as $userId => &$balance) {
                    $balance['balance'] += $distribucionPorPersona;

                    $liquidaciones[] = [
                        'de_id' => 'bote_resto',
                        'de_nombre' => 'Resto Bote',
                        'para_id' => $userId,
                        'para_nombre' => $balance['nombre'],
                        'cantidad' => round($distribucionPorPersona, 2),
                        'tipo' => 'bote_distribucion'
                    ];
                }
                $saldoBoteRestante = 0;
            }
        }

        // PASO 3: Calcular transacciones entre participantes para equilibrar balances restantes
        $acreedores = [];
        $deudores = [];

        foreach ($balancesAjustados as $balance) {
            if ($balance['balance'] > 0.01) {
                $acreedores[] = [
                    'id' => $balance['usuario_id'],
                    'nombre' => $balance['nombre'],
                    'cantidad' => $balance['balance']
                ];
            } elseif ($balance['balance'] < -0.01) {
                $deudores[] = [
                    'id' => $balance['usuario_id'],
                    'nombre' => $balance['nombre'],
                    'cantidad' => abs($balance['balance'])
                ];
            }
        }

        // Ordenar por cantidad (mayor primero)
        usort($acreedores, function ($a, $b) {
            return $b['cantidad'] <=> $a['cantidad'];
        });
        usort($deudores, function ($a, $b) {
            return $b['cantidad'] <=> $a['cantidad'];
        });

        // Generar liquidaciones minimizando transacciones
        $i = 0;
        $j = 0;

        while ($i < count($acreedores) && $j < count($deudores)) {
            $acreedor = &$acreedores[$i];
            $deudor = &$deudores[$j];

            $cantidad = min($acreedor['cantidad'], $deudor['cantidad']);

            if ($cantidad > 0.01) {
                $liquidaciones[] = [
                    'de_id' => $deudor['id'],
                    'de_nombre' => $deudor['nombre'],
                    'para_id' => $acreedor['id'],
                    'para_nombre' => $acreedor['nombre'],
                    'cantidad' => round($cantidad, 2),
                    'tipo' => 'usuario_a_usuario'
                ];

                $acreedor['cantidad'] -= $cantidad;
                $deudor['cantidad'] -= $cantidad;
            }

            if ($acreedor['cantidad'] <= 0.01) {
                $i++;
            }
            if ($deudor['cantidad'] <= 0.01) {
                $j++;
            }
        }

        return $liquidaciones;
    }
}
