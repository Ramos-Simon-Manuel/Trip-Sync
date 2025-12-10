<?php

namespace App\Controller\Colaboracion;

use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Usuario;
use App\Entity\Viaje;

use App\Repository\ViajeRepository;
use App\Repository\ParticipanteRepository;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

use Psr\Log\LoggerInterface;


/**
 * Controller para que un usuario pueda abandonar un viaje en el que participa.
 */
#[Route('/viajes/{id}/abandonar')]
#[IsGranted('ROLE_USER')]
class AbandonoController extends AbstractController {

    public function __construct(
        private EntityManagerInterface $entityManager,
        private ViajeRepository $viajeRepository,
        private ParticipanteRepository $participanteRepository,
        private LoggerInterface $logger
    ) {
    }


    /**
     * Abandonar un viaje
     */
    #[Route('/', name: 'colaboracion_abandonar_viaje', methods: ['GET', 'POST'])]
    public function abandonar(string $id, Request $request,): Response {

        // Buscar viaje
        $viaje = $this->viajeRepository->find($id);

        if (!$viaje) {
            $usuarioActual = $this->getUser();
            $this->logger->warning('[AbandonoController->abandonar] Viaje no encontrado', [
                'viaje_id' => $id,
                'usuario_id' => $usuarioActual instanceof Usuario ? $usuarioActual->getId() : null
            ]);
            $this->addFlash('error', 'El viaje solicitado no existe.');
            $this->logger->warning('[AbandonoController->abandonar] Viaje no encontrado');
            return $this->redirectToRoute('home');
        }

        /** @var Usuario $usuario */
        $usuario = $this->getUser();

        // Buscar participación del usuario
        $participante = null;
        foreach ($viaje->getParticipantes() as $p) {
            if ($p->getUsuario()->getId() === $usuario->getId() && $p->getEstadoParticipacion() === 'aceptado') {
                $participante = $p;
                $this->logger->info('[AbandonoController->abandonar] Usuario es participante del viaje');
                break;
            }
        }

        if (!$participante) {
            $this->logger->warning('[AbandonoController->abandonar] Usuario no es participante del viaje');
            $this->addFlash('error', 'No eres participante de este viaje.');
            return $this->redirectToRoute('viajes_listado');
        }

        // Verificar si es el único administrador
        $esAdmin = $participante->getEsAdmin();
        if ($esAdmin) {
            $administradores = array_filter(
                iterator_to_array($viaje->getParticipantes()),
                fn($p) => $p->getEsAdmin() && $p->getEstadoParticipacion() === 'aceptado'
            );

            if (count($administradores) === 1) {
                $this->addFlash('error', 'No puedes abandonar el viaje porque eres el único administrador. Asigna otro administrador primero.');
                $this->logger->warning('[AbandonoController->abandonar] Usuario intentó abandonar viaje siendo único administrador');
                return $this->redirectToRoute('viajes_resumen', ['id' => $id]);
            }
        }

        // GET: Mostrar confirmación
        if ($request->isMethod('GET')) {
            $this->logger->info('[AbandonoController->abandonar] Usuario solicita abandonar viaje');
            return $this->render('colaboracion/abandonar.html.twig', [
                'title' => 'Abandonar viaje - TripSync',
                'viaje' => $viaje,
                'participante' => $participante
            ]);
        }

        // POST: Procesar abandono
        $confirmacion = $request->request->get('confirmar');

        if ($confirmacion !== 'SI') {
            $this->logger->info('[AbandonoController->abandonar] Confirmación de abandono incorrecta');
            $this->addFlash('warning', 'Debes confirmar que deseas abandonar el viaje.');
            return $this->redirectToRoute('colaboracion_abandonar_viaje', ['id' => $id]);
        }

        // Cambiar estado del participante
        $participante->setEstadoParticipacion('abandonado');
        $this->entityManager->persist($participante);
        $this->entityManager->flush();

        // Registrar en el log
        $this->logger->info('[AbandonoController->abandonar] Usuario abandonó un viaje');
        $this->logger->info('[AbandonoController->abandonar] Abandono de viaje completado exitosamente', [
            'usuario_id' => $usuario->getId(),
            'viaje_id' => $viaje->getId(),
            'viaje_titulo' => $viaje->getTitulo()
        ]);

        $this->addFlash('success', 'Has abandonado el viaje "' . $viaje->getTitulo() . '" correctamente.');
        return $this->redirectToRoute('viajes_listado');
    }
}
