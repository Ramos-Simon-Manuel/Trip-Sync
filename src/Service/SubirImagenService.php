<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;
use Psr\Log\LoggerInterface;


/**
 * Servicio para manejar la subida y eliminación de imágenes
 */
class SubirImagenService
{
    private string $uploadsDirectory;
    private SluggerInterface $slugger;
    private LoggerInterface $logger;

    public function __construct(
        string $uploadsDirectory,
        SluggerInterface $slugger,
        LoggerInterface $logger
    ) {
        $this->uploadsDirectory = $uploadsDirectory;
        $this->slugger = $slugger;
        $this->logger = $logger;
    }


    /**
     * Sube una imagen de avatar y devuelve la ruta relativa para almacenarla en la base de datos
     * @return string|null La ruta relativa del archivo subido o null en caso de error
     */
    public function uploadAvatar(UploadedFile $file): ?string
    {
        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $this->slugger->slug($originalFilename);
        $fileName = $safeFilename . '-' . uniqid() . '.' . $file->guessExtension();

        try {
            // Crear directorio si no existe
            $avatarDirectory = $this->uploadsDirectory . '/avatars';
            if (!is_dir($avatarDirectory)) {
                mkdir($avatarDirectory, 0755, true);
            }

            $file->move($avatarDirectory, $fileName);
            
            // Devolver la ruta relativa para almacenar en BD
            return '/uploads/avatars/' . $fileName;
            
        } catch (FileException $e) {
            $this->logger->error('Error al subir avatar: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Elimina un archivo dado su ruta relativa
     * @return bool True si se eliminó correctamente, false en caso contrario
     */
    public function deleteFile(string $filePath): bool
    {
        // Si la ruta comienza con /uploads, quitarlo para evitar duplicación
        if (str_starts_with($filePath, '/uploads')) {
            $filePath = substr($filePath, 8); // Quitar '/uploads' del principio
        }

        $fullPath = $this->uploadsDirectory . $filePath;

        if (file_exists($fullPath) && is_file($fullPath)) {
            try {
                unlink($fullPath);
                return true;
            } catch (\Exception $e) {
                $this->logger->error('Error al eliminar archivo: ' . $e->getMessage());
                return false;
            }
        }

        return false;
    }



    /**
     * Sube una imagen del álbum
     * @return array|null Array con ['url' => string] o null en caso de error
     */
    public function uploadAlbumImage(UploadedFile $file, string $viajeId): ?array
    {
        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $this->slugger->slug($originalFilename);
        $fileName = $safeFilename . '_' . uniqid() . '.' . $file->guessExtension();

        try {
            // Crear directorio si no existe
            $imagesDirectory = $this->uploadsDirectory . '/viajes/' . $viajeId . '/imagenes';

            if (!is_dir($imagesDirectory)) {
                mkdir($imagesDirectory, 0755, true);
            }

            // Mover archivo original
            $file->move($imagesDirectory, $fileName);

            // Devolver ruta relativa
            return [
                'url' => '/uploads/viajes/' . $viajeId . '/imagenes/' . $fileName
            ];

        } catch (FileException $e) {
            $this->logger->error('Error al subir imagen del álbum: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Devuelve el directorio base de uploads
     * @return string
     */
    public function getUploadsDirectory(): string
    {
        return $this->uploadsDirectory;
    }
}