<?php

namespace App\Controller\Colaboracion;

use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Usuario;
use App\Entity\Viaje;
use App\Entity\Destino;
use App\Entity\Alojamiento;
use App\Entity\Actividad;
use App\Entity\Propuesta;
use App\Entity\Notificacion;
use App\Entity\Votacion;
use App\Entity\Voto;

use App\Form\PropuestaForm;
use App\Form\DestinoForm;
use App\Form\ActividadForm;
use App\Form\AlojamientoForm;

use App\Repository\PropuestaRepository;
use App\Repository\ViajeRepository;
use App\Repository\NotificacionRepository;
use App\Repository\GastoRepository;
use App\Repository\ImagenRepository;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;

use Symfony\Component\Validator\Constraints as Assert;

use Psr\Log\LoggerInterface;


/**
 * Controlador para gestionar las propuestas de un viaje.
 */
class PropuestasController extends AbstractController {
    public function __construct(    
        private EntityManagerInterface $em,
        private ViajeRepository $viajeRepository,
        private NotificacionRepository $notificacionRepository,
        private GastoRepository $gastoRepository,
        private ImagenRepository $imagenRepository,
        private PropuestaRepository $propuestaRepository,
        private LoggerInterface $logger
    ) {
    }

    /**
     * Listado de propuestas para un viaje.
     */
    #[Route('/viajes/{id}/propuestas', name: 'viaje_propuestas_listado')]
    public function listado(string $id): Response {

        $usuario = $this->getUser();
        $viaje = $this->viajeRepository->find($id);
        
        if (!$usuario instanceof Usuario) {
            $this->logger->warning('[PropuestasController->listado] Usuario no autenticado');
            $this->addFlash('error', 'Debes iniciar sesión.');
            return $this->redirectToRoute('home');
        }

        // Verificar que el usuario es participante
        $esParticipante = false;
        $esAdmin = false;
        foreach ($viaje->getParticipantes() as $p) {
            if ($p->getUsuario()->getId() === $usuario->getId() && $p->getEstadoParticipacion() === 'aceptado') {
                $esParticipante = true;
                $esAdmin = $p->getEsAdmin();
                break;
            }
        }

        // Verificar que el usuario es participante
        if (!$esParticipante) {
            $this->logger->warning('[PropuestasController->listado] Usuario no es participante del viaje');
            $this->addFlash('error', 'Debes ser participante del viaje.');
            return $this->redirectToRoute('home');
        }

        $propuestas = $this->propuestaRepository->findPorViaje($viaje->getId());

        // Obtener votaciones abiertas para las propuestas
        $votacionesAbiertas = [];
        foreach ($propuestas as $propuesta) {
            if ($propuesta->getEstado() === 'votacion_abierta') {
                $votacion = $this->em->getRepository(Votacion::class)->findOneBy(['propuesta' => $propuesta, 'estado' => 'abierta']);
                if ($votacion) {
                    $votacionesAbiertas[$propuesta->getId()] = $votacion;
                }
            }
        }

        // Obtener resultados de votaciones abiertas
        $resultadosVotacion = [];
        foreach ($votacionesAbiertas as $id => $votacion) {
            $si = $this->em->getRepository(Voto::class)->count(['votacion' => $votacion, 'opcion' => 'si']);
            $no = $this->em->getRepository(Voto::class)->count(['votacion' => $votacion, 'opcion' => 'no']);
            $resultadosVotacion[$id] = ['si' => $si, 'no' => $no];
        }

        $this->logger->info('[PropuestasController->listado] Renderizando listado de propuestas');
        return $this->render('viajes/propuestas/listado.html.twig', [
            'viaje' => $viaje,
            'propuestas' => $propuestas,
            'esAdmin' => $esAdmin,
            'votacionesAbiertas' => $votacionesAbiertas,
            'resultadosVotacion' => $resultadosVotacion
        ]);
    }


