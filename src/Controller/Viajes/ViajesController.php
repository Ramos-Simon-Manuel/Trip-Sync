<?php

// declare(strict_types=1);

namespace App\Controller\Viajes;

use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Usuario;
use App\Entity\Viaje;
use App\Entity\Participante;
use App\Entity\Destino;
use App\Entity\Actividad;

use App\Form\ViajeForm;
use App\Form\EditarViajeForm;
use App\Form\DestinoForm;
use App\Form\ActividadForm;

use App\Repository\UsuarioRepository;
use App\Repository\ViajeRepository;
use App\Repository\DestinoRepository;
use App\Repository\AlojamientoRepository;
use App\Repository\ActividadRepository;
use App\Repository\ParticipanteRepository;
use App\Repository\GastoRepository;
use App\Repository\ImagenRepository;
use App\Repository\PropuestaRepository;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Core\Security;

use Ramsey\Uuid\Uuid;

use Psr\Log\LoggerInterface;

use App\Service\PermisosViajeService;


/**
 * Controlador para gestionar los viajes.
 */
#[Route('/viajes', name: 'viajes_')]
#[IsGranted('ROLE_USER')]
class ViajesController extends AbstractController {

    public function __construct(
        private EntityManagerInterface $entityManager,
        private UsuarioRepository $usuarioRepository,
        private ViajeRepository $viajeRepository,
        private DestinoRepository $destinoRepository,
        private AlojamientoRepository $alojamientoRepository,
        private ActividadRepository $actividadRepository,
        private ParticipanteRepository $participanteRepository,
        private PropuestaRepository $propuestaRepository,
        private LoggerInterface $logger,
        private PermisosViajeService $permisosViajeService,
        private GastoRepository $gastoRepository,
        private ImagenRepository $imagenRepository
    ) {
    }


    /**
     * Listar los viajes del usuario
     */
    #[Route('/listado', name: 'listado')]
    public function listado(): Response {

        $userIdentifier = $this->getUser()->getUserIdentifier();
        $usuario = $this->usuarioRepository->findOneBy(['username' => $userIdentifier]);
        // Verificar si el usuario fue encontrado
        if (!$usuario) {
            $this->logger->warning('[ViajesController->listado] Usuario no autenticado, redirigiendo al home.');
            return $this->redirectToRoute('home');
        }

        $viajes = $this->viajeRepository->findViajesPorUsuario($usuario->getId());

        $this->logger->info('[ViajesController->listado] Listando viajes para el usuario', ['usuario' => $usuario->getId()]);
        return $this->render('viajes/listado.html.twig', [
            'title' => 'Mis viajes',
            'viajes' => $viajes,
        ]);
    }


