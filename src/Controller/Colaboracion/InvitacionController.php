<?php

namespace App\Controller\Colaboracion;

use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Usuario;
use App\Entity\Participante;
use App\Entity\Notificacion;

use App\Repository\InvitacionRepository;
use App\Repository\ParticipanteRepository;

use App\Service\PermisosViajeService;

use Ramsey\Uuid\Uuid;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

use Psr\Log\LoggerInterface;

/**
 * Controller para gestionar invitaciones a viajes.
 */
class InvitacionController extends AbstractController {
    public function __construct(
        private EntityManagerInterface $entityManager,
        private InvitacionRepository $invitacionRepository,
        private ParticipanteRepository $participanteRepository,
        private LoggerInterface $logger
    ) {
    }

    /**
     * Responder a una invitación (aceptar o rechazar)
     */
    #[Route('/invitacion/{token}', name: 'invitacion_responder', methods: ['GET', 'POST'])]
    public function responder(string $token, Request $request): Response {

        $invitacion = $this->invitacionRepository->find($token);

        if (!$invitacion) {
            $this->logger->warning('[InvitacionController->responder] Invitación no encontrada');
            $this->addFlash('error', 'La invitación solicitada no existe.');
            return $this->redirectToRoute('home');
        }

        // Verificar que la invitación esté activa, falta implementar logica de eliminacion de invitaciones caducadas
     

        // Si el usuario no está autenticado y tiene email asociado, mostrar form de registro/login
        if (!$this->getUser()) {

            if ($invitacion->getEmailInvitado()) {
                return $this->render('invitacion/no_autenticado.html.twig', [
                    'invitacion' => $invitacion,
                    'email_sugerido' => $invitacion->getEmailInvitado()
                ]);

            } else {
                $this->logger->info('[InvitacionController->responder] Usuario no autenticado intentando responder invitación');
                $this->addFlash('error', 'Debes iniciar sesión para responder a esta invitación.');
                return $this->redirectToRoute('app_login');
            }
        }

        /** @var Usuario $usuario */
        $usuario = $this->getUser();

        // Verificar que el usuario puede responder a esta invitación
        if ($invitacion->getUsuarioInvitado() && $invitacion->getUsuarioInvitado()->getId() !== $usuario->getId()) {
            $this->logger->warning('[InvitacionController->responder] Usuario sin permisos para responder invitación');
            $this->addFlash('error', 'No tienes permisos para responder a esta invitación.');
            return $this->redirectToRoute('dashboard_panel_principal');
        }

        if ($request->isMethod('POST')) {
            // Verificar CSRF token
            if (!$this->isCsrfTokenValid('responder_invitacion_' . $token, $request->request->get('_token'))) {
                $this->logger->warning('[InvitacionController->responder] Token CSRF inválido');
                $this->addFlash('error', 'Token CSRF inválido.');
                return $this->redirectToRoute('invitacion_responder', ['token' => $token]);
            }

            $accion = $request->request->get('accion');

            if ($accion === 'aceptar') {
                return $this->aceptarInvitacion($invitacion, $usuario);
            } elseif ($accion === 'rechazar') {
                return $this->rechazarInvitacion($invitacion);
            }
        }

        return $this->render('invitacion/responder.html.twig', [
            'invitacion' => $invitacion,
            'viaje' => $invitacion->getViaje(),
        ]);
    }