    /**
     * Aprobar una propuesta.
     */
    #[Route('/viajes/{id}/propuestas/{propuestaId}/aprobar', name: 'viaje_propuesta_aprobar', methods: ['POST'])]
    public function aprobar(string $propuestaId): Response {

        // Buscar propuesta
        $propuesta = $this->propuestaRepository->find($propuestaId);
        if (!$propuesta) {
            $this->logger->warning('[PropuestasController->aprobar] Propuesta no encontrada');
            $this->addFlash('error', 'La propuesta solicitada no existe.');
            return $this->redirectToRoute('home');
        }

        $viaje = $propuesta->getViaje();

        // Verificar permisos de admin
        $usuario = $this->getUser();
        $admin = $viaje->getAdminActual();
        if (!$usuario instanceof Usuario || !$admin || $admin->getId() !== $usuario->getId()) {
            $this->logger->warning('[PropuestasController->aprobar] Usuario sin permisos de admin');
            $this->addFlash('error', 'Solo el admin puede aprobar propuestas.');
            return $this->redirectToRoute('home');
        }

        $propuesta->setEstado('aprobada');
        $propuesta->setDecisionAdmin('aprobar');

        // Aplicar cambios según tipo de propuesta
        $tipo = $propuesta->getTipo();
        $datos = $propuesta->getDatos() ?? [];

        // Añadir destino
        if ($tipo === 'anadir_destino') {
            $destino = new Destino();
            $destino->setViaje($viaje);
            $destino->setNombre($datos['nombre'] ?? '');
            if (isset($datos['descripcion'])) {
                $destino->setDescripcion($datos['descripcion']);
            }
            if (isset($datos['fecha_llegada'])) {
                $destino->setFechaLlegada(new \DateTimeImmutable($datos['fecha_llegada']));
            }
            if (isset($datos['fecha_salida'])) {
                $destino->setFechaSalida(new \DateTimeImmutable($datos['fecha_salida']));
            }
            if (isset($datos['ubicacion'])) {
                $destino->setUbicacion($datos['ubicacion']);
            }
            $this->em->persist($destino);

        // Añadir más tipos de propuestas aquí según sea necesario
        } elseif ($tipo === 'anadir_actividad') {
            $actividad = new Actividad();
            $actividad->setViaje($viaje);
            $actividad->setTitulo($datos['actividad_titulo'] ?? '');
            if (isset($datos['descripcion'])) {
                $actividad->setDescripcion($datos['descripcion']);
            }
            if (isset($datos['tipo'])) {
                $actividad->setTipo($datos['tipo']);
            }
            if (isset($datos['inicio_en'])) {
                $actividad->setInicioEn(new \DateTimeImmutable($datos['inicio_en']));
            }
            if (isset($datos['fin_en'])) {
                $actividad->setFinEn(new \DateTimeImmutable($datos['fin_en']));
            }
            if (isset($datos['precio_estimado'])) {
                $actividad->setPrecioEstimado($datos['precio_estimado']);
            }
            if (isset($datos['ubicacion'])) {
                $actividad->setUbicacion($datos['ubicacion']);
            }
            if (isset($datos['destino_id']) && $datos['destino_id']) {
                $destino = $this->em->getRepository(Destino::class)->find($datos['destino_id']);
                if ($destino) {
                    $actividad->setDestino($destino);
                }
            }
            $this->em->persist($actividad);

        // Añadir alojamiento
        } elseif ($tipo === 'anadir_alojamiento') {
            $alojamiento = new Alojamiento();
            $alojamiento->setViaje($viaje);
            $alojamiento->setNombre($datos['nombre'] ?? '');
            if (isset($datos['tipo'])) {
                $alojamiento->setTipo($datos['tipo']);
            }
            if (isset($datos['fecha_checkin'])) {
                $alojamiento->setFechaCheckin(new \DateTimeImmutable($datos['fecha_checkin']));
            }
            if (isset($datos['fecha_checkout'])) {
                $alojamiento->setFechaCheckout(new \DateTimeImmutable($datos['fecha_checkout']));
            }
            if (isset($datos['precio_estimado'])) {
                $alojamiento->setPrecioEstimado($datos['precio_estimado']);
            }
            if (isset($datos['direccion'])) {
                $alojamiento->setDireccion($datos['direccion']);
            }
            if (isset($datos['destino_id']) && $datos['destino_id']) {
                $destino = $this->em->getRepository(Destino::class)->find($datos['destino_id']);
                if ($destino) {
                    $alojamiento->setDestino($destino);
                }
            }
            $alojamiento->setCreadoPor($usuario);
            $this->em->persist($alojamiento);
        }

        $this->em->flush();

        // Notificar al creador
        $creador = $propuesta->getCreadoPor();
        if ($creador && $creador->getId() !== $usuario->getId()) {
            $notificacion = new Notificacion();
            $notificacion->setUsuario($creador);
            $notificacion->setViaje($viaje);
            $notificacion->setTipo('propuesta_aprobada');
            $notificacion->setPayload([
                'titulo' => 'Propuesta aprobada',
                'mensaje' => 'Tu propuesta "' . ($datos['titulo'] ?? 'Sin título') . '" ha sido aprobada',
                'propuesta_id' => $propuesta->getId(),
                'viaje_id' => $viaje->getId()
            ]);
            $this->em->persist($notificacion);
            $this->em->flush();
        }

        // Log y redirección
        $this->logger->info('[PropuestasController->aprobar] Propuesta aprobada correctamente');
        $this->addFlash('success', 'Propuesta aprobada correctamente.');
        return $this->redirectToRoute('viaje_propuestas_listado', ['id' => $viaje->getId()]);
    }


