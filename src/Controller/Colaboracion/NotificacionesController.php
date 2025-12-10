<?php

namespace App\Controller\Colaboracion;

use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Notificacion;
use App\Entity\Usuario;

use App\Repository\NotificacionRepository;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

use Psr\Log\LoggerInterface;

/**
 * Controller para gestionar las notificaciones del usuario.
 */

class NotificacionesController extends AbstractController {

    public function __construct(
        private EntityManagerInterface $entityManager,
        private NotificacionRepository $notificacionRepo,
        private LoggerInterface $logger

    ) {
    }


    /**
     * Listado de notificaciones del usuario
     */
    #[Route('/notificaciones', name: 'usuario_notificaciones')]
    public function listado(): Response {
        $usuario = $this->getUser();
        if (!$usuario instanceof Usuario) {
            return $this->redirectToRoute('app_login');
        }
        
        $notificaciones = $this->entityManager->getRepository(Notificacion::class)->findBy(['usuario' => $usuario], ['creado_en' => 'DESC']);

        // Contar no leídas
        $noLeidas = array_filter($notificaciones, function ($n) {
            $this->logger->info('[NotificacionesController->listado] Comprobando notificación ID ' . $n->getId());
            return !$n->getLeidoEn();
        });

        // Renderizar vista
        $this->logger->info('[NotificacionesController->listado] Mostrando listado de notificaciones para el usuario ID ' . $usuario->getId());
        return $this->render('notificaciones/notificaciones.html.twig', [
            'title' => 'Notificaciones',
            'notificaciones' => $notificaciones,
            'num_no_leidas' => count($noLeidas)
        ]);
    }


    /**
     * Marca una notificación como leída
     */
    #[Route('/notificaciones/{id}/leer', name: 'usuario_notificacion_leer')]
    public function marcarLeida(string $id): Response {

        $usuario = $this->getUser();
        if (!$usuario instanceof Usuario) {
            return $this->redirectToRoute('app_login');
        }

        // Obtener notificación
        $notificacion = $this->notificacionRepo->find($id);
        if (!$notificacion || $notificacion->getUsuario()->getId() !== $usuario->getId()) {
            $this->addFlash('error', 'La notificación solicitada no existe.');
            $this->logger->warning('[NotificacionesController->marcarLeida] Intento de acceso no autorizado a la notificación ID ' . $id . ' por el usuario ID ' . $usuario->getId());
            return $this->redirectToRoute('usuario_notificaciones');
        }

        // Marcar como leída si no lo está
        if (!$notificacion->getLeidoEn()) {
            $notificacion->setLeidoEn(new \DateTimeImmutable());
            $this->entityManager->flush();
            $this->logger->info('[NotificacionesController->marcarLeida] Notificación marcada como leída para el usuario ID ' . $usuario->getId());
        }

        $this->logger->info('[NotificacionesController->marcarLeida] Redirigir a la lista de notificaciones');
        return $this->redirectToRoute('usuario_notificaciones');
    }


    /**
     * Elimina una notificación
     */
    #[Route('/notificaciones/{id}/eliminar', name: 'usuario_notificacion_eliminar', methods: ['POST'])]
    public function eliminar(string $id): Response {

        $usuario = $this->getUser();
        if (!$usuario instanceof Usuario) {
            return $this->redirectToRoute('app_login');
        }

        // Obtener notificación
        $notificacion = $this->notificacionRepo->find($id);
        if (!$notificacion || $notificacion->getUsuario()->getId() !== $usuario->getId()) {
            $this->addFlash('error', 'La notificación solicitada no existe.');
            $this->logger->warning('[NotificacionesController->eliminar] Intento de acceso no autorizado a la notificación ID ' . $id . ' por el usuario ID ' . $usuario->getId());
            return $this->redirectToRoute('usuario_notificaciones');
        }

        // Eliminar notificación
        $this->entityManager->remove($notificacion);
        $this->entityManager->flush();

        $this->addFlash('success', 'Notificación eliminada correctamente.');
        $this->logger->info('[NotificacionesController->eliminar] Notificación eliminada para el usuario ID ' . $usuario->getId());

        return $this->redirectToRoute('usuario_notificaciones');
    }
}
