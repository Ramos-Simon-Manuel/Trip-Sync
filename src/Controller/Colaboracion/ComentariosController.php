<?php

namespace App\Controller\Colaboracion;

use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Comentario;
use App\Entity\Usuario;

use App\Repository\ViajeRepository;
use App\Repository\GastoRepository;
use App\Repository\ActividadRepository;
use App\Repository\ComentarioRepository;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
// use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

use Psr\Log\LoggerInterface;
/**
 * Controller para la gestión de comentarios en gastos y actividades de viajes.
 */
#[Route('/comentarios')]
#[IsGranted('ROLE_USER')]
class ComentariosController extends AbstractController {

}