    /**
     * Rechazar una propuesta.
     */
    #[Route('/viajes/{id}/propuestas/{propuestaId}/rechazar', name: 'viaje_propuesta_rechazar', methods: ['POST'])]
    public function rechazar(string $propuestaId): Response {

        // Buscar propuesta
        $propuesta = $this->propuestaRepository->find($propuestaId);
        if (!$propuesta) {
            $this->logger->warning('[PropuestasController->rechazar] Propuesta no encontrada');
            $this->addFlash('error', 'La propuesta solicitada no existe.');
            return $this->redirectToRoute('home');
        }

        $viaje = $propuesta->getViaje();

        // Verificar permisos de admin
        $usuario = $this->getUser();
        $admin = $viaje->getAdminActual();
        if (!$usuario instanceof Usuario || !$admin || $admin->getId() !== $usuario->getId()) {
            $this->logger->warning('[PropuestasController->rechazar] Usuario sin permisos de admin');
            $this->addFlash('error', 'Solo el admin puede rechazar propuestas.');
            return $this->redirectToRoute('home');
        }

        $propuesta->setEstado('rechazada');
        $propuesta->setDecisionAdmin('rechazar');
        $this->em->flush();

        // Notificar al creador
        $creador = $propuesta->getCreadoPor();
        if ($creador && $creador->getId() !== $usuario->getId()) {
            $notificacion = new Notificacion();
            $notificacion->setUsuario($creador);
            $notificacion->setViaje($viaje);
            $notificacion->setTipo('propuesta_rechazada');
            $notificacion->setPayload([
                'titulo' => 'Propuesta rechazada',
                'mensaje' => 'Tu propuesta "' . ($propuesta->getDatos()['titulo'] ?? 'Sin título') . '" ha sido rechazada',
                'propuesta_id' => $propuesta->getId(),
                'viaje_id' => $viaje->getId()
            ]);
            $this->em->persist($notificacion);
            $this->em->flush();
        }

        // Log y redirección
        $this->logger->info('[PropuestasController->rechazar] Propuesta rechazada');
        $this->addFlash('success', 'Propuesta rechazada.');
        return $this->redirectToRoute('viaje_propuestas_listado', ['id' => $viaje->getId()]);
    }


