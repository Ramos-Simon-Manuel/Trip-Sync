<?php

namespace App\Controller\Colaboracion;

use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Usuario;
use App\Entity\Viaje;
use App\Entity\Participante;
use App\Entity\Invitacion;

use App\Form\InvitacionForm;

use App\Repository\InvitacionRepository;
use App\Repository\ParticipanteRepository;
use App\Repository\UsuarioRepository;
use App\Repository\ViajeRepository;

use App\Service\PermisosViajeService;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use Symfony\Component\Routing\Annotation\Route;

use Psr\Log\LoggerInterface;


/**
 * Controller para gestionar los participantes de un viaje.
 */
#[Route('/viajes/{id}/participantes', name: 'colaboracion_participantes_')]
class ParticipantesController extends AbstractController {
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ViajeRepository $viajeRepository,
        private ParticipanteRepository $participanteRepository,
        private UsuarioRepository $usuarioRepository,
        private InvitacionRepository $invitacionRepository,
        private PermisosViajeService $permisosViajeService,
        private LoggerInterface $logger
    ) {
    }


    /**
     * Listado de participantes del viaje
     */
    #[Route('/listado', name: 'listado', methods: ['GET'])]
    public function listado(string $id): Response {
        $viaje = $this->viajeRepository->find($id);

        if (!$viaje) {
            $this->logger->warning('[ParticipantesController->listado] Viaje no encontrado');
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        $this->permisosViajeService->verificarAcceso($viaje);
        $this->logger->info('[ParticipantesController->listado] Acceso verificado');

        $participantes = $this->participanteRepository->findParticipantesAceptados($viaje->getId());
        $invitacionesPendientes = $this->invitacionRepository->findBy([
            'viaje' => $viaje,
            'estado' => 'pendiente'
        ]);

        $this->logger->info('[ParticipantesController->listado] Renderizando listado de participantes');
        $esAdminResult = $this->permisosViajeService->esAdmin($viaje);
        $esAdmin = is_array($esAdminResult) ? ($esAdminResult['isAdmin'] ?? false) : (bool)$esAdminResult;

        return $this->render('viajes/participantes/listado.html.twig', [
            'title' => 'Participantes - ' . $viaje->getTitulo(),
            'viaje' => $viaje,
            'participantes' => $participantes,
            'invitaciones_pendientes' => $invitacionesPendientes,
            'esAdmin' => $esAdmin,
        ]);
    }


    /**
     * Invitar nuevo participante
     */
    #[Route('/invitar', name: 'invitar', methods: ['GET', 'POST'])]
    public function invitar(string $id, Request $request): Response {

        $viaje = $this->viajeRepository->find($id);

        if (!$viaje) {
            $this->logger->warning('[ParticipantesController->invitar] Viaje no encontrado');
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        $this->permisosViajeService->verificarPermisos($viaje, 'admin');

        $invitacion = new Invitacion();
        $invitacion->setViaje($viaje);
        $invitacion->setInvitadoPor($this->getUser());

        $form = $this->createForm(InvitacionForm::class, $invitacion);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $emailInvitado = $invitacion->getEmailInvitado();

            // Verificar si el usuario ya existe
            $usuarioExistente = $this->usuarioRepository->findOneBy(['correo' => $emailInvitado]);

            if ($usuarioExistente) {
                // Verificar que no esté ya participando activamente
                $participacionExistente = $this->participanteRepository->findParticipacion(
                    $viaje->getId(),
                    $usuarioExistente->getId()
                );

                if ($participacionExistente && $participacionExistente->getEstadoParticipacion() === 'aceptado') {
                    $this->logger->warning('[ParticipantesController->invitar] Usuario ya participa activamente en el viaje');
                    $this->addFlash('error', 'Este usuario ya participa en el viaje.');
                    return $this->redirectToRoute('colaboracion_participantes_listado', ['id' => $id]);
                }

                $invitacion->setUsuarioInvitado($usuarioExistente);
            }

            // Verificar que no haya invitación pendiente
            $invitacionExistente = $this->invitacionRepository->findOneBy([
                'viaje' => $viaje,
                'emailInvitado' => $emailInvitado,
                'estado' => 'pendiente'
            ]);

            if ($invitacionExistente) {
                $this->logger->warning('[ParticipantesController->invitar] Ya existe invitación pendiente');
                $this->addFlash('error', 'Ya existe una invitación pendiente para este email.');
                return $this->redirectToRoute('colaboracion_participantes_listado', ['id' => $id]);
            }

            // Establecer fecha de expiración (30 días)
            $invitacion->setExpiraEn(new \DateTimeImmutable('+30 days'));

            // Persistir primero para generar el ID
            $this->entityManager->persist($invitacion);
            $this->entityManager->flush();

            // Ahora generar enlace de invitación único con el ID ya generado
            $enlace = $this->generateUrl('invitacion_responder', [
                'token' => $invitacion->getId()
            ], true);
            $invitacion->setEnlaceInvitacion($enlace);

            // Notificación interna si el usuario existe
            if ($usuarioExistente) {
                $creadorNombre = 'Admin';
                $usuarioActual = $this->getUser();
                if ($usuarioActual instanceof Usuario) {
                    $creadorNombre = $usuarioActual->getNombre() ?: ($usuarioActual->getUsername() ?? 'Admin');
                } elseif ($usuarioActual && method_exists($usuarioActual, 'getUserIdentifier')) {
                    $creadorNombre = (string) $usuarioActual->getUserIdentifier();
                }

                $notificacion = new \App\Entity\Notificacion();
                $notificacion->setUsuario($usuarioExistente);
                $notificacion->setViaje($viaje);
                $notificacion->setTipo('invitacion_viaje');
                $notificacion->setPayload([
                    'mensaje' => $invitacion->getMensaje(),
                    'enlace' => $enlace,
                    'viaje_id' => $viaje->getId(),
                    'viaje_titulo' => $viaje->getTitulo(),
                    'invitado_por' => $creadorNombre
                ]);
                $this->entityManager->persist($notificacion);
            }

            $this->entityManager->flush();

            $this->logger->info('[ParticipantesController->invitar] Invitación enviada correctamente');
            $this->addFlash('success', 'Invitación enviada correctamente.');
            return $this->redirectToRoute('colaboracion_participantes_listado', ['id' => $id]);
        }

        // Renderizar formulario
        $this->logger->info('[ParticipantesController->invitar] Renderizando formulario de invitación');
        return $this->render('viajes/participantes/invitar.html.twig', [
            'title' => 'Invitar Participante - ' . $viaje->getTitulo(),
            'viaje' => $viaje,
            'form' => $form->createView(),
        ]);
    }


    /**
     * Cambiar rol de un participante
     */
    #[Route('/{participanteId}/cambiar-rol', name: 'cambiar_rol', methods: ['GET', 'POST'])]
    public function cambiarRol(string $id, string $participanteId, Request $request): Response {

        $viaje = $this->viajeRepository->find($id);
        $participante = $this->participanteRepository->find($participanteId);

        if (!$viaje || !$participante || $participante->getViaje()->getId() !== $viaje->getId()) {
            $this->logger->warning('[ParticipantesController->cambiarRol] Participante no encontrado');
            $this->addFlash('error', 'El participante solicitado no existe o no pertenece a este viaje.');
            return $this->redirectToRoute('home');
        }

        $this->permisosViajeService->verificarPermisos($viaje, 'admin');

        if ($request->isMethod('GET')) {
            return $this->render('viajes/participantes/cambiar_rol.html.twig', [
                'title' => 'Cambiar Rol - ' . $viaje->getTitulo(),
                'viaje' => $viaje,
                'participante' => $participante,
                'participantes' => []
            ]);
        }

        // Verificar token CSRF
        if (!$this->isCsrfTokenValid('cambiar_rol_' . $participanteId, $request->request->get('_token'))) {
            $this->logger->warning('[ParticipantesController->cambiarRol] Token CSRF inválido');
            $this->addFlash('error', 'Token CSRF inválido.');
            return $this->redirectToRoute('colaboracion_participantes_listado', ['id' => $id]);
        }

        $nuevoRol = $request->request->get('nuevo_rol') === 'admin';
        $participante->setEsAdmin($nuevoRol);

        if ($nuevoRol) {
            // Encontrar el admin actual
            $adminActual = $this->participanteRepository->findOneBy(['viaje' => $viaje, 'es_admin' => true]);
            if ($adminActual && $adminActual->getId() !== $participante->getId()) {
                $adminActual->setEsAdmin(false);
                // Notificación al admin actual
                $notificacionAdmin = new \App\Entity\Notificacion();
                $notificacionAdmin->setUsuario($adminActual->getUsuario());
                $notificacionAdmin->setViaje($viaje);
                $notificacionAdmin->setTipo('cambio_rol_viaje');
                $notificacionAdmin->setPayload([
                    'mensaje' => 'Tus permisos de administrador han sido revocados en el viaje "' . $viaje->getTitulo() . '" porque se nombró a otro administrador.',
                    'viaje_id' => $viaje->getId(),
                    'cambiado_por' => 'admin'
                ]);
                $this->entityManager->persist($notificacionAdmin);
            }
            // Actualizar el admin actual del viaje
            $viaje->setAdminActual($participante->getUsuario());
        } else {
            // Si se revoca, y era el admin, dejar sin admin
            $viaje->setAdminActual(null);
        }

        // Notificación de cambio de rol
        $notificacion = new \App\Entity\Notificacion();
        $notificacion->setUsuario($participante->getUsuario());
        $notificacion->setViaje($viaje);
        $notificacion->setTipo('cambio_rol_viaje');
        $notificacion->setPayload([
            'mensaje' => $nuevoRol ? 'Has sido promovido a administrador en el viaje "' . $viaje->getTitulo() . '".' : 'Tus permisos de administrador han sido revocados en el viaje "' . $viaje->getTitulo() . '".',
            'viaje_id' => $viaje->getId(),
            'cambiado_por' => 'admin'
        ]);

        $this->entityManager->persist($notificacion);
        $this->entityManager->flush();

        $mensaje = $nuevoRol ? 'Participante nombrado como administrador.' : 'Permisos de administrador revocados.';
        $this->logger->info('[ParticipantesController->cambiarRol] Rol de participante cambiado');
        $this->addFlash('success', $mensaje);

        $this->logger->info('[ParticipantesController->cambiarRol] Redirigiendo a la lista de participantes');
        return $this->redirectToRoute('colaboracion_participantes_listado', ['id' => $id]);
    }


    /**
     * Expulsar participante
     */
    #[Route('/{participanteId}/expulsar', name: 'expulsar', methods: ['GET', 'POST'])]
    public function expulsar(string $id, string $participanteId, Request $request): Response {

        $viaje = $this->viajeRepository->find($id);
        $participante = $this->participanteRepository->find($participanteId);

        if (!$viaje || !$participante || $participante->getViaje()->getId() !== $viaje->getId()) {
            $this->logger->warning('[ParticipantesController->expulsar] Participante no encontrado');
            $this->addFlash('error', 'El participante solicitado no existe o no pertenece a este viaje.');
            return $this->redirectToRoute('home');
        }

        $this->permisosViajeService->verificarPermisos($viaje, 'admin');
        // 
        if ($request->isMethod('GET')) {
            return $this->render('viajes/participantes/expulsar.html.twig', [
                'title' => 'Expulsar Participante - ' . $viaje->getTitulo(),
                'viaje' => $viaje,
                'participante' => $participante,
                'participantes' => []
            ]);
        }

        // Verificar token CSRF
        if (!$this->isCsrfTokenValid('expulsar_' . $participanteId, $request->request->get('_token'))) {
            $this->logger->warning('[ParticipantesController->expulsar] Token CSRF inválido');
            $this->addFlash('error', 'Token CSRF inválido.');
            return $this->redirectToRoute('colaboracion_participantes_listado', ['id' => $id]);
        }

        $motivo = $request->request->get('motivo');

        $participante->setEstadoParticipacion('abandonado');
        // Notificación al expulsado
        $notificacion = new \App\Entity\Notificacion();
        $notificacion->setUsuario($participante->getUsuario());
        $notificacion->setViaje($viaje);
        $notificacion->setTipo('expulsion_viaje');
        $notificacion->setPayload([
            'mensaje' => 'Has sido expulsado del viaje "' . $viaje->getTitulo() . '".',
            'motivo' => $motivo,
            'viaje_id' => $viaje->getId(),
            'expulsado_por' => ($this->getUser() instanceof Usuario && method_exists($this->getUser(), '__toString'))
                ? (string)$this->getUser()
                : 'admin'
        ]);

        $this->entityManager->persist($notificacion);
        $this->entityManager->flush();

        $this->logger->info('[ParticipantesController->expulsar] Participante expulsado del viaje');
        $this->addFlash('success', 'Participante expulsado del viaje.');
        return $this->redirectToRoute('colaboracion_participantes_listado', ['id' => $id]);
    }

    
    /**
     * Cancelar invitación
     */
    #[Route('/invitaciones/{invitacionId}/cancelar', name: 'cancelar_invitacion', methods: ['POST'])]
    public function cancelarInvitacion(string $id, string $invitacionId, Request $request): Response {
        $viaje = $this->viajeRepository->find($id);
        $invitacion = $this->invitacionRepository->find($invitacionId);

        if (!$viaje || !$invitacion || $invitacion->getViaje()->getId() !== $viaje->getId()) {
            $this->logger->warning('[ParticipantesController->cancelarInvitacion] Invitación no encontrada');
            $this->addFlash('error', 'La invitación solicitada no existe o no pertenece a este viaje.');
            return $this->redirectToRoute('home');
        }

        $this->permisosViajeService->verificarPermisos($viaje, 'admin');

        // Verificar token CSRF
        if (!$this->isCsrfTokenValid('cancelar_invitacion_' . $invitacionId, $request->request->get('_token'))) {
            $this->logger->warning('[ParticipantesController->cancelarInvitacion] Token CSRF inválido');
            $this->addFlash('error', 'Token CSRF inválido.');
            return $this->redirectToRoute('colaboracion_participantes_listado', ['id' => $id]);
        }

        $this->entityManager->remove($invitacion);
        $this->entityManager->flush();

        $this->logger->info('[ParticipantesController->cancelarInvitacion] Invitación cancelada');
        $this->addFlash('success', 'Invitación cancelada.');
        return $this->redirectToRoute('colaboracion_participantes_listado', ['id' => $id]);
    }

    /**
     * Permite a un participante abandonar el viaje.
     * Si el participante es el único admin en un viaje con más participantes, se le impedirá hasta nombrar otro admin.
     * Si el participante es el único participante del viaje, al confirmar se borrará el viaje y sus dependencias.
     */
    #[Route('/abandonar', name: 'abandonar', methods: ['GET', 'POST'])]
    public function abandonar(string $id, Request $request): Response {
        $viaje = $this->viajeRepository->find($id);

        if (!$viaje) {
            $this->logger->warning('[ParticipantesController->abandonar] Viaje no encontrado');
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        /** @var Usuario $usuario */
        $usuario = $this->getUser();
        if (!$usuario instanceof Usuario) {
            $this->logger->warning('[ParticipantesController->abandonar] Usuario no autenticado');
            $this->addFlash('error', 'Debes iniciar sesión.');
            return $this->redirectToRoute('home');
        }

        // Buscar participación del usuario
        $participacion = $this->participanteRepository->findParticipacion($viaje->getId(), $usuario->getId());
        if (!$participacion) {
            $this->logger->warning('[ParticipantesController->abandonar] Usuario no participa en el viaje');
            $this->addFlash('error', 'No participas en este viaje.');
            return $this->redirectToRoute('home');
        }

        // Obtener participantes aceptados y contar admins
        $participantesAceptados = $this->participanteRepository->findParticipantesAceptados($viaje->getId());
        $numParticipantes = count($participantesAceptados);
        $numAdmins = 0;
        foreach ($participantesAceptados as $p) {
            if ($p->getEsAdmin()) $numAdmins++;
        }

        // Si hay más participantes y el usuario es admin y es el único admin => impedir abandonar
        if ($participacion->getEsAdmin() && $numParticipantes > 1 && $numAdmins <= 1) {
            $this->logger->warning('[ParticipantesController->abandonar] Intento de admin único de abandonar sin delegar');
            $this->addFlash('error', 'Eres el único administrador. Antes de abandonar debes asignar otro administrador.');
            return $this->redirectToRoute('viajes_resumen', ['id' => $viaje->getId()]);
        }

        // Si es GET y será borrado el viaje (solo participante) mostrar confirmación
        if ($request->isMethod('GET') && $numParticipantes <= 1) {
            // mostrar advertencia: al abandonar se borrará el viaje
            return $this->render('viajes/participantes/confirm_abandonar.html.twig', [
                'viaje' => $viaje
            ]);
        }

        // Procesar POST: realizar abandono o eliminación
        if ($request->isMethod('POST')) {
            // Verificar token CSRF
            if (!$this->isCsrfTokenValid('abandonar_' . $viaje->getId(), $request->request->get('_token'))) {
                $this->logger->warning('[ParticipantesController->abandonar] Token CSRF inválido');
                $this->addFlash('error', 'Token CSRF inválido.');
                return $this->redirectToRoute('viajes_resumen', ['id' => $viaje->getId()]);
            }

            // Si es el único participante, borrar viaje y relacionadas
            if ($numParticipantes <= 1) {
                try {
                    $this->logger->info('[ParticipantesController->abandonar] Único participante -- borrando viaje ' . $viaje->getId());
                    $this->entityManager->remove($viaje);
                    $this->entityManager->flush();
                    $this->addFlash('success', 'Has abandonado el viaje. El viaje y sus datos relacionados han sido eliminados.');
                    return $this->redirectToRoute('dashboard_panel_principal');
                } catch (\Exception $e) {
                    $this->logger->error('[ParticipantesController->abandonar] Error al borrar viaje: ' . $e->getMessage());
                    $this->addFlash('error', 'Error al borrar el viaje. Contacta con soporte.');
                    return $this->redirectToRoute('viajes_resumen', ['id' => $viaje->getId()]);
                }
            }

            // En caso normal, marcar participante como 'abandonado'
            $participacion->setEstadoParticipacion('abandonado');
            $this->entityManager->persist($participacion);

            // Notificar al resto/ al admin
            $notificacion = new \App\Entity\Notificacion();
            $notificacion->setUsuario($viaje->getCreadoPor());
            $notificacion->setViaje($viaje);
            $notificacion->setTipo('abandono_participante');
            $notificacion->setPayload([
                'mensaje' => $usuario->getNombre() . ' ha abandonado el viaje "' . $viaje->getTitulo() . '"',
                'viaje_id' => $viaje->getId(),
                'usuario_id' => $usuario->getId()
            ]);
            $this->entityManager->persist($notificacion);

            $this->entityManager->flush();

            $this->logger->info('[ParticipantesController->abandonar] Usuario ha abandonado el viaje');
            $this->addFlash('success', 'Has abandonado el viaje.');
            return $this->redirectToRoute('dashboard_panel_principal');
        }

        // Fallback
        return $this->redirectToRoute('viajes_resumen', ['id' => $viaje->getId()]);
    }
}
