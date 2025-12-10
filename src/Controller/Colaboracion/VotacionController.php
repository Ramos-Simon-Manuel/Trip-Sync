<?php

namespace App\Controller\Colaboracion;

use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Votacion;
use App\Entity\Voto;
use App\Entity\Viaje;
use App\Entity\Destino;
use App\Entity\Actividad;
use App\Entity\Alojamiento;
use App\Entity\Notificacion;
use App\Entity\Usuario;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

use Psr\Log\LoggerInterface;

/**
 * Controller para gestionar votaciones en propuestas de viaje.
 */
class VotacionController extends AbstractController {
    public function __construct(
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger
    ) {
    }


    /**
     * Ver y votar en una votación
     */
    #[Route('/viajes/{id}/votacion/{votacionId}', name: 'viajes_votacion_ver', methods: ['GET', 'POST'])]
    public function ver(string $id, string $votacionId, Request $request): Response {

        $votacion = $this->entityManager->getRepository(Votacion::class)->find($votacionId);
        if (!$votacion || $votacion->getViaje()->getId() !== $id) {
            $this->logger->error('[VotacionController->ver] La votación solicitada no existe o no pertenece a este viaje.');
            $this->addFlash('error', 'La votación solicitada no existe o no pertenece a este viaje.');
            return $this->redirectToRoute('home');
        }

        /** @var Usuario $usuario */
        $usuario = $this->getUser();
        if (!$usuario instanceof Usuario) {
            $this->logger->warning('[VotacionController->ver] Usuario no autenticado');
            $this->addFlash('error', 'Debes iniciar sesión para votar.');
            return $this->redirectToRoute('home');
        }

        // Verificar participante activo
        $esParticipante = false;
        foreach ($votacion->getViaje()->getParticipantes() as $p) {
            if ($p->getUsuario()->getId() === $usuario->getId() && $p->getEstadoParticipacion() === 'aceptado') {
                $esParticipante = true;
                break;
            }
        }

        if (!$esParticipante) {
            $this->logger->warning('[VotacionController->ver] Usuario no es participante del viaje');
            $this->addFlash('error', 'Solo los participantes pueden votar.');
            return $this->redirectToRoute('home');
        }

        // Procesar voto
        if ($request->isMethod('POST')) {

            $opcion = $request->request->get('opcion'); // 'si'|'no'

            if (!in_array($opcion, ['si', 'no'])) {
                $this->logger->error('[VotacionController->ver] Opción inválida.');
                $this->addFlash('error', 'Opción inválida.');
                return $this->redirectToRoute('viajes_votacion_ver', ['id' => $id, 'votacionId' => $votacionId]);
            }

            $existing = $this->entityManager->getRepository(Voto::class)->findOneBy(['votacion' => $votacion, 'usuario' => $usuario]);
            if ($existing) {
                $this->logger->warning('[VotacionController->ver] Ya has votado en esta votación.');
                $this->addFlash('warning', 'Ya has votado en esta votación.');
                return $this->redirectToRoute('viajes_votacion_ver', ['id' => $id, 'votacionId' => $votacionId]);
            }

            $voto = new Voto();
            $voto->setVotacion($votacion);
            $voto->setUsuario($usuario);
            $voto->setOpcion($opcion);
            $this->entityManager->persist($voto);
            $this->entityManager->flush();
            $this->logger->info('[VotacionController->ver] Tu voto ha sido registrado.');
            $this->addFlash('success', 'Tu voto ha sido registrado.');

            $this->logger->info('[VotacionController->ver] redireccionando después de votar.');
            return $this->redirectToRoute('viajes_votacion_ver', ['id' => $id, 'votacionId' => $votacionId]);
        }

        // Obtener conteo de votos
        $repo = $this->entityManager->getRepository(Voto::class);
        $si = $repo->count(['votacion' => $votacion, 'opcion' => 'si']);
        $no = $repo->count(['votacion' => $votacion, 'opcion' => 'no']);

        $this->logger->info('[VotacionController->ver] Mostrando votación con resultados actuales.');
        return $this->render('viajes/propuestas/votar.html.twig', [
            'votacion' => $votacion,
            'si' => $si,
            'no' => $no
        ]);
    }


