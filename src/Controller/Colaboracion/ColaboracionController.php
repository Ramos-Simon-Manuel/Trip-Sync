<?php

// declare(strict_types=1);

namespace App\Controller\Colaboracion;

use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Viaje;
use App\Entity\Invitacion;
use App\Entity\Participante;
use App\Entity\Notificacion;

use App\Repository\ViajeRepository;
use App\Repository\InvitacionRepository;
use App\Repository\ParticipanteRepository;
use App\Repository\UsuarioRepository;

use App\Form\InvitacionForm;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

use Ramsey\Uuid\Uuid;

use App\Service\PermisosViajeService;
use Psr\Log\LoggerInterface;


/**
 * Controller para la gestión de la colaboración en viajes.
 */
#[Route('/colaboracion', name: 'colab_')]
#[IsGranted('ROLE_USER')]
class ColaboracionController extends AbstractController {
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ViajeRepository $viajeRepository,
        private InvitacionRepository $invitacionRepository,
        private ParticipanteRepository $participanteRepository,
        private UsuarioRepository $usuarioRepository,
        private PermisosViajeService $permisosService,
        private LoggerInterface $logger
    ) {
    }


    /**
     * Invitar a un usuario a un viaje
     */
    #[Route('/{id}/invitar', name: 'invitar')]
    public function invitar(string $id, Request $request): Response {
        $userIdentifier = $this->getUser()->getUserIdentifier();
        $usuario = $this->usuarioRepository->findOneBy(['username' => $userIdentifier]);
        if (!$usuario) {
            $this->logger->warning('[ColaboracionController->invitar] Usuario no autenticado, redirigiendo al home.');
            return $this->redirectToRoute('home');
        }

        $this->logger->info("[ColaboracionController->invitar] Intentando invitar a un usuario al viaje con ID: $id");
        $viaje = $this->viajeRepository->find($id);

        if (!$viaje) {
            $this->logger->warning('[ColaboracionController->invitar] Viaje no encontrado');
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        // Solo admins pueden invitar
        $permisos = $this->permisosService->verificarPermisos($viaje, 'admin');
        if (!$permisos['success']) {
            $this->addFlash('error', $permisos['error']);
            return $this->redirectToRoute('home');
        }

        $form = $this->createForm(InvitacionForm::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $usuarioInvitado = $form->get('usuario_invitado')->getData();
            $tipo = $form->get('tipo')->getData();
            $mensaje = $form->get('mensaje')->getData();

            // Verificar si ya está invitado o participa
            $participacionExistente = $this->participanteRepository->findParticipacion(
                $id,
                $usuarioInvitado->getId()
            );

            if ($participacionExistente) {
                $this->logger->warning('[ColaboracionController->invitar] Usuario ya participa en el viaje');
                $this->addFlash('error', 'Este usuario ya participa en el viaje');
                return $this->redirectToRoute('colab_invitar', ['id' => $id]);
            }

            // Crear invitación
            $invitacion = new Invitacion();
            $invitacion->setId(Uuid::uuid4()->toString());
            $invitacion->setViaje($viaje);
            $invitacion->setInvitadoPor($this->getUser());
            $invitacion->setUsuarioInvitado($usuarioInvitado);
            $invitacion->setTipo($tipo);
            $invitacion->setMensaje($mensaje ?: 'Te invitamos a unirte a nuestro viaje');
            $invitacion->setEstado('pendiente');

            // Crear notificación
            $notificacion = new Notificacion();
            $notificacion->setId(Uuid::uuid4()->toString());
            $notificacion->setUsuario($usuarioInvitado);
            $notificacion->setTipo('invitacion_viaje');
            $notificacion->setPayload([
                'titulo' => 'Nueva invitación a viaje',
                'mensaje' => "Te han invitado al viaje '{$viaje->getTitulo()}'",
                'invitacion_id' => $invitacion->getId(),
                'leida' => false
            ]);

            $this->entityManager->persist($invitacion);
            $this->entityManager->persist($notificacion);
            $this->entityManager->flush();

            $this->logger->info('[ColaboracionController->invitar] Invitación enviada correctamente');
            $this->addFlash('success', 'Invitación enviada correctamente');
            return $this->redirectToRoute('colab_participantes', ['id' => $id]);
        }
 
        $this->logger->info('[ColaboracionController->invitar] Renderizando formulario de invitación');
        return $this->render('colaboracion/invitar.html.twig', [
            'title' => 'Invitar participantes',
            'viaje' => $viaje,
            'form' => $form->createView(),
        ]);
    }


    /**
     * Listar participantes de un viaje
     */
    #[Route('/{id}/participantes', name: 'participantes')]
    public function participantes(string $id): Response {
        // Obtener usuario actual
        $userIdentifier = $this->getUser()->getUserIdentifier();
        $usuario = $this->usuarioRepository->findOneBy(['username' => $userIdentifier]);
        if (!$usuario) {
            $this->logger->warning('[ColaboracionController->participantes] Usuario no autenticado, redirigiendo al home.');
            return $this->redirectToRoute('home');
        }
        $viaje = $this->viajeRepository->find($id);

        if (!$viaje) {
            $this->logger->warning('[ColaboracionController->participantes] Viaje no encontrado');
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        $permisos = $this->permisosService->verificarPermisos($viaje, 'participante');
        if (!$permisos['success']) {
            $this->addFlash('error', $permisos['error']);
            return $this->redirectToRoute('home');
        }

        $participantes = $this->participanteRepository->findParticipantesAceptados($id);
        $invitacionesPendientes = $this->invitacionRepository->findBy(
            ['viaje' => $id, 'estado' => 'pendiente']
        );

        $adminCheck = $this->permisosService->esAdmin($viaje);

        $this->logger->info('[ColaboracionController->participantes] Renderizando lista de participantes para el viaje ID ' . $id);
        return $this->render('colaboracion/participantes.html.twig', [
            'title' => 'Participantes del viaje',
            'viaje' => $viaje,
            'participantes' => $participantes,
            'invitacionesPendientes' => $invitacionesPendientes,
            'esAdmin' => $adminCheck['success'] && $adminCheck['isAdmin'],
        ]);
    }
}