    /**
     * Iniciar votación para una propuesta.
     */
    #[Route('/viajes/{id}/propuestas/{propuestaId}/iniciar-votacion', name: 'viaje_propuesta_iniciar_votacion', methods: ['POST'])]
    public function iniciarVotacion(string $id, string $propuestaId, Request $request): Response {

        $viaje = $this->viajeRepository->find($id);

        $propuesta = $this->propuestaRepository->find($propuestaId);
        if (!$propuesta || $propuesta->getViaje()->getId() !== $viaje->getId()) {
            $this->logger->warning('[PropuestasController->iniciarVotacion] Propuesta no encontrada');
            $this->addFlash('error', 'La propuesta solicitada no existe.');
            return $this->redirectToRoute('home');
        }

        $usuario = $this->getUser();
        $admin = $viaje->getAdminActual();
        if (!$usuario instanceof Usuario || !$admin || $admin->getId() !== $usuario->getId()) {
            $this->logger->warning('[PropuestasController->iniciarVotacion] Usuario sin permisos de admin');
            $this->addFlash('error', 'Solo el admin puede iniciar votaciones.');
            return $this->redirectToRoute('home');
        }

        // Crear votación
        $votacion = new Votacion();
        $votacion->setViaje($viaje);
        $votacion->setPropuesta($propuesta);
        $votacion->setCreadoPor($usuario);

        $dias = (int) $request->request->get('duracion_dias', 3);
        $inicio = new \DateTimeImmutable();
        $fin = $inicio->modify('+' . max(1, $dias) . ' days');
        $votacion->setIniciadaEn($inicio);
        $votacion->setTerminaEn($fin);
        $votacion->setEstado('abierta');

        $propuesta->setEstado('votacion_abierta');
        $this->em->persist($votacion);
        $this->em->flush();

        // Notificar a todos los participantes
        foreach ($viaje->getParticipantes() as $p) {
            if ($p->getEstadoParticipacion() === 'aceptado') {
                $usuarioDest = $p->getUsuario();
                $not = new Notificacion();
                $not->setUsuario($usuarioDest);
                $not->setViaje($viaje);
                $not->setTipo('votacion_abierta');
                $not->setPayload([
                    'titulo' => 'Nueva votación',
                    'mensaje' => 'Se ha iniciado una votación para: ' . ($propuesta->getDatos()['titulo'] ?? 'Propuesta'),
                    'votacion_id' => $votacion->getId(),
                    'propuesta_id' => $propuesta->getId(),
                    'viaje_id' => $viaje->getId()
                ]);
                $this->em->persist($not);
            }
        }

        $this->em->flush();

        // Log y redirección
        $this->logger->info('[PropuestasController->iniciarVotacion] Votación iniciada correctamente');
        $this->addFlash('success', 'Votación iniciada correctamente. Los participantes serán notificados.');
        return $this->redirectToRoute('viaje_propuestas_listado', ['id' => $viaje->getId()]);
    }