    /**
     * Cerrar una votación (solo admin)
     */
    #[Route('/viajes/{id}/votacion/{votacionId}/cerrar', name: 'viajes_votacion_cerrar', methods: ['POST'])]
    public function cerrar(string $id, string $votacionId, Request $request): Response {

        // Buscar votación
        $votacion = $this->entityManager->getRepository(Votacion::class)->find($votacionId);
        if (!$votacion || $votacion->getViaje()->getId() !== $id) {
            $this->logger->error('[VotacionController->cerrar] La votación solicitada no existe o no pertenece a este viaje.');
            $this->addFlash('error', 'La votación solicitada no existe o no pertenece a este viaje.');
            return $this->redirectToRoute('home');
        }

        /** @var Usuario $usuario */
        $usuario = $this->getUser();
        if (!$usuario instanceof Usuario) {
            $this->logger->warning('[VotacionController->cerrar] Usuario no autenticado');
            $this->addFlash('error', 'Debes iniciar sesión.');
            return $this->redirectToRoute('home');
        }

        // Verificar que el usuario es admin del viaje
        $admin = $votacion->getViaje()->getAdminActual();
        if (!$admin || $admin->getId() !== $usuario->getId()) {
            $this->logger->warning('[VotacionController->cerrar] Usuario no es admin del viaje');
            $this->addFlash('error', 'Solo el admin puede cerrar la votación.');
            return $this->redirectToRoute('home');
        }

        // Obtener decisión del admin
        $decision = $request->request->get('decision');
        if (!in_array($decision, ['aprobar', 'rechazar'])) {
            $this->logger->error('[VotacionController->cerrar] Decisión inválida.');
            $this->addFlash('error', 'Decisión inválida.');
            return $this->redirectToRoute('viajes_votacion_cerrar_form', ['id' => $id, 'votacionId' => $votacionId]);
        }

        // Procesar resultado
        $propuesta = $votacion->getPropuesta();
        if ($decision === 'aprobar') {

            $propuesta->setEstado('aprobada');
            $propuesta->setDecisionAdmin('votacion_admin');
            // Aplicar cambios según tipo (misma lógica que aprobacion)
            $tipo = $propuesta->getTipo();
            $datos = $propuesta->getDatos() ?? [];

            // Crear entidad según tipo
            if ($tipo === 'anadir_destino') {
                $destino = new Destino();
                $destino->setViaje($votacion->getViaje());
                $destino->setNombre($datos['nombre'] ?? '');
                if (isset($datos['descripcion'])) $destino->setDescripcion($datos['descripcion']);
                if (isset($datos['fecha_llegada'])) $destino->setFechaLlegada(new \DateTimeImmutable($datos['fecha_llegada']));
                if (isset($datos['fecha_salida'])) $destino->setFechaSalida(new \DateTimeImmutable($datos['fecha_salida']));
                if (isset($datos['ubicacion'])) $destino->setUbicacion($datos['ubicacion']);
                $destino->setCreadoPor($propuesta->getCreadoPor());
                $this->entityManager->persist($destino);
                $this->logger->info('Destino creado', ['destino' => $destino]);

            // Crear entidad según tipo
            } elseif ($tipo === 'anadir_actividad') {
                $actividad = new Actividad();
                $actividad->setViaje($votacion->getViaje());
                $actividad->setTitulo($datos['actividad_titulo'] ?? '');

                // Setear otros campos si existen
                if (isset($datos['descripcion'])) $actividad->setDescripcion($datos['descripcion']);
                if (isset($datos['tipo'])) $actividad->setTipo($datos['tipo']);
                if (isset($datos['inicio_en'])) $actividad->setInicioEn(new \DateTimeImmutable($datos['inicio_en']));
                if (isset($datos['fin_en'])) $actividad->setFinEn(new \DateTimeImmutable($datos['fin_en']));
                if (isset($datos['precio_estimado'])) $actividad->setPrecioEstimado($datos['precio_estimado']);
                if (isset($datos['ubicacion'])) $actividad->setUbicacion($datos['ubicacion']);
                if (isset($datos['destino_id']) && $datos['destino_id']) {
                    $dest = $this->entityManager->getRepository(Destino::class)->find($datos['destino_id']);
                    if ($dest) $actividad->setDestino($dest);
                }
                $actividad->setCreadoPor($propuesta->getCreadoPor());
                $this->entityManager->persist($actividad);
                $this->logger->info('Actividad creada', ['actividad' => $actividad]);

            // Crear entidad según tipo 
            } elseif ($tipo === 'anadir_alojamiento') {
                $alojamiento = new Alojamiento();
                $alojamiento->setViaje($votacion->getViaje());
                $alojamiento->setNombre($datos['nombre'] ?? '');

                // Setear otros campos si existen
                if (isset($datos['tipo'])) $alojamiento->setTipo($datos['tipo']);
                if (isset($datos['fecha_checkin'])) $alojamiento->setFechaCheckin(new \DateTimeImmutable($datos['fecha_checkin']));
                if (isset($datos['fecha_checkout'])) $alojamiento->setFechaCheckout(new \DateTimeImmutable($datos['fecha_checkout']));
                if (isset($datos['precio_estimado'])) $alojamiento->setPrecioEstimado($datos['precio_estimado']);
                if (isset($datos['direccion'])) $alojamiento->setDireccion($datos['direccion']);
                if (isset($datos['destino_id']) && $datos['destino_id']) {
                    $dest = $this->entityManager->getRepository(Destino::class)->find($datos['destino_id']);
                    if ($dest) $alojamiento->setDestino($dest);
                }

                // Asignar creador
                $alojamiento->setCreadoPor($propuesta->getCreadoPor());
                $this->entityManager->persist($alojamiento);
                $this->logger->info('Alojamiento creado', ['alojamiento' => $alojamiento]);
            }

            // Cerrar votación
            $votacion->setEstado('cerrada');
            $this->entityManager->flush();
            // Notificar creador y participantes
            $not = new Notificacion();
            $not->setUsuario($propuesta->getCreadoPor());
            $not->setViaje($votacion->getViaje());
            $not->setTipo('votacion_cerrada');
            $not->setPayload(['resultado' => 'aprobada', 'votacion_id' => $votacion->getId()]);
            $this->entityManager->persist($not);
            $this->entityManager->flush();
            $this->logger->info('[VotacionController->cerrar] Votación cerrada, propuesta aprobada por admin.');

        } else {
            $propuesta->setEstado('rechazada');
            $votacion->setEstado('cerrada');
            $this->entityManager->flush();
            $not = new Notificacion();
            $not->setUsuario($propuesta->getCreadoPor());
            $not->setViaje($votacion->getViaje());
            $not->setTipo('votacion_cerrada');
            $not->setPayload(['resultado' => 'rechazada', 'votacion_id' => $votacion->getId()]);
            $this->entityManager->persist($not);
            $this->entityManager->flush();
            $this->logger->info('[VotacionController->cerrar] Votación cerrada, propuesta rechazada por admin.');
        }

        // Registrar en el log
        $this->logger->info('[VotacionController->cerrar] Votación cerrada por admin.');
        $this->addFlash('success', 'Votación cerrada, decisión aplicada.');
        return $this->redirectToRoute('viaje_propuestas_listado', ['id' => $id]);
    }


