# AbandonoController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `AbandonoController` permite a un usuario abandonar un viaje en el que participa. Incluye verificaciones de permisos para evitar que el único administrador abandone el viaje.

**Namespace:** `App\Controller\Colaboracion`  
**Ruta base:** `/viajes/{id}/abandonar`  
**Archivo:** `src/Controller/Colaboracion/AbandonoController.php`  
**Dependencias:**
- `EntityManagerInterface`: Para persistir cambios.
- `ViajeRepository`: Repositorio de viajes.
- `ParticipanteRepository`: Repositorio de participantes.
- `LoggerInterface`: Para logging.

## Métodos del Controlador

### __construct()

**Descripción:** Constructor que inyecta las dependencias necesarias.

**Parámetros:**
- `EntityManagerInterface $entityManager`
- `ViajeRepository $viajeRepository`
- `ParticipanteRepository $participanteRepository`
- `LoggerInterface $logger`

---

### abandonar()

**Ruta:** `/viajes/{id}/abandonar/`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `colaboracion_abandonar_viaje`

**Descripción:** Permite a un participante abandonar un viaje.

**Parámetros:**
- `string $id`: ID del viaje.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica que el viaje existe.
- Confirma que el usuario es participante aceptado.
- Si es administrador, verifica que no sea el único.
- GET: Muestra confirmación.
- POST: Cambia estado a 'abandonado' tras confirmación 'SI'.
- Redirige con mensajes apropiados.

**Respuesta:** Página de confirmación o redirección.

---
