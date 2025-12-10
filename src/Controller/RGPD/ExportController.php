<?php

namespace App\Controller\RGPD;

use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Usuario;

use App\Repository\ViajeRepository;
use App\Repository\GastoRepository;
use App\Repository\ActividadRepository;
use App\Repository\NotificacionRepository;
use App\Repository\InvitacionRepository;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Psr\Log\LoggerInterface;

#[Route('/rgpd/export')]
#[IsGranted('ROLE_USER')]
class ExportController extends AbstractController {

    public function __construct(
        private LoggerInterface $logger,
        private EntityManagerInterface $em,
        private ViajeRepository $viajeRepo,
        private GastoRepository $gastoRepo,
        private ActividadRepository $actividadRepo,
        private NotificacionRepository $notificacionRepo,
        private InvitacionRepository $invitacionRepo
    ) {
    }


    /**
     * Exportar todos los datos personales del usuario en un archivo ZIP conforme al RGPD
     */
    #[Route('/', name: 'rgpd_exportar', methods: ['GET'])]
    public function exportar(): Response {

        /** @var Usuario $usuario */
        $usuario = $this->getUser();

        // Registrar la solicitud de exportación
        $this->logger->info('Exportación RGPD solicitada', [
            'usuario_id' => $usuario->getId(),
            'email' => $usuario->getCorreo(),
            'fecha' => new \DateTime()
        ]);

        // Recopilar datos del usuario
        $datosUsuario = [
            'informacion_personal' => [
                'id' => $usuario->getId(),
                'nombre' => $usuario->getNombre(),
                'email' => $usuario->getCorreo(),
                'username' => $usuario->getUsername(),
                'bio' => $usuario->getBio(),
                'fecha_registro' => $usuario->getCreadoEn()?->format('Y-m-d H:i:s'),
                'avatar_url' => $usuario->getImgAvatarUrl()
            ],
            'viajes' => [],
            'gastos' => [],
            'actividades' => [],
            'notificaciones' => [],
            'invitaciones' => []
        ];

        // Recopilar viajes donde es miembro
        $viajes = $this->viajeRepo->findViajesPorUsuario($usuario->getId());
        foreach ($viajes as $viaje) {
            $miembro = null;
            foreach ($viaje->getParticipantes() as $m) {
                if ($m->getUsuario()->getId() === $usuario->getId()) {
                    $miembro = $m;
                    break;
                }
            }

            // Obtener primer destino si existe
            $destinoTexto = '';
            if ($viaje->getDestinos()->count() > 0) {
                $destinoTexto = $viaje->getDestinos()->first()->getNombre();
            }

            $datosUsuario['viajes'][] = [
                'id' => $viaje->getId(),
                'titulo' => $viaje->getTitulo(),
                'descripcion' => $viaje->getDescripcion(),
                'destino' => $destinoTexto,
                'fecha_inicio' => $viaje->getFechaInicio()?->format('Y-m-d'),
                'fecha_fin' => $viaje->getFechaFin()?->format('Y-m-d'),
                'estado' => $viaje->getEstado(),
                'rol_usuario' => $miembro?->getEsAdmin() ? 'administrador' : 'miembro',
                'fecha_union' => $miembro?->getCreadoEn()?->format('Y-m-d H:i:s')
            ];
        }

        // Recopilar gastos realizados por el usuario
        $gastos = $this->gastoRepo->findBy(['pagador' => $usuario]);
        foreach ($gastos as $gasto) {
            $datosUsuario['gastos'][] = [
                'id' => $gasto->getId(),
                'descripcion' => $gasto->getDescripcion(),
                'importe' => $gasto->getImporte(),
                'fecha' => $gasto->getFecha()?->format('Y-m-d'),
                'categoria' => $gasto->getCategoria(),
                'viaje_id' => $gasto->getViaje()?->getId(),
                'viaje_titulo' => $gasto->getViaje()?->getTitulo()
            ];
        }

        // Recopilar actividades creadas por el usuario
        // nota: la entidad Actividad usa la propiedad 'creado_por'
        $actividades = $this->actividadRepo->findBy(['creado_por' => $usuario]);
        foreach ($actividades as $actividad) {
            $datosUsuario['actividades'][] = [
                'id' => $actividad->getId(),
                'titulo' => $actividad->getTitulo(),
                'descripcion' => $actividad->getDescripcion(),
                // la entidad Actividad expone getInicioEn()/getFinEn()
                'fecha_inicio' => $actividad->getInicioEn()?->format('Y-m-d H:i:s'),
                'fecha_fin' => $actividad->getFinEn()?->format('Y-m-d H:i:s'),
                'ubicacion' => $actividad->getUbicacion(),
                'estado' => $actividad->getEstado(),
                'viaje_id' => $actividad->getViaje()?->getId()
            ];
        }

        // Recopilar notificaciones
        $notificaciones = $this->notificacionRepo->findBy(['usuario' => $usuario]);
        foreach ($notificaciones as $notif) {
            $datosUsuario['notificaciones'][] = [
                'id' => $notif->getId(),
                'tipo' => $notif->getTipo(),
                'mensaje' => $notif->getPayload(),
                'leida' => $notif->getLeidoEn() !== null,
                'fecha_creacion' => $notif->getCreadoEn()?->format('Y-m-d H:i:s'),
                'fecha_lectura' => $notif->getLeidoEn()?->format('Y-m-d H:i:s')
            ];
        }

        // Recopilar invitaciones enviadas y recibidas
        $invitacionesEnviadas = $this->invitacionRepo->findBy(['invitadoPor' => $usuario]);
        $invitacionesRecibidas = $this->invitacionRepo->findBy(['usuarioInvitado' => $usuario]);
        $invitaciones = array_merge($invitacionesEnviadas, $invitacionesRecibidas);
        foreach ($invitaciones as $inv) {
            $datosUsuario['invitaciones'][] = [
                'id' => $inv->getId(),
                'viaje_id' => $inv->getViaje()?->getId(),
                'viaje_titulo' => $inv->getViaje()?->getTitulo(),
                'estado' => $inv->getEstado(),
                'fecha_envio' => $inv->getCreadoEn()?->format('Y-m-d H:i:s'),
                // La entidad Invitacion no registra una fecha de respuesta en el modelo actual
                'fecha_respuesta' => null
            ];
        }

        // Generar archivo JSON con todos los datos (formato estándar RGPD)
        $jsonData = json_encode($datosUsuario, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        
        $response = new Response($jsonData);
        
        $filename = sprintf(
            'tripsync_datos_rgpd_%s_%s.json',
            $usuario->getId(),
            (new \DateTime())->format('Ymd_His')
        );
        
        $response->headers->set('Content-Type', 'application/json; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
        $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        $this->logger->info('[ExportController->exportar] Retornando archivo JSON de exportación RGPD para el usuario ' . $usuario->getId());
        return $response;
    }
}