    /**
     * Mostrar formulario para cerrar votación (solo admin)
     */
    #[Route('/viajes/{id}/votacion/{votacionId}/cerrar-form', name: 'viajes_votacion_cerrar_form', methods: ['GET'])]
    public function cerrarForm(string $id, string $votacionId): Response {

        $votacion = $this->entityManager->getRepository(Votacion::class)->find($votacionId);
        if (!$votacion || $votacion->getViaje()->getId() !== $id) {
            $this->logger->error('[VotacionController->cerrarForm] La votación solicitada no existe o no pertenece a este viaje.');
            $this->addFlash('error', 'La votación solicitada no existe o no pertenece a este viaje.');
            return $this->redirectToRoute('home');
        }

        /** @var Usuario $usuario */
        $usuario = $this->getUser();
        if (!$usuario instanceof Usuario) {
            $this->logger->warning('[VotacionController->cerrarForm] Usuario no autenticado');
            $this->addFlash('error', 'Debes iniciar sesión.');
            return $this->redirectToRoute('home');
        }

        // Verificar que el usuario es admin del viaje
        $admin = $votacion->getViaje()->getAdminActual();
        if (!$admin || $admin->getId() !== $usuario->getId()) {
            $this->logger->warning('[VotacionController->cerrarForm] Usuario no es admin del viaje');
            $this->addFlash('error', 'Solo el admin puede cerrar la votación.');
            return $this->redirectToRoute('home');
        }

        // Obtener conteo de votos
        $repo = $this->entityManager->getRepository(Voto::class);
        $si = $repo->count(['votacion' => $votacion, 'opcion' => 'si']);
        $no = $repo->count(['votacion' => $votacion, 'opcion' => 'no']);

        $this->logger->info('[VotacionController->cerrarForm] Mostrando formulario para cerrar votación.');
        return $this->render('viajes/propuestas/cerrar_votacion.html.twig', [
            'votacion' => $votacion,
            'si' => $si,
            'no' => $no
        ]);
    }
}
