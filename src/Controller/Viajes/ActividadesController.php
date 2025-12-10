<?php

namespace App\Controller\Viajes;

use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Actividad;
use App\Entity\Viaje;

use App\Form\ActividadForm;

use App\Repository\ActividadRepository;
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

/**
 * Controlador para gestionar las actividades de un viaje.
 */
#[Route('/viajes/{id}/actividades', name: 'viajes_actividades_')]
#[IsGranted('ROLE_USER')]
class ActividadesController extends AbstractController {
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ViajeRepository $viajeRepository,
        private ActividadRepository $actividadRepository,
        private DestinoRepository $destinoRepository,
        private ParticipanteRepository $participanteRepository,
        private LoggerInterface $logger,
        private PermisosViajeService $permisosViajeService
    ) {
    }


    /**
     * Listado de actividades de un viaje en concreto
     */
    #[Route('/listado', name: 'listado', methods: ['GET','POST'])]
    public function listado(string $id, Request $request): Response {

        // Obtener el viaje
        $viaje = $this->viajeRepository->find($id);
        if (!$viaje) {
            $this->logger->error('[ActividadesController->listado] El viaje solicitado no existe.');
            $this->addFlash('error', 'El viaje solicitado no existe.');

            $this->logger->info('[ActividadesController->listado] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }

        // Verificar permisos de acceso
        $permiso = $this->permisosViajeService->verificarAcceso($viaje);
        if (!$permiso['success']) {
            $this->logger->error('[ActividadesController->listado] No tienes acceso a este viaje.');
            $this->addFlash('error', $permiso['error'] ?? 'No tienes acceso a este viaje.');

            $this->logger->info('[ActividadesController->listado] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }

        // Filtro por fase
        $faseSeleccionada = $request->query->get('fase', 'todas');
        $criterios = ['viaje' => $viaje];

        $actividades = $this->actividadRepository->findBy(
            $criterios,
            ['inicio_en' => 'ASC']
        );

        $esAdminResult = $this->permisosViajeService->esAdmin($viaje);
        
        // Renderizar la vista
        $this->logger->info('[ActividadesController->listado] Renderizando lista de actividades para el viaje ID: ' . $id);
        return $this->render('viajes/actividades/listado.html.twig', [
            'title' => 'Actividades - ' . $viaje->getTitulo(),
            'viaje' => $viaje,
            'actividades' => $actividades,
            'esAdmin' => $esAdminResult['isAdmin'] ?? false,
            'faseSeleccionada' => $faseSeleccionada,
        ]);
    }


    /**
     * Añadir una nueva actividad a un viaje
     */
    #[Route('/nueva', name: 'nueva', methods: ['GET','POST'])]
    public function nueva(string $id, Request $request): Response {

        // Obtener el viaje
        $viaje = $this->viajeRepository->find($id);
        if (!$viaje) {
            $this->logger->error('[ActividadesController->nueva] El viaje solicitado no existe.');
            $this->addFlash('error', 'El viaje solicitado no existe.');

            $this->logger->info('[ActividadesController->nueva] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }

        // Verificar permisos de administrador
        $permiso = $this->permisosViajeService->verificarPermisos($viaje, 'admin');
        if (!$permiso['success']) {
            $this->logger->error('[ActividadesController->nueva] Solo los administradores pueden añadir actividades.');
            $this->addFlash('error', $permiso['error'] ?? 'Solo los administradores pueden añadir actividades.');

            $this->logger->info('[ActividadesController->nueva] Redirigiendo a la lista de actividades.');
            return $this->redirectToRoute('viajes_actividades_listado', ['id' => $id]);
        }

        // Crear el formulario
        $actividad = new Actividad();
        $actividad->setViaje($viaje);
        $actividad->setCreadoPor($this->getUser());
        $form = $this->createForm(ActividadForm::class, $actividad, [
            'viaje' => $viaje
        ]);

        // Procesar el formulario
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($actividad);
            $this->entityManager->flush();
            $this->logger->info('[ActividadesController->nueva] Actividad añadida correctamente.');
            $this->addFlash('success', 'Actividad añadida correctamente.');

            $this->logger->info('[ActividadesController->nueva] Redirigiendo a la lista de actividades.');
            return $this->redirectToRoute('viajes_actividades_listado', ['id' => $id]);
        }

        // Renderizar la vista
        $this->logger->info('[ActividadesController->nueva] Renderizando formulario de nueva actividad.');
        return $this->render('viajes/actividades/crear.html.twig', [
            'title' => 'Nueva Actividad - ' . $viaje->getTitulo(),
            'viaje' => $viaje,
            'form' => $form->createView(),
        ]);
    }


    /**
     * Editar una actividad de un viaje
     */
    #[Route('/{actividadId}/editar', name: 'editar', methods: ['GET','POST'])]
    public function editar(string $id, string $actividadId, Request $request): Response {

        // Obtener el viaje y la actividad
        $viaje = $this->viajeRepository->find($id);
        $actividad = $this->actividadRepository->find($actividadId);
        
        // Validar existencia y pertenencia
        if (!$viaje || !$actividad || $actividad->getViaje()->getId() !== $viaje->getId()) {
            $this->logger->error('[ActividadesController->editar] La actividad solicitada no existe o no pertenece a este viaje.');
            $this->addFlash('error', 'La actividad solicitada no existe o no pertenece a este viaje.');

            $this->logger->info('[ActividadesController->editar] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }
        
        // Verificar permisos de administrador
        $permiso = $this->permisosViajeService->verificarPermisos($viaje, 'admin');
        if (!$permiso['success']) {
            $this->logger->error('[ActividadesController->editar] Solo los administradores pueden editar actividades.');
            $this->addFlash('error', $permiso['error'] ?? 'Solo los administradores pueden editar actividades.');

            $this->logger->info('[ActividadesController->editar] Redirigiendo a la lista de actividades.');
            return $this->redirectToRoute('viajes_actividades_listado', ['id' => $id]);
        }

        // Crear el formulario
        $form = $this->createForm(ActividadForm::class, $actividad, [
            'viaje' => $viaje
        ]);

        // Procesar el formulario
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->logger->info('[ActividadesController->editar] Actividad actualizada correctamente.');
            $this->addFlash('success', 'Actividad actualizada correctamente.');

            $this->logger->info('[ActividadesController->editar] Redirigiendo a la lista de actividades.');
            return $this->redirectToRoute('viajes_actividades_listado', ['id' => $id]);
        }
        
        // Renderizar la vista
        $this->logger->info('[ActividadesController->editar] Renderizando formulario de edición para la actividad ID: ' . $actividadId);
        return $this->render('viajes/actividades/editar.html.twig', [
            'title' => 'Editar Actividad - ' . $viaje->getTitulo(),
            'viaje' => $viaje,
            'actividad' => $actividad,
            'form' => $form->createView(),
        ]);
    }


    /**
     * Eliminar una actividad existente
     */
    #[Route('/{actividadId}/eliminar', name: 'eliminar', methods: ['POST'])]
    public function eliminar(string $id, string $actividadId, Request $request): Response {

        // Obtener el viaje y la actividad
        $viaje = $this->viajeRepository->find($id);
        $actividad = $this->actividadRepository->find($actividadId);

        // Validar existencia y pertenencia
        if (!$viaje || !$actividad || $actividad->getViaje()->getId() !== $viaje->getId()) {
            $this->logger->error('[ActividadesController->eliminar] La actividad solicitada no existe o no pertenece a este viaje.');
            $this->addFlash('error', 'La actividad solicitada no existe o no pertenece a este viaje.');

            $this->logger->info('[ActividadesController->eliminar] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }
        
        // Verificar permisos de administrador
        $permiso = $this->permisosViajeService->verificarPermisos($viaje, 'admin');
        if (!$permiso['success']) {
            $this->logger->error('[ActividadesController->eliminar] Solo los administradores pueden eliminar actividades.');
            $this->addFlash('error', $permiso['error'] ?? 'Solo los administradores pueden eliminar actividades.');

            $this->logger->info('[ActividadesController->eliminar] Redirigiendo a la lista de actividades.');
            return $this->redirectToRoute('viajes_actividades_listado', ['id' => $id]);
        }
        
        // Verificar token CSRF
        if (!$this->isCsrfTokenValid('eliminar_actividad_' . $actividadId, $request->request->get('_token'))) {
            $this->logger->error('[ActividadesController->eliminar] Token CSRF inválido.');
            $this->addFlash('error', 'Token CSRF inválido.');

            $this->logger->info('[ActividadesController->eliminar] Redirigiendo a la lista de actividades.');
            return $this->redirectToRoute('viajes_actividades_listado', ['id' => $id]);
        }
        
        // Eliminar la actividad
        $this->entityManager->remove($actividad);
        $this->entityManager->flush();
        $this->logger->info('[ActividadesController->eliminar] Actividad eliminada correctamente.');
        $this->addFlash('success', 'Actividad eliminada correctamente.');

        // Redirigir a la lista de actividades
        $this->logger->info('[ActividadesController->eliminar] Redirigiendo a la lista de actividades.');
        return $this->redirectToRoute('viajes_actividades_listado', ['id' => $id]);
    }


    /**
     * Detalle de una actividad
     */
    #[Route('/{actividadId}', name: 'detalle', methods: ['GET'])]
    public function detalle(string $id, string $actividadId): Response {

        // Obtener el viaje y la actividad
        $viaje = $this->viajeRepository->find($id);
        $actividad = $this->actividadRepository->find($actividadId);
        
        // Validar existencia y pertenencia
        if (!$viaje || !$actividad || $actividad->getViaje()->getId() !== $viaje->getId()) {
            $this->logger->error('[ActividadesController->detalle] La actividad solicitada no existe o no pertenece a este viaje.');
            $this->addFlash('error', 'La actividad solicitada no existe o no pertenece a este viaje.');

            $this->logger->info('[ActividadesController->detalle] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }
        
        // Verificar permisos de acceso
        $permiso = $this->permisosViajeService->verificarAcceso($viaje);
        if (!$permiso['success']) {
            $this->logger->error('[ActividadesController->detalle] No tienes acceso a este viaje.');
            $this->addFlash('error', $permiso['error'] ?? 'No tienes acceso a este viaje.');

            $this->logger->info('[ActividadesController->detalle] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }

        $esAdminResult = $this->permisosViajeService->esAdmin($viaje);

        // Renderizar la vista
        $this->logger->info('[ActividadesController->detalle] Renderizando detalle de la actividad ID: ' . $actividadId);
        return $this->render('viajes/actividades/detalle.html.twig', [
            'title' => $actividad->getTitulo() . ' - ' . $viaje->getTitulo(),
            'viaje' => $viaje,
            'actividad' => $actividad,
            'esAdmin' => $esAdminResult['isAdmin'] ?? false,
        ]);
    }    
}
