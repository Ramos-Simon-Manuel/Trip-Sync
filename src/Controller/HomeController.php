<?php

// declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

use Psr\Log\LoggerInterface;


class HomeController extends AbstractController {

    public function __construct(
        private LoggerInterface $logger
    ) {
    }

    /** Página de inicio pública
     *  Muestra información general sobre la aplicación y sus características.
    */
    #[Route('/home', name: 'home', methods: ['GET'])]
    public function index(): Response {
        // Portada informativa: CTA hacia "Explorar públicos"
        $this->logger->info('[HomeController->index]Mostrando la página de inicio');
        return $this->render('home.html.twig', [
            'title' => 'TripSync — Planifica viajes en grupo',
        ]);
    }
}
