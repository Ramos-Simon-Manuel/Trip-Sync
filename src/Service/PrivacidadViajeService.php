<?php

// declare(strict_types=1);

namespace App\Service;

use App\Entity\Viaje;
use App\Entity\Usuario;
use App\Entity\Participante;

/**
 * Servicio para aplicar filtros de privacidad individual en viajes públicos
 * según la configuración de cada usuario en usuarios.config_privacidad
 */
class PrivacidadViajeService
{
    /**
     * Aplica filtros de privacidad a la información de participantes en un viaje público
     * 
     * @param Viaje $viaje El viaje público
     * @param array<Participante> $participantes Lista de participantes del viaje
     * @return array{participantes: array, pseudonimos: array, config: array}
     */
    public function aplicarFiltrosPrivacidad(Viaje $viaje, array $participantes): array
    {
        // Solo aplicar en viajes públicos
        if ($viaje->getVisibilidad() !== 'publico') {
            return [
                'participantes' => $participantes,
                'pseudonimos' => [],
                'config' => []
            ];
        }

        $pseudonimos = $this->generarPseudonimosConsistentes($participantes);
        $configPrivacidad = [];
        $participantesProcesados = [];

        foreach ($participantes as $participante) {
            $usuario = $participante->getUsuario();
            $config = $usuario->getConfigPrivacidad();
            
            // Guardar config para uso posterior
            $configPrivacidad[$usuario->getId()] = $config;
            
            // Crear copia del participante con info procesada
            $participanteProcesado = [
                'id' => $participante->getId(),
                'usuario_id' => $usuario->getId(),
                'nombre_visible' => $this->obtenerNombreVisible($usuario, $pseudonimos),
                'avatar_visible' => $this->obtenerAvatarVisible($usuario),
                'bio_visible' => $this->obtenerBioVisible($usuario),
                'es_admin' => $participante->getEsAdmin(),
                'estado_participacion' => $participante->getEstadoParticipacion(),
                'unido_en' => $participante->getUnidoEn(),
                'config_privacidad' => $config
            ];
            
            $participantesProcesados[] = $participanteProcesado;
        }

        return [
            'participantes' => $participantesProcesados,
            'pseudonimos' => $pseudonimos,
            'config' => $configPrivacidad
        ];
    }

    /**
     * Genera pseudónimos consistentes por viaje para usuarios con perfil privado
     * El mismo usuario siempre tendrá el mismo pseudónimo dentro del mismo viaje
     * 
     * @param array<Participante> $participantes
     * @param Viaje $viaje
     * @return array<string, string> Mapeo userId => "Participante X"  
     */
    public function generarPseudonimosConsistentes(array $participantes): array
    {
        $pseudonimos = [];
        $contador = 1;

        // Ordenar participantes por ID para consistencia
        usort($participantes, fn($a, $b) => strcmp($a->getUsuario()->getId(), $b->getUsuario()->getId()));

        foreach ($participantes as $participante) {
            $usuario = $participante->getUsuario();
            $config = $usuario->getConfigPrivacidad();
            
            // Solo generar pseudónimo si perfil es privado
            if (($config['perfil'] ?? 'privada') === 'privada') {
                $pseudonimos[$usuario->getId()] = "Participante {$contador}";
                $contador++;
            }
        }

        return $pseudonimos;
    }

    /**
     * Obtiene el nombre visible según configuración de privacidad
     * 
     * @param Usuario $usuario
     * @param array<string, string> $pseudonimos Mapeo userId => pseudónimo
     * @return string Nombre real o pseudónimo
     */
    public function obtenerNombreVisible(Usuario $usuario, array $pseudonimos): string
    {
        $config = $usuario->getConfigPrivacidad();
        
        if (($config['perfil'] ?? 'privada') === 'privada') {
            return $pseudonimos[$usuario->getId()] ?? 'Participante';
        }
        
        return $usuario->getNombre() ?? $usuario->getUsername();
    }

    /**
     * Obtiene la URL del avatar visible según configuración de privacidad
     * 
     * @param Usuario $usuario
     * @return string|null URL del avatar o null si es privado
     */


    

    public function obtenerAvatarVisible(Usuario $usuario): ?string
    {
        $config = $usuario->getConfigPrivacidad();
        
        if (($config['perfil'] ?? 'privada') === 'privada') {
            return null; // Avatar genérico por defecto en la vista
        }
        
        return $usuario->getImgAvatarUrl();
    }

    /**
     * Obtiene la bio visible según configuración de privacidad
     * 
     * @param Usuario $usuario
     * @return string|null Bio del usuario o null si es privado
     */
    public function obtenerBioVisible(Usuario $usuario): ?string
    {
        $config = $usuario->getConfigPrivacidad();
        
        if (($config['perfil'] ?? 'privada') === 'privada') {
            return null; // No mostrar bio si perfil es privado
        }
        
        return $usuario->getBio();
    }

    /**
     * Verifica si un tipo de información del usuario debe ser visible públicamente
     * 
     * @param Usuario $usuario
     * @param string $tipo 'perfil'|'imagenes'|'comentarios'|'gastos'
     * @return bool true si es público, false si es privado
     */
    public function esVisible(Usuario $usuario, string $tipo): bool
    {
        $config = $usuario->getConfigPrivacidad();
        return ($config[$tipo] ?? 'privada') === 'publica';
    }

}
