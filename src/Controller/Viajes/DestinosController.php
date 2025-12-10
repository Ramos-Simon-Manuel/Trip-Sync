<?php

namespace App\Controller\Viajes;

use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Destino;
use App\Entity\Viaje;

use App\Form\DestinoForm;

use App\Repository\ViajeRepository;
use App\Repository\ParticipanteRepository;
use App\Repository\DestinoRepository;
use App\Repository\AlojamientoRepository;
use App\Repository\ActividadRepository;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

use Psr\Log\LoggerInterface;

use App\Service\PermisosViajeService;


/**
 * Controlador para gestionar los destinos de un viaje.
 */
#[Route('/viajes/{id}/destinos', name: 'viajes_destinos_')]
#[IsGranted('ROLE_USER')]
class DestinosController extends AbstractController {
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ViajeRepository $viajeRepository,
        private ParticipanteRepository $participanteRepository,
        private DestinoRepository $destinoRepository,
        private AlojamientoRepository $alojamientoRepository,
        private ActividadRepository $actividadRepository,
        private LoggerInterface $logger,
        private PermisosViajeService $permisosViajeService
    ) {
    }


    /**
     * Listado de destinos de un viaje en concreto
     */
    #[Route('/listado', name: 'listado', methods: ['GET','POST'])]
    public function listado(string $id): Response {
        
        $viaje = $this->viajeRepository->find($id);
        if (!$viaje) {
            $this->logger->error('[DestinosController->listado] El viaje solicitado no existe.');
            $this->addFlash('error', 'El viaje solicitado no existe.');

            $this->logger->info('[DestinosController->listado] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }

        // Verificar permisos de acceso al viaje
        $permiso = $this->permisosViajeService->verificarAcceso($viaje);
        if (!$permiso['success']) {
            $this->logger->error('[DestinosController->listado] No tienes acceso a este viaje.');
            $this->addFlash('error', $permiso['error'] ?? 'No tienes acceso a este viaje.');

            $this->logger->info('[DestinosController->listado] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }

        // Obtener destinos ordenados por 'orden' y 'fecha_llegada'
        $destinos = $this->destinoRepository->findBy(
            ['viaje' => $viaje],
            ['orden' => 'ASC']
        );

        // Calcular alojamientos y actividades por destino
        $alojamientosPorDestino = [];
        $actividadesPorDestino = [];
        
        foreach ($destinos as $destino) {
            $alojamientosPorDestino[$destino->getId()] = $this->alojamientoRepository->count(['destino' => $destino]);
            $actividadesPorDestino[$destino->getId()] = $this->actividadRepository->count(['destino' => $destino]);
        }

        // Verificar si el usuario es administrador del viaje
        $esAdminResult = $this->permisosViajeService->esAdmin($viaje);

        // Registrar información sobre la lista de destinos
        $this->logger->info('[DestinosController->listado] Renderizando lista de destinos para el viaje ID: ' . $id);
        return $this->render('viajes/destinos/listado.html.twig', [
            'title' => 'Destinos - ' . $viaje->getTitulo(),
            'viaje' => $viaje,
            'destinos' => $destinos,
            'alojamientosPorDestino' => $alojamientosPorDestino,
            'actividadesPorDestino' => $actividadesPorDestino,
            'esAdmin' => $esAdminResult['isAdmin'] ?? false,
        ]);
    }


    /**
     * Añadir un nuevo destino a un viaje
     */
    #[Route('/nuevo', name: 'nuevo', methods: ['GET','POST'])]
    public function nuevo(string $id, Request $request): Response {

        // Verificar si el viaje existe
        $viaje = $this->viajeRepository->find($id);
        if (!$viaje) {
            $this->logger->error('[DestinosController->nuevo] El viaje solicitado no existe.');
            $this->addFlash('error', 'El viaje solicitado no existe.');

            $this->logger->info('[DestinosController->nuevo] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }

        // Verificar permisos de acceso al viaje
        $permiso = $this->permisosViajeService->verificarPermisos($viaje, 'admin');
        if (!$permiso['success']) {
            $this->logger->error('[DestinosController->nuevo] Solo los administradores pueden añadir destinos.');
            $this->addFlash('error', $permiso['error'] ?? 'Solo los administradores pueden añadir destinos.');

            $this->logger->info('[DestinosController->nuevo] Redirigiendo a la lista de destinos.');
            return $this->redirectToRoute('viajes_destinos_listado', ['id' => $id]);
        }

        // Crear el formulario y manejar la solicitud
        $destino = new Destino();
        $destino->setViaje($viaje);
        $destino->setCreadoPor($this->getUser());
        $form = $this->createForm(DestinoForm::class, $destino);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            // Establecer orden si no se especificó
            if (!$destino->getOrden()) {
                $ultimoOrden = $this->destinoRepository->getUltimoOrden($viaje);
                $destino->setOrden($ultimoOrden + 1);
            }
            $this->entityManager->persist($destino);
            $this->entityManager->flush();
            $this->logger->info('[DestinosController->nuevo] Destino añadido correctamente.');
            $this->addFlash('success', 'Destino añadido correctamente.');

            $this->logger->info('[DestinosController->nuevo] Redirigiendo a la lista de destinos.');
            return $this->redirectToRoute('viajes_destinos_listado', ['id' => $id]);
        }
        
        // Renderizar el formulario
        $this->logger->info('[DestinosController->nuevo] Renderizando formulario de nuevo destino.');
        return $this->render('viajes/destinos/crear.html.twig', [
            'title' => 'Nuevo Destino - ' . $viaje->getTitulo(),
            'viaje' => $viaje,
            'form' => $form->createView(),
        ]);
    }

    
    /**
     * Editar un destino existente
     */
    #[Route('/{destinoId}/editar', name: 'editar', methods: ['GET','POST'])]
    public function editar(string $id, string $destinoId, Request $request): Response {

        $viaje = $this->viajeRepository->find($id);
        $destino = $this->destinoRepository->find($destinoId);
        
        // Verificar si el destino existe y pertenece al viaje
        if (!$viaje || !$destino || $destino->getViaje()->getId() !== $viaje->getId()) {
            $this->logger->error('[DestinosController->editar] El destino solicitado no existe o no pertenece a este viaje.');
            $this->addFlash('error', 'El destino solicitado no existe o no pertenece a este viaje.');

            $this->logger->info('[DestinosController->editar] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }
        
        // Verificar permisos de acceso al viaje
        $permiso = $this->permisosViajeService->verificarPermisos($viaje, 'admin');
        if (!$permiso['success']) {
            $this->logger->error('[DestinosController->editar] Solo los administradores pueden editar destinos.');
            $this->addFlash('error', $permiso['error'] ?? 'Solo los administradores pueden editar destinos.');

            $this->logger->info('[DestinosController->editar] Redirigiendo a la lista de destinos.');
            return $this->redirectToRoute('viajes_destinos_listado', ['id' => $id]);
        }

        // Crear el formulario y manejar la solicitud
        $form = $this->createForm(DestinoForm::class, $destino);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->logger->info('[DestinosController->editar] Destino actualizado correctamente.');
            $this->addFlash('success', 'Destino actualizado correctamente.');

            $this->logger->info('[DestinosController->editar] Redirigiendo a la lista de destinos.');
            return $this->redirectToRoute('viajes_destinos_listado', ['id' => $id]);
        }

        // Renderizar el formulario
        $this->logger->info('[DestinosController->editar] Renderizando formulario de edición de destino.');
        return $this->render('viajes/destinos/editar.html.twig', [
            'title' => 'Editar Destino - ' . $viaje->getTitulo(),
            'viaje' => $viaje,
            'destino' => $destino,
            'form' => $form->createView(),
        ]);
    }

    /**
     * Eliminar un destino existente
     */
    #[Route('/{destinoId}/eliminar', name: 'eliminar', methods: ['POST'])]
    public function eliminar(string $id, string $destinoId, Request $request): Response {

        $viaje = $this->viajeRepository->find($id);
        $destino = $this->destinoRepository->find($destinoId);

        // Verificar si el destino existe y pertenece al viaje
        if (!$viaje || !$destino || $destino->getViaje()->getId() !== $viaje->getId()) {
            $this->logger->error('[DestinosController->eliminar] El destino solicitado no existe o no pertenece a este viaje.');
            $this->addFlash('error', 'El destino solicitado no existe o no pertenece a este viaje.');

            $this->logger->info('[DestinosController->eliminar] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }
        
        // Verificar permisos de acceso al viaje
        $permiso = $this->permisosViajeService->verificarPermisos($viaje, 'admin');
        if (!$permiso['success']) {
            $this->logger->error('[DestinosController->eliminar] Solo los administradores pueden eliminar destinos.');
            $this->addFlash('error', $permiso['error'] ?? 'Solo los administradores pueden eliminar destinos.');

            $this->logger->info('[DestinosController->eliminar] Redirigiendo a la lista de destinos.');
            return $this->redirectToRoute('viajes_destinos_listado', ['id' => $id]);
        }
        
        // Verificar token CSRF
        if (!$this->isCsrfTokenValid('eliminar_destino_' . $destinoId, $request->request->get('_token'))) {
            $this->logger->error('[DestinosController->eliminar] Token CSRF inválido.');
            $this->addFlash('error', 'Token CSRF inválido.');
            
            $this->logger->info('[DestinosController->eliminar] Redirigiendo a la lista de destinos.');
            return $this->redirectToRoute('viajes_destinos_listado', ['id' => $id]);
        }

        // Eliminar el destino
        $this->entityManager->remove($destino);
        $this->entityManager->flush();
        $this->logger->info('[DestinosController->eliminar] Destino eliminado correctamente.');
        $this->addFlash('success', 'Destino eliminado correctamente.');

        $this->logger->info('[DestinosController->eliminar] Redirigiendo a la lista de destinos.');
        return $this->redirectToRoute('viajes_destinos_listado', ['id' => $id]);
    }


    /**
     * Detalle de un destino específico
     */
    #[Route('/{destinoId}', name: 'detalle', methods: ['GET'])]
    public function detalle(string $id, string $destinoId): Response {

        $viaje = $this->viajeRepository->find($id);
        $destino = $this->destinoRepository->find($destinoId);
        
        if (!$viaje || !$destino || $destino->getViaje()->getId() !== $viaje->getId()) {
            $this->logger->error('[DestinosController->detalle] El destino solicitado no existe o no pertenece a este viaje.');
            $this->addFlash('error', 'El destino solicitado no existe o no pertenece a este viaje.');

            $this->logger->info('[DestinosController->detalle] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }
        
        // Verificar permisos de acceso al viaje
        $permiso = $this->permisosViajeService->verificarAcceso($viaje);
        if (!$permiso['success']) {
            $this->logger->error('[DestinosController->detalle] No tienes acceso a este viaje.');
            $this->addFlash('error', $permiso['error'] ?? 'No tienes acceso a este viaje.');

            $this->logger->info('[DestinosController->detalle] Redirigiendo a la página de inicio.');
            return $this->redirectToRoute('home');
        }

        $esAdminResult = $this->permisosViajeService->esAdmin($viaje);

        // Registrar información sobre el detalle del destino
        $this->logger->info('[DestinosController->detalle] Renderizando detalle del destino ID: ' . $destinoId);
        return $this->render('viajes/destinos/detalle.html.twig', [
            'title' => $destino->getNombre() . ' - ' . $viaje->getTitulo(),
            'viaje' => $viaje,
            'destino' => $destino,
            'esAdmin' => $esAdminResult['isAdmin'] ?? false,
        ]);
    }
}
