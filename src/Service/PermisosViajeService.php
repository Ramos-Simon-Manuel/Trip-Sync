<?php

namespace App\Service;

use App\Entity\Viaje;
use App\Repository\ParticipanteRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class PermisosViajeService {
    public function __construct(
        private ParticipanteRepository $participanteRepository,
        private TokenStorageInterface $tokenStorage
    ) {
    }


    /**
     * Verifica si el usuario actual tiene acceso al viaje dado
     * @return array|array{error: string, success: bool|array{success: bool}}
     */
    public function verificarAcceso(Viaje $viaje): array {
        $usuario = $this->getUsuario();
        if (!$usuario['success']) {
            return $usuario;
        }
        $usuario = $usuario['user'];
        if ($viaje->getCreadoPor()->getId() === $usuario->getId()) {
            return ['success' => true];
        }
        $participacion = $this->participanteRepository->findParticipacion($viaje->getId(), $usuario->getId());
        if (!$participacion || $participacion->getEstadoParticipacion() !== 'aceptado') {
            return ['success' => false, 'error' => 'No tienes acceso a este viaje'];
        }
        return ['success' => true];
    }


    /**
     * Verifica si el usuario actual tiene el nivel de permiso requerido en el viaje dado
     * @return array|array{error: string, success: bool|array{success: bool}}
     */
    public function verificarPermisos(Viaje $viaje, string $nivelRequerido): array {
        $usuario = $this->getUsuario();
        if (!$usuario['success']) {
            return $usuario;
        }
        $usuario = $usuario['user'];
        $participacion = $this->participanteRepository->findParticipacion($viaje->getId(), $usuario->getId());
        if (!$participacion || $participacion->getEstadoParticipacion() !== 'aceptado') {
            return ['success' => false, 'error' => 'No tienes acceso a este viaje'];
        }
        if ($nivelRequerido === 'admin') {
            $adminActual = $viaje->getAdminActual();
            if ($adminActual) {
                if ($adminActual->getId() !== $usuario->getId()) {
                    return ['success' => false, 'error' => 'Se requieren permisos de administrador'];
                }
            } else {
                // Si no hay admin_actual, el creador es admin por defecto
                if ($viaje->getCreadoPor()->getId() !== $usuario->getId()) {
                    return ['success' => false, 'error' => 'Se requieren permisos de administrador'];
                }
            }
        }
        return ['success' => true];
    }


    /**
     * Verifica si el usuario actual es administrador del viaje dado
     * @return array|array{error: string, success: bool|array{success: bool, isAdmin: bool}}
     */
    public function esAdmin(Viaje $viaje): array {
        $usuario = $this->getUsuario();
        if (!$usuario['success']) {
            return $usuario;
        }
        $usuario = $usuario['user'];
        $adminActual = $viaje->getAdminActual();
        if ($adminActual) {
            $isAdmin = $adminActual->getId() === $usuario->getId();
        } else {
            // Si no hay admin_actual, el creador es admin por defecto
            $isAdmin = $viaje->getCreadoPor()->getId() === $usuario->getId();
        }
        return ['success' => true, 'isAdmin' => $isAdmin];
    }


    /**
     * Verifica si el usuario actual tiene acceso al viaje dado
     * @return array|array{error: string, success: bool|array{success: bool}}
     */
    private function getUsuario(): array {
        $token = $this->tokenStorage->getToken();
        $user = $token ? $token->getUser() : null;
        if (!$user || !$user instanceof \App\Entity\Usuario) {
            return ['success' => false, 'error' => 'Usuario no autenticado o tipo incorrecto'];
        }
        return ['success' => true, 'user' => $user];
    }
}
