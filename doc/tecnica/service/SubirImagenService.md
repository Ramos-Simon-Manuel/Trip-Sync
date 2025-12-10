# SubirImagenService

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción
El `SubirImagenService` es un servicio de Symfony encargado de gestionar la subida y eliminación de imágenes, incluyendo avatares de usuario e imágenes de álbum de viajes. Proporciona funcionalidades para subir archivos de forma segura, generar nombres únicos y manejar errores.

## Dependencias
- `Symfony\Component\HttpFoundation\File\Exception\FileException`: Para manejar excepciones durante la subida de archivos.
- `Symfony\Component\HttpFoundation\File\UploadedFile`: Representa el archivo subido.
- `Symfony\Component\String\Slugger\SluggerInterface`: Para sanitizar nombres de archivos.
- `Psr\Log\LoggerInterface`: Para logging de errores.

## Constructor
```php
public function __construct(
    string $uploadsDirectory,
    SluggerInterface $slugger,
    LoggerInterface $logger
)
```
- **Parámetros**:
  - `$uploadsDirectory`: Ruta base del directorio de uploads.
  - `$slugger`: Instancia de SluggerInterface para sanitizar nombres.
  - `$logger`: Instancia de LoggerInterface para logging.

## Métodos

### uploadAvatar(UploadedFile $file)
```php
public function uploadAvatar(UploadedFile $file): ?string
```
- **Descripción**: Sube un archivo de avatar, genera un nombre seguro y único, y lo mueve al directorio de avatares.
- **Parámetros**:
  - `$file`: Archivo subido de tipo UploadedFile.
- **Retorno**: Ruta relativa del archivo subido (ej. '/uploads/avatars/filename.ext') o null si falla.
- **Lógica**:
  - Extrae el nombre original y lo sanitiza con el slugger.
  - Genera un nombre único añadiendo un ID único y la extensión.
  - Crea el directorio 'avatars' si no existe.
  - Mueve el archivo al directorio.
  - Registra error en log si falla.
- **Excepciones**: Captura FileException y registra el error.

### uploadAlbumImage(UploadedFile $file, string $viajeId)
```php
public function uploadAlbumImage(UploadedFile $file, string $viajeId): ?array
```
- **Descripción**: Sube una imagen del álbum de un viaje.
- **Parámetros**:
  - `$file`: Archivo subido de tipo UploadedFile.
  - `$viajeId`: ID del viaje para organizar los archivos.
- **Retorno**: Array con ['url' => string] o null si falla.
- **Lógica**:
  - Genera nombre seguro y único para el archivo.
  - Crea directorio 'imagenes' dentro de 'uploads/viajes/{viajeId}/'.
  - Mueve el archivo original al directorio de imágenes.
  - Devuelve ruta relativa para el archivo.
- **Excepciones**: Captura FileException y registra el error.

### deleteFile(string $filePath)
```php
public function deleteFile(string $filePath): bool
```
- **Descripción**: Elimina un archivo del directorio de uploads. Si la ruta comienza con `/uploads`, se quita automáticamente para evitar duplicación de rutas.
- **Parámetros**:
  - `$filePath`: Ruta relativa del archivo (ej. '/uploads/avatars/filename.ext' o 'avatars/filename.ext').
- **Retorno**: true si se elimina correctamente, false en caso contrario.
- **Lógica**:
  - Si la ruta comienza con `/uploads`, se quita esa parte.
  - Construye la ruta completa concatenando con el directorio base de uploads.
  - Verifica si existe y es un archivo.
  - Intenta eliminarlo con unlink.
  - Registra error si falla.

### getUploadsDirectory()
```php
public function getUploadsDirectory(): string
```
- **Descripción**: Devuelve la ruta base del directorio de uploads.
- **Retorno**: String con la ruta del directorio.

## Consideraciones Técnicas
- **Seguridad**: Usa slugger para sanitizar nombres y uniqid para unicidad, previniendo conflictos y ataques.
- **Directorios**: Crea automáticamente subdirectorios si no existen.
- **Logging**: Registra errores para debugging.
- **Uso**: Para avatares de usuario e imágenes de álbum de viajes.