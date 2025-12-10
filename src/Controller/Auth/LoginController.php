<?php

// declare(strict_types=1);

namespace App\Controller\Auth;

use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Usuario;

use App\Form\LoginForm;
use App\Form\RegistroForm;
use App\Form\EditarPerfilForm;
use App\Form\CambiarPasswordForm;
use App\Form\ConfiguracionPrivacidadForm;

use App\Service\SubirImagenService;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\PreAuthenticatedToken;

use Psr\Log\LoggerInterface;

use Ramsey\Uuid\Uuid;


/**
 * Controller para la autenticación y gestión de usuarios.
 */
#[Route('/auth', name: 'auth_')]
class LoginController extends AbstractController {
    
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TokenStorageInterface $tokenStorage,
        private SubirImagenService $subirImagenService,
        private LoggerInterface $logger
    ) {
    }


    /** 
     * Muestra la vista de login registro con ambos formularios.
     */
    #[Route('/login_registro', name: 'login_registro')]
    public function loginRegistro(): Response {

        $this->logger->info('[LoginController]: Mostrando formulario de login y registro.');

        $loginForm = $this->createForm(LoginForm::class);
        $registroForm = $this->createForm(RegistroForm::class);

        return $this->render('auth/login_registro.html.twig', [
            'title' => 'Iniciar sesión o Registrarse',
            'loginForm' => $loginForm->createView(),
            'registroForm' => $registroForm->createView(),
        ]);
    }


    /**
     * Procesa el formulario de login.
     */
    #[Route('/login', name: 'login', methods: ['POST'])]
    public function login(Request $request): Response {

        $this->logger->info('[LoginController->login]: Procesando formulario de login.');

        $form = $this->createForm(LoginForm::class);
        $form->handleRequest($request);

        // Validar los datos del formulario
        if ($form->isSubmitted() && $form->isValid()) {
            $this->logger->info('[LoginController->login]: Formulario de login válido');
            $input = $form->get('username_correo')->getData();
            $usuario = null;

            if (str_contains($input, '@')) { //Verifica si la cadena contiene '@'
                // Buscar por correo
                $this->logger->info('[LoginController->login]: Buscando usuario por correo.');
                $usuario = $this->entityManager->getRepository(Usuario::class)
                    ->findOneBy(['correo' => $input]);
            } else {
                // Buscar por username
                $this->logger->info('[LoginController->login]: Buscando usuario por username.');
                $usuario = $this->entityManager->getRepository(Usuario::class)
                    ->findOneBy(['username' => $input]);
            }

            if ($usuario && password_verify($form->get('password')->getData(), $usuario->getContrasenaHash())) {
                // Login exitoso
                $this->logger->info('[LoginController->login]: Password correcta iniciando sesión.');
                $this->logger->info('[LoginController->login] Has iniciado sesión correctamente.');
                $this->addFlash('success', 'Has iniciado sesión correctamente.');

                // Autenticar al usuario en Symfony
                $this->logger->info('[LoginController->login]: Autenticando al usuario en Symfony.');
                $token = new PreAuthenticatedToken($usuario, 'main', $usuario->getRoles());
                $this->tokenStorage->setToken($token);

                // Redirigir al panel principal
                $this->logger->info('[LoginController->login]: Redirigiendo al panel principal.');
                return $this->redirectToRoute('dashboard_panel_principal');
            } else {

                $this->logger->warning('[LoginController->login]: Credenciales inválidas.');
                $this->logger->warning('[LoginController->login] Credenciales inválidas. Por favor, inténtalo de nuevo.');
                $this->addFlash('warning', 'Credenciales inválidas. Por favor, inténtalo de nuevo.');

                // Redirigir de nuevo al formulario de login
                $this->logger->info('[LoginController->login]: Redirigiendo de nuevo al formulario de login.');
                return $this->redirectToRoute('auth_login_registro');
            }
        }
        // Si no es válido, redirigir de vuelta con errores
        $this->logger->error('[LoginController->login]: Formulario de login inválido, redirigiendo de nuevo al formulario.');
        return $this->redirectToRoute('auth_login_registro');
    }


    /**
     * Procesa el formulario de registro para nuevos usuarios.
     */
    #[Route('/registro', name: 'registro', methods: ['POST'])]
    public function registro(Request $request): Response {

        $this->logger->info('[LoginController->registro]: Procesando formulario de registro.');

        $form = $this->createForm(RegistroForm::class);
        $form->handleRequest($request);

        // Validar los datos del formulario
        if ($form->isSubmitted() && $form->isValid()) {
            $this->logger->info('[LoginController->registro]: Formulario de registro válido');
            
            $correo = $form->get('correo')->getData();
            $username = $form->get('username')->getData();
            
            // Verificar si el correo ya existe
            $usuarioExistenteCorreo = $this->entityManager->getRepository(Usuario::class)
                ->findOneBy(['correo' => $correo]);
            
            if ($usuarioExistenteCorreo) {
                $this->logger->warning('[LoginController->registro]: El correo electrónico ya está registrado.');
                $this->addFlash('warning', 'El correo electrónico ya está registrado.');
                return $this->redirectToRoute('auth_login_registro');
            }
            
            // Verificar si el username ya existe
            $usuarioExistenteUsername = $this->entityManager->getRepository(Usuario::class)
                ->findOneBy(['username' => $username]);
            
            if ($usuarioExistenteUsername) {
                $this->logger->warning('[LoginController->registro]: El nombre de usuario ya está en uso.');
                $this->addFlash('warning', 'El nombre de usuario ya está en uso.');
                return $this->redirectToRoute('auth_login_registro');
            }
            
            $newUsuario = new Usuario();
            $newUsuario->setId(Uuid::uuid4()->toString());
            $password = $form->get('password')->getData();
            $confirmPassword = $form->get('confirm_password')->getData();

            if ($password !== $confirmPassword) {
                $this->logger->warning('[LoginController->registro]: Las contraseñas no coinciden.');
                $this->logger->warning('[LoginController->registro] Las contraseñas no coinciden.');
                $this->addFlash('warning', 'Las contraseñas no coinciden.');

                $this->logger->info('[LoginController->registro]: Redirigiendo de nuevo al formulario de registro.');
                return $this->redirectToRoute('auth_login_registro');
            }

            $this->logger->info('[LoginController->registro]: Las contraseñas coinciden, procediendo con el registro.');
            // Asignar los datos del formulario al nuevo usuario
            $newUsuario->setCorreo($form->get('correo')->getData());
            $newUsuario->setUsername($form->get('username')->getData());
            $newUsuario->setNombre($form->get('nombre')->getData());

            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $newUsuario->setContrasenaHash($hashedPassword);

            // Aceptación única (Términos + Política de Privacidad)
            $acceptedTerms = (bool) $form->get('accepted_terms')->getData();

            if (!$acceptedTerms) {
                $this->logger->warning('[LoginController->registro]: Términos no aceptados, registro cancelado.');
                $this->addFlash('warning', 'Debes aceptar los términos y condiciones para registrarte.');
                return $this->redirectToRoute('auth_login_registro');
            }

            // Guardar timestamp de aceptación
            $newUsuario->setAcceptedTermsAt(new \DateTimeImmutable());

            // Guardar el nuevo usuario en la base de datos
            $this->entityManager->persist($newUsuario);
            $this->entityManager->flush();

            $this->logger->info('[LoginController->registro]: Usuario registrado correctamente.');
            $this->logger->info('[LoginController->registro] Usuario registrado correctamente.');
            $this->addFlash('success', 'Usuario registrado correctamente.');

            // Autenticar al usuario en Symfony
            $this->logger->info('[LoginController->registro]: Autenticando al usuario en Symfony.');
            $token = new PreAuthenticatedToken($newUsuario, 'main', $newUsuario->getRoles());
            $this->tokenStorage->setToken($token);

            $this->logger->info('[LoginController->registro]: Redirigiendo al panel principal.');
            return $this->redirectToRoute('dashboard_panel_principal');
        }

        // Si no es válido, redirigir de vuelta con errores
        $this->logger->error('[LoginController->registro]: Redirigir de vuelta al formulario de registro.');
        return $this->redirectToRoute('auth_login_registro');
    }


    /**
     * Muestra el perfil del usuario autenticado.
     */
    #[Route('/perfil', name: 'perfil')]
    public function perfil(): Response {

        $this->logger->info('[LoginController->perfil]: Mostrando perfil de usuario.');

        return $this->render('auth/perfil.html.twig', [
            'title' => 'Mi perfil',
        ]);
    }


    /**
     * Edita el perfil del usuario autenticado.
     */
    #[Route('/perfil/editar', name: 'editar_perfil', methods: ['GET','POST'])]
    public function editarPerfil(Request $request): Response {

        $this->logger->info('[LoginController->editarPerfil]: Mostrando formulario de edición de perfil.');

        /** @var Usuario $usuario */
        $usuario = $this->getUser();
        $form = $this->createForm(EditarPerfilForm::class, $usuario);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $this->logger->info('[LoginController->editarPerfil]: Formulario de edición de perfil válido');

            // Verificar si el username ya existe (para otro usuario)
            $usuarioExistente = $this->entityManager
                ->getRepository(Usuario::class)
                ->findByUsernameExcludingId($usuario->getUsername(), $usuario->getId());

            if ($usuarioExistente) {
                $this->logger->warning('[LoginController->editarPerfil]: El nombre de usuario ya está en uso.');
                $this->logger->error('[LoginController->editarPerfil] El nombre de usuario ya está en uso.');
                $this->addFlash('error', 'El nombre de usuario ya está en uso.');

                $this->logger->info('[LoginController->editarPerfil]: Redirigiendo de nuevo al formulario de edición de perfil.');
                return $this->render('auth/editar_perfil.html.twig', [
                    'title' => 'Editar perfil',
                    'form' => $form->createView(),
                ]);
            }

            // Manejar subida de avatar si se proporcionó
            $avatarFile = $form->get('avatar_file')->getData();
            if ($avatarFile) {
                $this->logger->info('[LoginController->editarPerfil]: Subiendo nuevo avatar.');

                // Eliminar avatar anterior si existe
                $oldAvatar = $usuario->getImgAvatarUrl();
                if ($oldAvatar && strpos($oldAvatar, '/uploads/') === 0) {
                    $this->logger->info('[LoginController->editarPerfil]: Eliminando avatar anterior.');
                    $this->subirImagenService->deleteFile(str_replace('/uploads', '', $oldAvatar));
                }

                // Subir nuevo avatar
                $avatarPath = $this->subirImagenService->uploadAvatar($avatarFile);
                if ($avatarPath) {
                    $usuario->setImgAvatarUrl($avatarPath);
                    $this->logger->info('[LoginController->editarPerfil]: Nuevo avatar subido correctamente.');
                } else {
                    $this->logger->error('[LoginController->editarPerfil]: Error al subir la imagen.');
                    $this->logger->error('[LoginController->editarPerfil] Error al subir la imagen. Inténtalo de nuevo.');
                    $this->addFlash('error', 'Error al subir la imagen. Inténtalo de nuevo.');
                    // Redirigir de nuevo al formulario de edición de perfil
                    $this->logger->info('[LoginController->editarPerfil]: Redirigiendo de nuevo al formulario de edición de perfil.');
                    return $this->render('auth/editar_perfil.html.twig', [
                        'title' => 'Editar perfil',
                        'form' => $form->createView(),
                    ]);
                }
            }

            $this->entityManager->flush();

            $this->logger->info('[LoginController->editarPerfil]: Perfil actualizado correctamente.');
            $this->logger->info('[LoginController->editarPerfil] Perfil actualizado correctamente.');
            $this->addFlash('success', 'Perfil actualizado correctamente.');
            // Redirigir al perfil
            $this->logger->info('[LoginController->editarPerfil]: Redirigiendo al perfil.');
            return $this->redirectToRoute('auth_perfil');
        }

        // Mostrar el formulario de edición de perfil de nuevo
        $this->logger->info('[LoginController->editarPerfil]: Mostrando formulario de edición de perfil.');
        return $this->render('auth/editar_perfil.html.twig', [
            'title' => 'Editar perfil',
            'form' => $form->createView(),
        ]);
    }


    /**
     * Cambia la contraseña del usuario autenticado.
     */
    #[Route('/perfil/cambiar-password', name: 'cambiar_password', methods: ['GET','POST'])]
    public function cambiarPassword(Request $request): Response {

        $this->logger->info('[LoginController->cambiarPassword]: Mostrando formulario de cambio de contraseña.');

        /** @var Usuario $usuario */
        $usuario = $this->getUser();
        $form = $this->createForm(CambiarPasswordForm::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->logger->info('[LoginController->cambiarPassword]: Formulario de cambio de contraseña válido');

            $passwordActual = $form->get('password_actual')->getData();
            $passwordNueva = $form->get('password_nueva')->getData();

            // Verificar contraseña actual
            if (!password_verify($passwordActual, $usuario->getContrasenaHash())) {
                $this->logger->warning('[LoginController->cambiarPassword]: La contraseña actual es incorrecta.');
                $this->logger->warning('[LoginController->cambiarPassword] La contraseña actual es incorrecta.');
                $this->addFlash('warning', 'La contraseña actual es incorrecta.');
                return $this->render('auth/cambiar_password.html.twig', [
                    'title' => 'Cambiar contraseña',
                    'form' => $form->createView(),
                ]);
            }

            // Actualizar contraseña
            $hashedPassword = password_hash($passwordNueva, PASSWORD_BCRYPT);
            $usuario->setContrasenaHash($hashedPassword);
            $this->entityManager->flush();

            $this->logger->info('[LoginController->cambiarPassword]: Contraseña cambiada correctamente.');
            $this->logger->info('[LoginController->cambiarPassword] Contraseña cambiada correctamente.');
            $this->addFlash('success', 'Contraseña cambiada correctamente.');
            // Redirigir al perfil
            $this->logger->info('[LoginController->cambiarPassword]: Redirigiendo al perfil.');
            return $this->redirectToRoute('auth_perfil');
        }

        // Si no es válido, mostrar el formulario de nuevo
        $this->logger->info('[LoginController->cambiarPassword]: Formulario de cambio de contraseña invalido redirigiendo de nuevo.');
        return $this->render('auth/cambiar_password.html.twig', [
            'title' => 'Cambiar contraseña',
            'form' => $form->createView(),
        ]);
    }


    /**
     * Configura las opciones de privacidad del usuario autenticado.
     */
    #[Route('/perfil/configuracion-privacidad', name: 'configuracion_privacidad', methods: ['GET','POST'])]
    public function configuracionPrivacidad(Request $request): Response {

        $this->logger->info('[LoginController->configuracionPrivacidad]: Mostrando formulario de configuración de privacidad.');

        /** @var Usuario $usuario */
        $usuario = $this->getUser();
        $configActual = $usuario->getConfigPrivacidad();

        // Asegurar formato correcto por si hay datos inconsistentes en la base de datos 
        $configFormateada = [
            'perfil' => $configActual['perfil'] ?? 'privada',
            'imagenes' => $configActual['imagenes'] ?? 'privada',
            'comentarios' => $configActual['comentarios'] ?? 'privada',
            'gastos' => $configActual['gastos'] ?? 'privada',
        ];

        $form = $this->createForm(ConfiguracionPrivacidadForm::class, $configFormateada);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->logger->info('[LoginController->configuracionPrivacidad]: Formulario de configuración de privacidad válido');
            $nuevaConfig = $form->getData();

            // Asegurar que la configuración tenga el formato correcto para evitar datos corruptos
            $configFormateada = [
                'perfil' => $nuevaConfig['perfil'] ?? 'privada',
                'imagenes' => $nuevaConfig['imagenes'] ?? 'privada',
                'comentarios' => $nuevaConfig['comentarios'] ?? 'privada',
                'gastos' => $nuevaConfig['gastos'] ?? 'privada',
            ];

            $usuario->setConfigPrivacidad($configFormateada);
            $this->entityManager->flush();

            $this->logger->info('[LoginController->configuracionPrivacidad]: Configuración de privacidad actualizada correctamente.');
            $this->logger->info('[LoginController->configuracionPrivacidad] Configuración de privacidad actualizada correctamente.');
            $this->addFlash('success', 'Configuración de privacidad actualizada correctamente.');
            return $this->redirectToRoute('auth_perfil');
        }

        // Mostrar el formulario de configuración de privacidad
        $this->logger->info('[LoginController->configuracionPrivacidad]: Mostrando formulario de configuración de privacidad de nuevo.');
        return $this->render('auth/configuracion_privacidad.html.twig', [
            'title' => 'Configuración de privacidad',
            'form' => $form->createView(),
        ]);
    }


    /**
     * Cierra la sesión del usuario.
     */
    #[Route('/logout', name: 'logout')]
    public function logout(): Response {

        $this->logger->info('[LoginController->logout]: Cerrando sesión del usuario.');

        // Symfony maneja automáticamente el logout con la configuración en security.yaml
        // Este método nunca se ejecuta realmente, pero lo mantenemos por consistencia
        return new Response('', 200);
    }
}
