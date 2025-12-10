<?php

// declare(strict_types=1);

namespace App\Controller\Dashboard;

use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Usuario;
use App\Entity\Gasto;

use App\Repository\ViajeRepository;
use App\Repository\ParticipanteRepository;
use App\Repository\GastoRepository;
use App\Repository\NotificacionRepository;
use App\Repository\UsuarioRepository;

use App\Service\PrivacidadViajeService;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

use Psr\Log\LoggerInterface;


#[Route('/dashboard', name: 'dashboard_')]
class DashboardController extends AbstractController {

    public function __construct(
        private EntityManagerInterface $entityManager,
        private ViajeRepository $viajeRepository,
        private ParticipanteRepository $participanteRepository,
        private GastoRepository $gastoRepository,
        private NotificacionRepository $notificacionRepository,
        private UsuarioRepository $usuarioRepository,
        private PrivacidadViajeService $privacidadViajeService,
        private LoggerInterface $logger
    ) {
    }


    /**  Redirige a la página principal del dashboard
     * 
     */
    #[Route('/panel_principal', name: 'panel_principal')]
    #[IsGranted('ROLE_USER')]
    public function principal(): Response {

        $this->logger->info('[DashboardController->principal]Autenticando al usuario');
        $userIdentifier = $this->getUser()->getUserIdentifier();
        $usuario = $this->usuarioRepository->findOneBy(['username' => $userIdentifier]);

        // Verificar si el usuario fue encontrado
        if (!$usuario) {
            $this->logger->warning('[DashboardController->principal] Usuario no autenticado, redirigiendo al home.');
            return $this->redirectToRoute('home');
        }

        // Estadísticas del usuario
        $estadisticas = $this->obtenerEstadisticasUsuario($usuario);

        // Viajes recientes
        $viajesRecientes = $this->viajeRepository->findViajesPorUsuario($usuario->getId());

        // Notificaciones no leídas (máximo 5)
        $notificaciones = $this->notificacionRepository->findBy(
            ['usuario' => $usuario],
            ['creado_en' => 'DESC'],
            5
        );

        // Renderizar la vista
        $this->logger->info('[DashboardController->principal]Mostrando el panel principal del dashboard');
        return $this->render('dashboard/panel_principal.html.twig', [
            'title' => 'Dashboard',
            'usuario' => $usuario,
            'estadisticas' => $estadisticas,
            'viajes_recientes' => $viajesRecientes,
            'notificaciones' => $notificaciones,
        ]);
    }


    /**  
     * Página para explorar viajes públicos (accesible sin autenticación)
     */
    #[Route('/explorar', name: 'explorar')]
    public function explorar(): Response {

        // Obtener viajes públicos finalizados
        $this->logger->info('[DashboardController->explorar] Obteniendo viajes públicos');
        $viajesPublicos = $this->viajeRepository->findPublicados();

        // Aplicar filtros de privacidad a cada viaje
        $viajesProcesados = [];
        foreach ($viajesPublicos as $viaje) {
            // Obtener participantes del viaje
            $participantes = $this->participanteRepository->findParticipantesAceptados($viaje->getId());

            // Aplicar filtros de privacidad
            $datosPrivacidad = $this->privacidadViajeService->aplicarFiltrosPrivacidad($viaje, $participantes);

            $viajesProcesados[] = [
                'viaje' => $viaje,
                'participantes' => $datosPrivacidad['participantes'],
                'pseudonimos' => $datosPrivacidad['pseudonimos'],
                'config' => $datosPrivacidad['config']
            ];
        }

        $this->logger->info('[DashboardController->explorar] Mostrando la página de explorar viajes públicos con filtros de privacidad');
        return $this->render('dashboard/explorar.html.twig', [
            'title' => 'Explorar Viajes Públicos',
            'viajes_procesados' => $viajesProcesados,
        ]);
    }


    /**
     * Ver detalle de un viaje público (accesible sin autenticación)
     */
    #[Route('/viajes/publico/{id}', name: 'viaje_publico')]
    public function verViajePublico(string $id): Response {

        $this->logger->info('[DashboardController->verViajePublico] Obteniendo viaje público: ' . $id);

        // Buscar el viaje
        $viaje = $this->viajeRepository->find($id);

        // Verificar que existe, es público y está finalizado
        if (!$viaje || $viaje->getVisibilidad() !== 'publico' || $viaje->getEstado() !== 'finalizado') {
            $this->logger->warning('[DashboardController->verViajePublico] Viaje no disponible: ' . $id);
            $this->logger->error('[DashboardController->verViajePublico] Este viaje no está disponible públicamente.');
            $this->addFlash('error', 'Este viaje no está disponible públicamente.');
            return $this->redirectToRoute('dashboard_explorar');
        }

        // Obtener participantes del viaje
        $participantes = $this->participanteRepository->findParticipantesAceptados($viaje->getId());

        // Aplicar filtros de privacidad
        $datosPrivacidad = $this->privacidadViajeService->aplicarFiltrosPrivacidad($viaje, $participantes);

        $this->logger->info('[DashboardController->verViajePublico] Mostrando viaje público con filtros de privacidad');

        return $this->render('dashboard/viaje_publico.html.twig', [
            'title' => 'Viaje Público',
            'viaje' => $viaje,
            'participantes' => $datosPrivacidad['participantes'],
            'pseudonimos' => $datosPrivacidad['pseudonimos'],
            'config' => $datosPrivacidad['config'],
            'es_vista_publica' => true
        ]);
    }


    // ###### Metodos auxiliares ######

    /**
     * Obtiene estadísticas clave para el usuario dado.
     * @param Usuario $usuario
     * @return array{gastos_total: string, participaciones: int, total_viajes: int, viajes_completados: int}
     */
    private function obtenerEstadisticasUsuario(Usuario $usuario): array {
        // Viajes donde el usuario participa (creados por él o como participante aceptado)
        $viajesUsuario = $this->viajeRepository->findViajesPorUsuario($usuario->getId());
        $totalViajes = is_array($viajesUsuario) ? count($viajesUsuario) : 0;

        // Viajes completados donde participa el usuario (estado 'finalizado')
        $viajesCompletadosArray = $this->viajeRepository->findPorEstado('finalizado', $usuario->getId());
        $viajesCompletados = is_array($viajesCompletadosArray) ? count($viajesCompletadosArray) : 0;

        // Total de participaciones (como participante en viajes de otros)
        $participaciones = $this->participanteRepository->count([
            'usuario' => $usuario,
            'estado_participacion' => 'aceptado'
        ]);

        // Total de gastos donde el usuario es el pagador
        $gastosTotal = $this->gastoRepository->getTotalGastosPagadosPorUsuario($usuario);

        // Retornar estadísticas
        return [
            'total_viajes' => $totalViajes,
            'viajes_completados' => $viajesCompletados,
            'participaciones' => $participaciones,
            'gastos_total' => number_format((float)$gastosTotal, 2),
        ];
    }
}