    /**
     * Resumen de un viaje existente
     */
    #[Route('/{id}/resumen', name: 'resumen')]
    public function resumen(string $id): Response {

        $this->logger->info('[ViajesController->resumen] Solicitud de resumen recibida', ['id' => $id]);
        $viaje = $this->viajeRepository->find($id);

        if (!$viaje) {
            $this->logger->error('[ViajesController->resumen] El viaje solicitado no existe.');
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        // Verificar permisos
        $permiso = $this->permisosViajeService->verificarPermisos($viaje, 'participante');
        if (!$permiso['success']) {
            $this->logger->error('[ViajesController->resumen] No tienes acceso a este viaje.');
            $this->addFlash('error', $permiso['error'] ?? 'No tienes acceso a este viaje.');
            return $this->redirectToRoute('home');
        }

        $participantes = $this->participanteRepository->findParticipantesAceptados($id);
        $destinos = $this->destinoRepository->findBy(['viaje' => $viaje]);

        // Obtener actividades de todos los destinos del viaje
        $actividades = [];
        foreach ($destinos as $destino) {
            $actividadesDestino = $this->actividadRepository->findBy(['destino' => $destino]);
            $actividades = array_merge($actividades, $actividadesDestino);
        }

        // Obtener alojamientos del viaje
        $alojamientos = $this->alojamientoRepository->findBy(['viaje' => $viaje]);

        // Próximas actividades (ordenadas por fecha, futuras)
        $proximasActividades = $this->actividadRepository->findProximasActividadesPorViaje($viaje, 5);

        $esAdminResult = $this->permisosViajeService->esAdmin($viaje);

        // Obtener propuestas e imágenes para mostrar contadores en la vista resumen
        $propuestas = $this->propuestaRepository->findBy(['viaje' => $viaje]);
        $imagenes = $this->imagenRepository->findBy(['viaje' => $viaje]);

        $this->logger->info('[ViajesController->resumen] Se ha accedido al resumen del viaje.', ['viaje' => $viaje]);
        return $this->render('viajes/resumen.html.twig', [
            'title' => 'Resumen del viaje',
            'viaje' => $viaje,
            'participantes' => $participantes,
            'destinos' => $destinos,
            'actividades' => $actividades,
            'alojamientos' => $alojamientos,
            'proximasActividades' => $proximasActividades,
            'propuestas' => $propuestas,
            'album' => $imagenes,
            'esAdmin' => $esAdminResult['isAdmin'] ?? false,
        ]);
    }


    /**
     * Crear un nuevo viaje 
     */
    #[Route('/crear', name: 'crear')]
    public function crear(Request $request): Response {

        $viaje = new Viaje();

        $form = $this->createForm(ViajeForm::class, $viaje);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $this->logger->info('[ViajesController->crear] Formulario de creación recibido válido, procesando datos.');
            $userIdentifier = $this->getUser()->getUserIdentifier();
            $usuario = $this->usuarioRepository->findOneBy(['username' => $userIdentifier]);

            // Verificar si el usuario fue encontrado
            if (!$usuario) {
                $this->logger->warning('[ViajesController->crear] Usuario no autenticado, redirigiendo al home.');
                return $this->redirectToRoute('home');
            }

            // Configurar el viaje
            $viaje->setId(Uuid::uuid4()->toString());
            $viaje->setCreadoPor($usuario);
            $viaje->setAdminActual($usuario);
            $viaje->setEstado('planificando');
            $viaje->setVisibilidad('privado'); // Siempre privado al crear

            // Crear participante admin
            $participante = new Participante();
            $participante->setId(Uuid::uuid4()->toString());
            $participante->setViaje($viaje);
            $participante->setUsuario($usuario);
            $participante->setEsAdmin(true);
            $participante->setEstadoParticipacion('aceptado');

            $this->entityManager->persist($viaje);
            $this->entityManager->persist($participante);
            $this->entityManager->flush();

            $this->logger->info('[ViajesController->crear] Viaje creado correctamente', ['viaje_id' => $viaje->getId()]);
            $this->addFlash('success', 'Viaje creado correctamente como privado');
            return $this->redirectToRoute('viajes_resumen', ['id' => $viaje->getId()]);
        }

        $this->logger->info('[ViajesController->crear] Renderizando formulario de creación de viaje');
        return $this->render('viajes/crear.html.twig', [
            'title' => 'Crear viaje',
            'form' => $form->createView(),
        ]);
    }


