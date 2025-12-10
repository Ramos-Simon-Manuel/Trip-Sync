<?php

namespace App\Controller\Viajes;

use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Alojamiento;
use App\Entity\Viaje;

use App\Form\AlojamientoForm;

use App\Repository\AlojamientoRepository;
use App\Repository\DestinoRepository;
use App\Repository\ParticipanteRepository;
use App\Repository\ViajeRepository;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

use Psr\Log\LoggerInterface;

use App\Service\PermisosViajeService;

#[Route('/viajes/{id}/alojamientos', name: 'viajes_alojamientos_')]
#[IsGranted('ROLE_USER')]
class AlojamientosController extends AbstractController {
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ViajeRepository $viajeRepository,
        private AlojamientoRepository $alojamientoRepository,
        private DestinoRepository $destinoRepository,
        private ParticipanteRepository $participanteRepository,
        private LoggerInterface $logger,
        private PermisosViajeService $permisosViajeService
    ) {
    }

    /**
     * Listado de alojamientos de un viaje en concreto
     */
    #[Route('/listado', name: 'listado', methods: ['GET', 'POST'])]
    public function listado(string $id): Response {

        $viaje = $this->viajeRepository->find($id);
        if (!$viaje) {
            $this->logger->error('[AlojamientosController->listado] El viaje solicitado no existe.');
            $this->addFlash('error', 'El viaje solicitado no existe.');

            $this->logger->info('[AlojamientosController->listado] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }

        // Verificar permisos de acceso al viaje
        $permiso = $this->permisosViajeService->verificarAcceso($viaje);
        if (!$permiso['success']) {
            $this->logger->error('[AlojamientosController->listado] No tienes acceso a este viaje.');
            $this->addFlash('error', $permiso['error'] ?? 'No tienes acceso a este viaje.');

            $this->logger->info('[AlojamientosController->listado] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }

        // Obtener alojamientos ordenados por fecha de check-in
        $alojamientos = $this->alojamientoRepository->findBy(
            ['viaje' => $viaje],
            ['fecha_checkin' => 'ASC']
        );

        // Renderizar la vista con los alojamientos
        $this->logger->info('[AlojamientosController->listado] Renderizando lista de alojamientos para el viaje ID: ' . $id);
        return $this->render('viajes/alojamientos/listado.html.twig', [
            'title' => 'Alojamientos - ' . $viaje->getTitulo(),
            'viaje' => $viaje,
            'alojamientos' => $alojamientos,
            'esAdmin' => $this->permisosViajeService->esAdmin($viaje)['isAdmin'] ?? false,
        ]);
    }

    /**
     * Añadir un nuevo alojamiento a un viaje
     */
    #[Route('/nuevo', name: 'nuevo', methods: ['GET', 'POST'])]
    public function nuevo(string $id, Request $request): Response {

        // Obtener el viaje
        $viaje = $this->viajeRepository->find($id);
        if (!$viaje) {
            $this->logger->error('[AlojamientosController->nuevo] El viaje solicitado no existe.');
            $this->addFlash('error', 'El viaje solicitado no existe.');

            $this->logger->info('[AlojamientosController->nuevo] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }

        // Verificar permisos de acceso al viaje
        $permiso = $this->permisosViajeService->verificarPermisos($viaje, 'admin');
        if (!$permiso['success']) {
            $this->logger->error('[AlojamientosController->nuevo] Solo los administradores pueden añadir alojamientos.');
            $this->addFlash('error', $permiso['error'] ?? 'Solo los administradores pueden añadir alojamientos.');

            $this->logger->info('[AlojamientosController->nuevo] Redirigiendo a la lista de alojamientos.');
            return $this->redirectToRoute('viajes_alojamientos_listado', ['id' => $id]);
        }
        
        // Crear el formulario y manejar la solicitud
        $alojamiento = new Alojamiento();
        $alojamiento->setViaje($viaje);
        $alojamiento->setCreadoPor($this->getUser());
        $form = $this->createForm(AlojamientoForm::class, $alojamiento, [
            'viaje' => $viaje
        ]);

        // Manejar la solicitud del formulario
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($alojamiento);
            $this->entityManager->flush();
            $this->logger->info('[AlojamientosController->nuevo] Alojamiento añadido correctamente.');
            $this->addFlash('success', 'Alojamiento añadido correctamente.');

            $this->logger->info('[AlojamientosController->nuevo] Redirigiendo a la lista de alojamientos.');
            return $this->redirectToRoute('viajes_alojamientos_listado', ['id' => $id]);
        }

        // Renderizar el formulario de nuevo alojamiento
        $this->logger->info('[AlojamientosController->nuevo] Renderizando formulario de nuevo alojamiento.');
        return $this->render('viajes/alojamientos/crear.html.twig', [
            'title' => 'Nuevo Alojamiento - ' . $viaje->getTitulo(),
            'viaje' => $viaje,
            'form' => $form->createView(),
        ]);
    }


    /**
     * Editar un alojamiento existente
     */
    #[Route('/{alojamientoId}/editar', name: 'editar', methods: ['GET', 'POST'])]
    public function editar(string $id, string $alojamientoId, Request $request): Response {

        $viaje = $this->viajeRepository->find($id);
        $alojamiento = $this->alojamientoRepository->find($alojamientoId);

        // Verificar si el alojamiento existe y pertenece al viaje
        if (!$viaje || !$alojamiento || $alojamiento->getViaje()->getId() !== $viaje->getId()) {
            $this->logger->error('[AlojamientosController->editar] El alojamiento solicitado no existe o no pertenece a este viaje.');
            $this->addFlash('error', 'El alojamiento solicitado no existe o no pertenece a este viaje.');

            $this->logger->info('[AlojamientosController->editar] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }

        // Verificar permisos de edición
        $permiso = $this->permisosViajeService->verificarPermisos($viaje, 'admin');
        if (!$permiso['success']) {
            $this->logger->error('[AlojamientosController->editar] Solo los administradores pueden editar alojamientos.');
            $this->addFlash('error', $permiso['error'] ?? 'Solo los administradores pueden editar alojamientos.');

            $this->logger->info('[AlojamientosController->editar] Redirigiendo a la lista de alojamientos.');
            return $this->redirectToRoute('viajes_alojamientos_listado', ['id' => $id]);
        }

        // Crear el formulario y manejar la solicitud
        $form = $this->createForm(AlojamientoForm::class, $alojamiento, [
            'viaje' => $viaje
        ]);

        // Manejar la solicitud del formulario
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->logger->info('[AlojamientosController->editar] Alojamiento actualizado correctamente.');
            $this->addFlash('success', 'Alojamiento actualizado correctamente.');

            $this->logger->info('[AlojamientosController->editar] Redirigiendo a la lista de alojamientos.');
            return $this->redirectToRoute('viajes_alojamientos_listado', ['id' => $id]);
        }

        // Renderizar el formulario de edición de alojamiento
        $this->logger->info('[AlojamientosController->editar] Renderizando formulario de edición de alojamiento.');
        return $this->render('viajes/alojamientos/editar.html.twig', [
            'title' => 'Editar Alojamiento - ' . $viaje->getTitulo(),
            'viaje' => $viaje,
            'alojamiento' => $alojamiento,
            'form' => $form->createView(),
        ]);
    }


    /**
     * Eliminar un alojamiento existente
     */
    #[Route('/{alojamientoId}/eliminar', name: 'eliminar', methods: ['POST'])]
    public function eliminar(string $id, string $alojamientoId, Request $request): Response {

        $viaje = $this->viajeRepository->find($id);
        $alojamiento = $this->alojamientoRepository->find($alojamientoId);

        // Verificar si el alojamiento existe y pertenece al viaje
        if (!$viaje || !$alojamiento || $alojamiento->getViaje()->getId() !== $viaje->getId()) {
            $this->logger->error('[AlojamientosController->eliminar] El alojamiento solicitado no existe o no pertenece a este viaje.');
            $this->addFlash('error', 'El alojamiento solicitado no existe o no pertenece a este viaje.');

            $this->logger->info('[AlojamientosController->eliminar] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }

        // Verificar permisos de eliminación
        $permiso = $this->permisosViajeService->verificarPermisos($viaje, 'admin');
        if (!$permiso['success']) {
            $this->logger->error('[AlojamientosController->eliminar] Solo los administradores pueden eliminar alojamientos.');
            $this->addFlash('error', $permiso['error'] ?? 'Solo los administradores pueden eliminar alojamientos.');

            $this->logger->info('[AlojamientosController->eliminar] Redirigiendo a la lista de alojamientos.');
            return $this->redirectToRoute('viajes_alojamientos_listado', ['id' => $id]);
        }

        // Verificar token CSRF
        if (!$this->isCsrfTokenValid('eliminar_alojamiento_' . $alojamientoId, $request->request->get('_token'))) {
            $this->logger->error('[AlojamientosController->eliminar] Token CSRF inválido.');
            $this->addFlash('error', 'Token CSRF inválido.');

            $this->logger->info('[AlojamientosController->eliminar] Redirigiendo a la lista de alojamientos.');
            return $this->redirectToRoute('viajes_alojamientos_listado', ['id' => $id]);
        }

        $this->entityManager->remove($alojamiento);
        $this->entityManager->flush();
        $this->logger->info('[AlojamientosController->eliminar] Alojamiento eliminado correctamente.');
        $this->addFlash('success', 'Alojamiento eliminado correctamente.');
    
        // Redirigir a la lista de alojamientos
        $this->logger->info('[AlojamientosController->eliminar] Redirigiendo a la lista de alojamientos.');
        return $this->redirectToRoute('viajes_alojamientos_listado', ['id' => $id]);
    }


    /**
     * Detalle de un alojamiento específico
     */
    #[Route('/{alojamientoId}', name: 'detalle', methods: ['GET'])]
    public function detalle(string $id, string $alojamientoId): Response {

        $viaje = $this->viajeRepository->find($id);
        $alojamiento = $this->alojamientoRepository->find($alojamientoId);

        // Verificar si el alojamiento existe y pertenece al viaje
        if (!$viaje || !$alojamiento || $alojamiento->getViaje()->getId() !== $viaje->getId()) {
            $this->logger->error('[AlojamientosController->detalle] El alojamiento solicitado no existe o no pertenece a este viaje.');
            $this->addFlash('error', 'El alojamiento solicitado no existe o no pertenece a este viaje.');

            $this->logger->info('[AlojamientosController->detalle] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }

        // Verificar permisos de acceso al viaje
        $permiso = $this->permisosViajeService->verificarAcceso($viaje);
        if (!$permiso['success']) {
            $this->logger->error('[AlojamientosController->detalle] No tienes acceso a este viaje.');
            $this->addFlash('error', $permiso['error'] ?? 'No tienes acceso a este viaje.');

            $this->logger->info('[AlojamientosController->detalle] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }

        // Renderizar la vista de detalle del alojamiento
        $this->logger->info('[AlojamientosController->detalle] Renderizando detalle del alojamiento ID: ' . $alojamientoId);
        return $this->render('viajes/alojamientos/detalle.html.twig', [
            'title' => $alojamiento->getNombre() . ' - ' . $viaje->getTitulo(),
            'viaje' => $viaje,
            'alojamiento' => $alojamiento,
            'esAdmin' => $this->permisosViajeService->esAdmin($viaje)['isAdmin'] ?? false,
        ]);
    }
}