    /**
     * Proponer un nuevo destino para el viaje.
     */
    #[Route('/viajes/{id}/propuestas/destino/nuevo', name: 'viajes_propuesta_destino', methods: ['GET', 'POST'])]
    public function proponerDestino(string $id, Request $request): Response {

        $viaje = $this->viajeRepository->find($id);
        if (!$viaje) {
            $this->logger->warning('[PropuestasController->proponerDestino] Viaje no encontrado');
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        /** @var Usuario $usuario */
        $usuario = $this->getUser();
        if (!$usuario instanceof Usuario) {
            $this->logger->warning('[PropuestasController->proponerDestino] Usuario no autenticado');
            $this->addFlash('error', 'Debes iniciar sesión.');
            return $this->redirectToRoute('home');
        }

        // Verificar que el usuario es participante activo (no admin)
        $esParticipante = false;
        $esAdmin = false;
        foreach ($viaje->getParticipantes() as $p) {
            if ($p->getUsuario()->getId() === $usuario->getId() && $p->getEstadoParticipacion() === 'aceptado') {
                $esParticipante = true;
                $esAdmin = $p->getEsAdmin();
                break;
            }
        }

        if (!$esParticipante) {
            $this->logger->warning('[PropuestasController->proponerDestino] Usuario no es participante del viaje');
            $this->addFlash('error', 'Debes ser participante del viaje.');
            return $this->redirectToRoute('home');
        }

        if ($esAdmin) {
            // Si es admin, redirigir a la creación normal
            return $this->redirectToRoute('viajes_destinos_nuevo', ['id' => $id]);
        }

        // Crear entidad temporal de Destino para el formulario
        $destino = new Destino();
        $form = $this->createForm(DestinoForm::class, $destino);

        // Hacer obligatorias las fechas para propuestas
        $form->add('fecha_llegada', DateType::class, [
            'label' => 'Fecha de llegada',
            'widget' => 'single_text',
            'input' => 'datetime_immutable',
            'required' => true,
            'attr' => ['class' => 'form-control'],
            'help' => 'Fecha de llegada al destino (obligatoria para propuestas)',
            'constraints' => [
                new Assert\NotBlank(['message' => 'La fecha de llegada es obligatoria'])
            ]
        ]);
        $form->add('fecha_salida', DateType::class, [
            'label' => 'Fecha de salida',
            'widget' => 'single_text',
            'input' => 'datetime_immutable',
            'required' => true,
            'attr' => ['class' => 'form-control'],
            'help' => 'Fecha de salida del destino (obligatoria para propuestas)',
            'constraints' => [
                new Assert\NotBlank(['message' => 'La fecha de salida es obligatoria'])
            ]
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Crear propuesta con los datos del destino
            $propuesta = new Propuesta();
            $propuesta->setViaje($viaje);
            $propuesta->setCreadoPor($usuario);
            $propuesta->setTipo('anadir_destino');
            $propuesta->setEstado('pendiente');
            $propuesta->setDatos([
                'titulo' => 'Propuesta para añadir destino: ' . $destino->getNombre(),
                'nombre' => $destino->getNombre(),
                'descripcion' => $destino->getDescripcion(),
                'fecha_llegada' => $destino->getFechaLlegada()?->format('Y-m-d'),
                'fecha_salida' => $destino->getFechaSalida()?->format('Y-m-d'),
                'ubicacion' => $destino->getUbicacion()
            ]);

            $this->em->persist($propuesta);
            $this->em->flush();

            // Notificar al admin
            $admin = $viaje->getAdminActual();
            if ($admin && $admin->getId() !== $usuario->getId()) {
                $notificacion = new Notificacion();
                $notificacion->setUsuario($admin);
                $notificacion->setViaje($viaje);
                $notificacion->setTipo('nueva_propuesta');
                $notificacion->setPayload([
                    'titulo' => 'Nueva propuesta de destino',
                    'creado_por' => $usuario->getNombre(),
                    'propuesta_id' => $propuesta->getId(),
                    'viaje_id' => $viaje->getId(),
                    'tipo_propuesta' => 'anadir_destino',
                    'nombre_destino' => $destino->getNombre()
                ]);
                $this->em->persist($notificacion);
                $this->em->flush();
            }

            $this->logger->info('[PropuestasController->proponerDestino] Propuesta de destino creada');
            $this->addFlash('success', 'Propuesta de destino creada correctamente. El administrador la revisará.');
            return $this->redirectToRoute('viajes_destinos_listado', ['id' => $id]);
        }

        return $this->render('viajes/propuestas/proponer_destino.html.twig', [
            'title' => 'Proponer destino - TripSync',
            'viaje' => $viaje,
            'form' => $form->createView()
        ]);
    }


    /**
     * Proponer una nueva actividad para el viaje.
     */
    #[Route('/viajes/{id}/propuestas/actividad/nueva', name: 'viajes_propuesta_actividad', methods: ['GET', 'POST'])]
    public function proponerActividad(string $id, Request $request): Response {

        $viaje = $this->viajeRepository->find($id);
        if (!$viaje) {
            $this->logger->warning('[PropuestasController->proponerActividad] Viaje no encontrado');
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        /** @var Usuario $usuario */
        $usuario = $this->getUser();
        if (!$usuario instanceof Usuario) {
            $this->logger->warning('[PropuestasController->proponerActividad] Usuario no autenticado');
            $this->addFlash('error', 'Debes iniciar sesión.');
            return $this->redirectToRoute('home');
        }

        // Verificar que el usuario es participante activo (no admin)
        $esParticipante = false;
        $esAdmin = false;
        foreach ($viaje->getParticipantes() as $p) {
            if ($p->getUsuario()->getId() === $usuario->getId() && $p->getEstadoParticipacion() === 'aceptado') {
                $esParticipante = true;
                $esAdmin = $p->getEsAdmin();
                break;
            }
        }

        if (!$esParticipante) {
            $this->logger->warning('[PropuestasController->proponerActividad] Usuario no es participante del viaje');
            $this->addFlash('error', 'Debes ser participante del viaje.');
            return $this->redirectToRoute('home');
        }

        if ($esAdmin) {
            // Si es admin, redirigir a la creación normal
            return $this->redirectToRoute('viajes_actividades_nueva', ['id' => $id]);
        }

        // Crear entidad temporal de Actividad para el formulario
        $actividad = new Actividad();
        $form = $this->createForm(ActividadForm::class, $actividad, [
            'viaje' => $viaje
        ]);

        // Hacer obligatorias las fechas para propuestas
        $form->add('inicio_en', DateTimeType::class, [
            'label' => 'Fecha y hora de inicio',
            'required' => true,
            'widget' => 'single_text',
            'input' => 'datetime_immutable',
            'attr' => ['class' => 'form-control'],
            'help' => 'Fecha y hora de inicio de la actividad (obligatoria para propuestas)',
            'constraints' => [
                new Assert\NotBlank(['message' => 'La fecha de inicio es obligatoria'])
            ]
        ]);
        $form->add('fin_en', DateTimeType::class, [
            'label' => 'Fecha y hora de fin',
            'required' => true,
            'widget' => 'single_text',
            'input' => 'datetime_immutable',
            'attr' => ['class' => 'form-control'],
            'help' => 'Fecha y hora de fin de la actividad (obligatoria para propuestas)',
            'constraints' => [
                new Assert\NotBlank(['message' => 'La fecha de fin es obligatoria'])
            ]
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Crear propuesta con los datos de la actividad
            $propuesta = new Propuesta();
            $propuesta->setViaje($viaje);
            $propuesta->setCreadoPor($usuario);
            $propuesta->setTipo('anadir_actividad');
            $propuesta->setEstado('pendiente');
            $propuesta->setDatos([
                'titulo' => 'Propuesta para añadir actividad: ' . $actividad->getTitulo(),
                'actividad_titulo' => $actividad->getTitulo(),
                'descripcion' => $actividad->getDescripcion(),
                'tipo' => $actividad->getTipo(),
                'inicio_en' => $actividad->getInicioEn()?->format('Y-m-d H:i:s'),
                'fin_en' => $actividad->getFinEn()?->format('Y-m-d H:i:s'),
                'precio_estimado' => $actividad->getPrecioEstimado(),
                'ubicacion' => $actividad->getUbicacion(),
                'destino_id' => $actividad->getDestino()?->getId()
            ]);

            $this->em->persist($propuesta);
            $this->em->flush();

            // Notificar al admin
            $admin = $viaje->getAdminActual();
            if ($admin && $admin->getId() !== $usuario->getId()) {
                $notificacion = new Notificacion();
                $notificacion->setUsuario($admin);
                $notificacion->setViaje($viaje);
                $notificacion->setTipo('nueva_propuesta');
                $notificacion->setPayload([
                    'titulo' => 'Nueva propuesta de actividad',
                    'creado_por' => $usuario->getNombre(),
                    'propuesta_id' => $propuesta->getId(),
                    'viaje_id' => $viaje->getId(),
                    'tipo_propuesta' => 'anadir_actividad',
                    'nombre_actividad' => $actividad->getTitulo()
                ]);
                $this->em->persist($notificacion);
                $this->em->flush();
            }

            $this->logger->info('[PropuestasController->proponerActividad] Propuesta de actividad creada');
            $this->addFlash('success', 'Propuesta de actividad creada correctamente. El administrador la revisará.');
            return $this->redirectToRoute('viajes_actividades_listado', ['id' => $id]);
        }
        return $this->render('viajes/propuestas/proponer_actividad.html.twig', [
            'title' => 'Proponer actividad - TripSync',
            'viaje' => $viaje,
            'form' => $form->createView()
        ]);
    }


    /**
     * Proponer un nuevo alojamiento para el viaje.
     */
    #[Route('/viajes/{id}/propuestas/alojamiento/nuevo', name: 'viajes_propuesta_alojamiento', methods: ['GET', 'POST'])]
    public function proponerAlojamiento(string $id, Request $request): Response {

        $viaje = $this->viajeRepository->find($id);
        if (!$viaje) {
            $this->logger->warning('[PropuestasController->proponerAlojamiento] Viaje no encontrado');
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        /** @var Usuario $usuario */
        $usuario = $this->getUser();
        if (!$usuario instanceof Usuario) {
            $this->logger->warning('[PropuestasController->proponerAlojamiento] Usuario no autenticado');
            $this->addFlash('error', 'Debes iniciar sesión.');
            return $this->redirectToRoute('home');
        }

        // Verificar que el usuario es participante activo (no admin)
        $esParticipante = false;
        $esAdmin = false;
        foreach ($viaje->getParticipantes() as $p) {
            if ($p->getUsuario()->getId() === $usuario->getId() && $p->getEstadoParticipacion() === 'aceptado') {
                $esParticipante = true;
                $esAdmin = $p->getEsAdmin();
                break;
            }
        }

        if (!$esParticipante) {
            $this->logger->warning('[PropuestasController->proponerAlojamiento] Usuario no es participante del viaje');
            $this->addFlash('error', 'Debes ser participante del viaje.');
            return $this->redirectToRoute('home');
        }

        if ($esAdmin) {
            // Si es admin, redirigir a la creación normal
            return $this->redirectToRoute('viajes_alojamientos_nuevo', ['id' => $id]);
        }

        // Crear entidad temporal de Alojamiento para el formulario
        $alojamiento = new Alojamiento();
        $form = $this->createForm(AlojamientoForm::class, $alojamiento, [
            'viaje' => $viaje
        ]);

        // Hacer obligatorios los campos de fecha para propuestas
        $form->add('fecha_checkin', DateType::class, [
            'label' => 'Fecha de check-in',
            'required' => true,
            'widget' => 'single_text',
            'input' => 'datetime_immutable',
            'attr' => ['class' => 'form-control'],
            'help' => 'Fecha de entrada al alojamiento (obligatoria para propuestas)',
            'constraints' => [
                new Assert\NotBlank(['message' => 'La fecha de check-in es obligatoria'])
            ]
        ]);
        $form->add('fecha_checkout', DateType::class, [
            'label' => 'Fecha de check-out',
            'required' => true,
            'widget' => 'single_text',
            'input' => 'datetime_immutable',
            'attr' => ['class' => 'form-control'],
            'help' => 'Fecha de salida del alojamiento (obligatoria para propuestas)',
            'constraints' => [
                new Assert\NotBlank(['message' => 'La fecha de check-out es obligatoria'])
            ]
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Crear propuesta con los datos del alojamiento
            $propuesta = new Propuesta();
            $propuesta->setViaje($viaje);
            $propuesta->setCreadoPor($usuario);
            $propuesta->setTipo('anadir_alojamiento');
            $propuesta->setEstado('pendiente');
            $propuesta->setDatos([
                'titulo' => 'Propuesta para añadir alojamiento: ' . $alojamiento->getNombre(),
                'nombre' => $alojamiento->getNombre(),
                'tipo' => $alojamiento->getTipo(),
                'fecha_checkin' => $alojamiento->getFechaCheckin()?->format('Y-m-d'),
                'fecha_checkout' => $alojamiento->getFechaCheckout()?->format('Y-m-d'),
                'precio_estimado' => $alojamiento->getPrecioEstimado(),
                'direccion' => $alojamiento->getDireccion(),
                'destino_id' => $alojamiento->getDestino()?->getId()
            ]);

            $this->em->persist($propuesta);
            $this->em->flush();

            // Notificar al admin
            $admin = $viaje->getAdminActual();
            if ($admin && $admin->getId() !== $usuario->getId()) {
                $notificacion = new Notificacion();
                $notificacion->setUsuario($admin);
                $notificacion->setViaje($viaje);
                $notificacion->setTipo('nueva_propuesta');
                $notificacion->setPayload([
                    'titulo' => 'Nueva propuesta de alojamiento',
                    'creado_por' => $usuario->getNombre(),
                    'propuesta_id' => $propuesta->getId(),
                    'viaje_id' => $viaje->getId(),
                    'tipo_propuesta' => 'anadir_alojamiento',
                    'nombre_alojamiento' => $alojamiento->getNombre()
                ]);
                $this->em->persist($notificacion);
                $this->em->flush();
            }

            $this->logger->info('[PropuestasController->proponerAlojamiento] Propuesta de alojamiento creada');
            $this->addFlash('success', 'Propuesta de alojamiento creada correctamente. El administrador la revisará.');
            return $this->redirectToRoute('viajes_alojamientos_listado', ['id' => $id]);
        }
        return $this->render('viajes/propuestas/proponer_alojamiento.html.twig', [
            'title' => 'Proponer alojamiento - TripSync',
            'viaje' => $viaje,
            'form' => $form->createView()
        ]);
    }
}
