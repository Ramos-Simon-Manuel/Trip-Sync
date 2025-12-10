# ComentariosController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `ComentariosController` gestiona los comentarios en gastos y actividades de viajes, permitiendo crear, listar y eliminar comentarios.

**Namespace:** `App\Controller\Colaboracion`  
**Ruta base:** `/comentarios`  
**Archivo:** `src/Controller/Colaboracion/ComentariosController.php`  
**Dependencias:**
- `EntityManagerInterface`: Para persistir comentarios.
- `ViajeRepository`, `GastoRepository`, `ActividadRepository`, `ComentarioRepository`: Repositorios.
- `LoggerInterface`: Para logging.

## Métodos del Controlador

### __construct()

---
