<?php

namespace App\Controller\RGPD;

use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Usuario;

use App\Repository\ParticipanteRepository;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

use Psr\Log\LoggerInterface;


/**
 * Controlador para la gestión de la cuenta del usuario conforme al RGPD.
 */
#[Route('/rgpd/account')]
#[IsGranted('ROLE_USER')]
class AccountController extends AbstractController {
    public function __construct(
        private LoggerInterface $logger,
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $passwordHasher,
        private ParticipanteRepository $participanteRepo
    ) {
    }

    
    /**
     * Eliminar la cuenta del usuario conforme al RGPD (Art. 17)
     */
    #[Route('/eliminar', name: 'rgpd_eliminar_cuenta', methods: ['GET', 'POST'])]
    public function eliminar(Request $request,): Response {

        /** @var Usuario $usuario */
        $usuario = $this->getUser();

        // GET: Mostrar formulario de confirmación
        if ($request->isMethod('GET')) {
            // Obtener estadísticas del usuario
            $participaciones = $this->participanteRepo->findBy(['usuario' => $usuario]);
            $esAdminEn = array_filter($participaciones, fn($p) => $p->getEsAdmin());

            $this->logger->info('[AccountController->eliminar] Mostrando formulario de eliminación de cuenta para el usuario ID ' . $usuario->getId());
            return $this->render('rgpd/eliminar_cuenta.html.twig', [
                'title' => 'Eliminar cuenta - TripSync',
                'total_viajes' => count($participaciones),
                'admin_en' => count($esAdminEn)
            ]);
        }

        // POST: Procesar eliminación
        $password = $request->request->get('password');
        $confirmar = $request->request->get('confirmar');

        // Validar contraseña (comparar con el hash almacenado)
        if (!password_verify($password, $usuario->getContrasenaHash())) {
            $this->logger->error('[AccountController->eliminar] Contraseña incorrecta. No se puede eliminar la cuenta.');
            $this->addFlash('error', 'Contraseña incorrecta. No se puede eliminar la cuenta.');

            $this->logger->info('[AccountController->eliminar] Redirigiendo a la página de eliminación de cuenta.');
            return $this->redirectToRoute('rgpd_eliminar_cuenta');
        }

        // Validar checkbox de confirmación
        if ($confirmar !== 'SI') {
            $this->logger->error('[AccountController->eliminar] Debes confirmar que entiendes que esta acción es irreversible.');
            $this->addFlash('error', 'Debes confirmar que entiendes que esta acción es irreversible.');

            $this->logger->info('[AccountController->eliminar] Redirigiendo a la página de eliminación de cuenta.');
            return $this->redirectToRoute('rgpd_eliminar_cuenta');
        }

        // Registrar la eliminación en el log
        $this->logger->warning('Cuenta eliminada por el usuario (RGPD Art. 17)', [
            'usuario_id' => $usuario->getId(),
            'email' => $usuario->getCorreo(),
            'nombre' => $usuario->getNombre(),
            'fecha' => new \DateTime()
        ]);

        // Anonimizar los datos del usuario (no eliminar para mantener integridad de viajes)
        $fechaEliminacion = (new \DateTime())->format('Ymd_His');
        $usuario->setNombre('[Usuario eliminado]');
        $usuario->setCorreo('deleted_' . $fechaEliminacion . '@tripsync.local');
        $usuario->setUsername('deleted_' . $fechaEliminacion);
        $usuario->setImgAvatarUrl(null);
        $usuario->setBio('[Cuenta eliminada por el usuario el ' . (new \DateTime())->format('d/m/Y H:i:s') . ']');
        $usuario->setContrasenaHash('DELETED_' . bin2hex(random_bytes(32)));

        $this->em->persist($usuario);
        $this->em->flush();

        // Cerrar sesión
        $request->getSession()->invalidate();

        $this->logger->info('[AccountController->eliminar] Tu cuenta ha sido eliminada correctamente. Lamentamos que te vayas.');
        $this->addFlash('success', 'Tu cuenta ha sido eliminada correctamente. Lamentamos que te vayas.');

        $this->logger->info('[AccountController->eliminar] Redirigiendo a la página de inicio.');
        return $this->redirectToRoute('home');
    }
}
