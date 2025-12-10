# AlbumController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `AlbumController` gestiona el álbum de imágenes de un viaje, permitiendo subir, listar y eliminar imágenes, además de asociarlas opcionalmente a destinos, actividades o alojamientos del viaje.

**Namespace:** `App\Controller\Viajes`  
**Ruta base:** `/viajes/{id}/album`  
**Archivo:** `src/Controller/Viajes/AlbumController.php`  
**Dependencias:**
- `LoggerInterface`: Para logging.
- `ViajeRepository`, `ImagenRepository`, `DestinoRepository`, `ActividadRepository`, `AlojamientoRepository`: Repositorios.
- `EntityManagerInterface`: Para persistir imágenes.
- `SluggerInterface`: Para sanitizar nombres de archivos.

## Constantes

- `ALLOWED_MIME_TYPES`: Tipos MIME permitidos (solo JPEG).
- `MAX_FILE_SIZE`: Tamaño máximo (10 MB).

## Métodos del Controlador

### __construct()

**Descripción:** Constructor que inyecta las dependencias necesarias.

**Parámetros:**
- `LoggerInterface $logger`
- `ViajeRepository $viajeRepo`
- `ImagenRepository $imagenRepo`
- `DestinoRepository $destinoRepo`
- `ActividadRepository $actividadRepo`
- `AlojamientoRepository $alojamientoRepository`
- `EntityManagerInterface $em`
- `SluggerInterface $sluggerInterface`

---

### listado()

**Ruta:** `/viajes/{id}/album/`  
**Método HTTP:** GET  
**Nombre de ruta:** `viajes_album`

**Descripción:** Lista imágenes del álbum del viaje organizadas en una estructura jerárquica: Destinos con sus alojamientos y actividades asociados, mostrando imágenes donde correspondan. La estructura se muestra completa aunque los elementos no tengan imágenes asociadas.

**Parámetros:**
- `string $id`: ID del viaje.

**Lógica:**
- Verifica participación del usuario en el viaje.
- Obtiene imágenes ordenadas por fecha de creación descendente.
- Enriquecer imágenes con nombres de relaciones (destino, actividad, alojamiento).
- Construye estructura jerárquica:
  - Para cada destino del viaje (ordenados por 'orden'):
    - Agrega imágenes asociadas al destino
    - Agrega alojamientos asociados al destino (con sus imágenes)
    - Agrega actividades asociadas al destino (con sus imágenes)
  - Agrega sección de imágenes sin asociar si existen
- Renderiza la página del álbum con la estructura jerárquica.

**Respuesta:** Página del álbum con estructura jerárquica de destinos, alojamientos y actividades con sus imágenes.

---

### obtenerElementos()

**Ruta:** `/viajes/{id}/album/elementos/{tipo}`  
**Método HTTP:** GET  
**Nombre de ruta:** `viajes_album_elementos`

**Descripción:** Obtiene elementos (destinos, actividades, alojamientos) para asociar imágenes.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $tipo`: Tipo ('destino', 'actividad', 'alojamiento').

**Lógica:**
- Verifica participación.
- Consulta elementos según tipo.
- Retorna JSON con elementos.

**Respuesta:** JSON con lista de elementos.

---

### subir()

**Ruta:** `/viajes/{id}/album/subir`  
**Método HTTP:** POST  
**Nombre de ruta:** `viajes_album_subir`

**Descripción:** Sube imágenes al álbum del viaje y permite asociarlas opcionalmente a destinos, actividades o alojamientos. Actualmente no crea miniaturas.

**Parámetros:**
- `string $id`: ID del viaje.
- `Request $request`: Archivos e información de asociación.

**Lógica:**
- Verifica participación del usuario.
- Valida archivos (tipo MIME, tamaño máximo 10 MB).
- Usa SubirImagenService para subir cada imagen.
- Crea entidades Imagen con URLs de imagen original (sin miniatura por ahora).
- Asocia a elementos del viaje si se especifica.
- Maneja errores y registra subidas exitosas.

**Respuesta:** Redirección con flashes de éxito/error.

---

### eliminar()

**Ruta:** `/viajes/{id}/album/eliminar/{imagenId}`  
**Método HTTP:** POST  
**Nombre de ruta:** `viajes_album_eliminar`

**Descripción:** Elimina una imagen del álbum y su miniatura asociada.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $imagenId`: ID de la imagen.

**Lógica:**
- Verifica permisos (subidor o admin).
- Elimina archivo físico de la imagen original.
- Elimina archivo físico de la miniatura si existe.
- Elimina entidad de la base de datos.

**Respuesta:** Redirección con flash.

---