    /**
     *  Editar un viaje existente
     */
    #[Route('/{id}/editar', name: 'editar')]
    public function editar(string $id, Request $request): Response {

        // Obtener el viaje del usuario desde el repositorio de viajes
        $viaje = $this->viajeRepository->find($id);

        if (!$viaje) {
            $this->logger->error('[ViajesController->editar] Viaje no encontrado', ['id' => $id]);
            $this->logger->error('[ViajesController->editar] El viaje solicitado no existe.');
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        // Verificar permisos si el usuario tiene acceso al viaje como admin
        $permiso = $this->permisosViajeService->verificarPermisos($viaje, 'admin');
        if (!$permiso['success']) {
            $this->logger->error('[ViajesController->editar] Solo los administradores pueden editar este viaje.');
            $this->addFlash('error', $permiso['error'] ?? 'Solo los administradores pueden editar este viaje.');
            return $this->redirectToRoute('viajes_resumen', ['id' => $id]);
        }

        // Verificar si el viaje puede ser publicado:
        // 1. El viaje debe estar en estado 'finalizado'
        // 2. Y la fecha de fin debe haber pasado (verificación adicional)
        $ahora = new \DateTimeImmutable();
        $estadoFinalizado = $viaje->getEstado() === 'finalizado';
        $fechaFinPasada = $viaje->getFechaFin() && $viaje->getFechaFin() < $ahora;
        $puedePublicar = $estadoFinalizado && $fechaFinPasada;

        $form = $this->createForm(EditarViajeForm::class, $viaje, [
            'viaje' => $viaje,
            'puede_publicar' => $puedePublicar
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->logger->info('[ViajesController->editar] Formulario del viaje recibido', ['id' => $id]);

            // Si el campo de visibilidad está presente en el formulario, actualizarlo
            if ($puedePublicar && $form->has('visibilidad')) {
                $nuevaVisibilidad = $form->get('visibilidad')->getData();

                // Validación adicional de seguridad
                if ($nuevaVisibilidad === 'publico' && !$estadoFinalizado) {
                    $this->logger->error('[ViajesController->editar] Solo se pueden publicar viajes en estado finalizado');
                    $this->addFlash('error', 'Solo se pueden publicar viajes en estado finalizado');
                    return $this->redirectToRoute('viajes_editar', ['id' => $id]);
                }

                $viaje->setVisibilidad($nuevaVisibilidad);

                $mensajeFlash = $nuevaVisibilidad === 'publico'
                    ? 'Viaje actualizado y publicado correctamente. Los participantes pueden configurar su privacidad individual.'
                    : 'Viaje actualizado correctamente';
                $this->logger->info('[ViajesController->editar] ' . $mensajeFlash);
                $this->addFlash('success', $mensajeFlash);
            } else {
                $this->logger->info('[ViajesController->editar] Viaje actualizado correctamente');
                $this->addFlash('success', 'Viaje actualizado correctamente');
            }

            $this->entityManager->flush();

            $this->logger->info('[ViajesController->editar] Viaje actualizado', ['id' => $id]);
            return $this->redirectToRoute('viajes_resumen', ['id' => $id]);
        }

        $this->logger->info('[ViajesController->editar] Renderizando formulario de edición', ['id' => $id]);
        return $this->render('viajes/editar.html.twig', [
            'title' => 'Editar viaje',
            'viaje' => $viaje,
            'form' => $form->createView(),
            'puede_publicar' => $puedePublicar,
            'estado_finalizado' => $estadoFinalizado,
            'fecha_fin_pasada' => $fechaFinPasada,
        ]);
    }


    /**
     * Borrar un viaje existente - Requiere consenso mediante propuesta
     */
    #[Route('/{id}/borrar', name: 'borrar', methods: ['POST'])]
    public function borrar(string $id, Request $request): Response {
        $this->logger->info('[ViajesController->borrar] Solicitud de borrado recibida', ['id' => $id]);

        $userIdentifier = $this->getUser()->getUserIdentifier();
        $usuario = $this->usuarioRepository->findOneBy(['username' => $userIdentifier]);
        if (!$usuario) {
            $this->logger->warning('[ViajesController->borrar] Usuario no autenticado, redirigiendo al home.');
            return $this->redirectToRoute('home');
        }

        // Obtener el viaje
        $viaje = $this->viajeRepository->find($id);
        if (!$viaje) {
            $this->logger->error('[ViajesController->borrar] Viaje no encontrado', ['id' => $id]);
            $this->logger->error('[ViajesController->borrar] El viaje solicitado no existe.');
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        // Solo el creador o admin puede iniciar eliminación
        $permiso = $this->permisosViajeService->verificarPermisos($viaje, 'admin');
        if (!$permiso['success']) {
            $this->logger->error('[ViajesController->borrar] Solo los administradores pueden eliminar este viaje.');
            $this->addFlash('error', $permiso['error'] ?? 'Solo los administradores pueden eliminar este viaje.');
            return $this->redirectToRoute('viajes_resumen', ['id' => $id]);
        }

        // Confirmación CSRF
        if (!$this->isCsrfTokenValid('borrar_viaje_' . $id, $request->request->get('_token'))) {
            $this->logger->error('[ViajesController->borrar] Token CSRF inválido.');
            $this->addFlash('error', 'Token CSRF inválido.');
            return $this->redirectToRoute('viajes_listado');
        }

        // Verificar cuántos participantes activos hay
        $participantesActivos = $this->participanteRepository->findParticipantesAceptados($id);
        $numParticipantes = count($participantesActivos);

        // Si solo hay un participante (el creador), eliminar directamente
        if ($numParticipantes <= 1) {
            try {
                // Eliminar todas las entidades relacionadas manualmente para evitar problemas de integridad

                // 1. Eliminar notificaciones relacionadas
                $notificaciones = $this->entityManager->getRepository(\App\Entity\Notificacion::class)
                    ->findBy(['viaje' => $viaje]);
                foreach ($notificaciones as $notif) {
                    $this->entityManager->remove($notif);
                }

                // 2. Eliminar votos de propuestas
                $propuestas = $this->entityManager->getRepository(\App\Entity\Propuesta::class)
                    ->findBy(['viaje' => $viaje]);
                foreach ($propuestas as $propuesta) {
                    $votos = $this->entityManager->getRepository(\App\Entity\Voto::class)
                        ->findBy(['propuesta' => $propuesta]);
                    foreach ($votos as $voto) {
                        $this->entityManager->remove($voto);
                    }
                    $this->entityManager->remove($propuesta);
                }

                // 3. Eliminar invitaciones
                $invitaciones = $this->entityManager->getRepository(\App\Entity\Invitacion::class)
                    ->findBy(['viaje' => $viaje]);
                foreach ($invitaciones as $invitacion) {
                    $this->entityManager->remove($invitacion);
                }

                // 4. Eliminar participantes
                $participantes = $this->entityManager->getRepository(\App\Entity\Participante::class)
                    ->findBy(['viaje' => $viaje]);
                foreach ($participantes as $participante) {
                    $this->entityManager->remove($participante);
                }

                // TODO: Revisar on delete cascade para entidades relacionadas
                // 5. Las demás entidades deberían tener CASCADE configurado
                // (Destinos, Actividades, Alojamientos, Gastos, Imágenes, etc.)

                // Finalmente eliminar el viaje
                $this->entityManager->remove($viaje);
                $this->entityManager->flush();

                $this->logger->info('[ViajesController->borrar] Viaje eliminado directamente', [
                    'viaje_id' => $id,
                    'usuario' => $usuario->getUsername()
                ]);

                $this->logger->info('[ViajesController->borrar] Viaje eliminado correctamente.');
                $this->addFlash('success', 'Viaje eliminado correctamente.');
                return $this->redirectToRoute('viajes_listado');
            } catch (\Exception $e) {
                $this->logger->error('[ViajesController->borrar] Error al eliminar viaje', [
                    'viaje_id' => $id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                $this->logger->error('[ViajesController->borrar] Error al eliminar el viaje: ' . $e->getMessage());
                $this->addFlash('error', 'Error al eliminar el viaje: ' . $e->getMessage());
                return $this->redirectToRoute('viajes_resumen', ['id' => $id]);
            }
        }

        // Si hay más de un participante, requiere propuesta de consenso
        $this->logger->info('[ViajesController->borrar] Para eliminar el viaje con múltiples participantes se debe crear una propuesta de consenso.');
        $this->addFlash('info', 'Para eliminar el viaje con múltiples participantes se debe crear una propuesta de consenso.');

        // Guardar datos en sesión para prellenar formulario
        $session = $request->getSession();
        $session->set('propuesta_prellenada', [
            'tipo' => 'eliminar_viaje',
            'titulo' => 'Propuesta para eliminar el viaje: ' . $viaje->getTitulo(),
            'descripcion' => 'Se solicita eliminar definitivamente este viaje. Esta acción es irreversible y eliminará todos los datos asociados (destinos, actividades, alojamientos, gastos, imágenes, etc.).',
            'viaje_id' => $viaje->getId()
        ]);

        $this->logger->info('[ViajesController->borrar] Datos de propuesta prellenados en sesión');
        return $this->redirectToRoute('viaje_propuesta_nueva', ['id' => $id]);
    }
}