    /**
     *  Metodo para aceptar una invitación
     * @param mixed $invitacion
     * @param mixed $usuario
     */
    private function aceptarInvitacion($invitacion, $usuario): Response {
        try {
            // Verificar participación existente
            $participacionExistente = $this->participanteRepository->findParticipacion(
                $invitacion->getViaje()->getId(),
                $usuario->getId()
            );

            // Si ya participa activamente, redirigir con mensaje de error 
            if ($participacionExistente && $participacionExistente->getEstadoParticipacion() === 'aceptado') {
                $this->logger->info('[InvitacionController->aceptarInvitacion] Usuario ya participa activamente en el viaje');
                $this->addFlash('error', 'Ya participas en este viaje.');
                return $this->redirectToRoute('viajes_resumen', ['id' => $invitacion->getViaje()->getId()]);
            }

            if ($participacionExistente && $participacionExistente->getEstadoParticipacion() === 'abandonado') {
                // Re-activar participación
                $participacionExistente->setEstadoParticipacion('aceptado');
                $participante = $participacionExistente;
                $this->logger->info('[InvitacionController->aceptarInvitacion] Participación re-activada');
            } else {
                // Crear nueva participación
                $participante = new Participante();
                $participante->setViaje($invitacion->getViaje());
                $participante->setUsuario($usuario);
                $participante->setEstadoParticipacion('aceptado');
                $participante->setEsAdmin($invitacion->getTipo() === 'viajero');
                $this->entityManager->persist($participante);
                $this->logger->info('[InvitacionController->aceptarInvitacion] Nueva participación creada');
            }

            // Marcar invitación como aceptada
            $invitacion->setEstado('aceptada');

            // Notificar al usuario que envió la invitación
            $notificacion = new Notificacion();
            $notificacion->setId(Uuid::uuid4()->toString());
            $notificacion->setUsuario($invitacion->getInvitadoPor());
            $notificacion->setTipo('invitacion_aceptada');
            $notificacion->setPayload([
                'titulo' => 'Invitación aceptada',
                'mensaje' => "{$usuario->getNombre()} ha aceptado tu invitación para unirse a '{$invitacion->getViaje()->getTitulo()}'",
                'viaje_id' => $invitacion->getViaje()->getId(),
                'usuario_id' => $usuario->getId(),
                'leida' => false
            ]);

            $this->entityManager->persist($notificacion);

            $this->entityManager->flush();

            $this->logger->info('[InvitacionController->aceptarInvitacion] Invitación aceptada exitosamente');
            $this->addFlash('success', '¡Te has unido al viaje exitosamente!');

            $this->logger->info('[InvitacionController->aceptarInvitacion] Redirigiendo a resumen de viaje');
            return $this->redirectToRoute('viajes_resumen', ['id' => $invitacion->getViaje()->getId()]);

        } catch (\Exception $e) {
            $this->logger->error('[InvitacionController->aceptarInvitacion] Error al aceptar invitación');

            $this->addFlash('error', 'Ha ocurrido un error al procesar la invitación.');
            return $this->redirectToRoute('dashboard_panel_principal');
        }
    }


    /**
     *  Metodo para rechazar una invitación
     * @param mixed $invitacion
     */
    private function rechazarInvitacion($invitacion): Response {

        /** @var Usuario $usuario */
        $usuario = $this->getUser();

        $invitacion->setEstado('rechazada');

        // Notificar al usuario que envió la invitación
        $notificacion = new Notificacion();
        $notificacion->setId(Uuid::uuid4()->toString());
        $notificacion->setUsuario($invitacion->getInvitadoPor());
        $notificacion->setTipo('invitacion_rechazada');
        $notificacion->setPayload([
            'titulo' => 'Invitación rechazada',
            'mensaje' => "{$usuario->getNombre()} ha rechazado tu invitación para unirse a '{$invitacion->getViaje()->getTitulo()}'",
            'viaje_id' => $invitacion->getViaje()->getId(),
            'leida' => false
        ]);

        $this->entityManager->persist($notificacion);

        $this->entityManager->flush();

        $this->logger->info('[InvitacionController->rechazarInvitacion] Invitación rechazada');
        $this->addFlash('info', 'Has rechazado la invitación al viaje.');

        $this->logger->info('[InvitacionController->rechazarInvitacion] Redirigiendo a panel principal');
        return $this->redirectToRoute('dashboard_panel_principal');
    }
}
