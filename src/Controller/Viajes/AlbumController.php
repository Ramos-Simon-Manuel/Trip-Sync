<?php

namespace App\Controller\Viajes;

use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Imagen;
use App\Entity\Viaje;
use App\Entity\Usuario;

use App\Repository\ViajeRepository;
use App\Repository\ImagenRepository;
use App\Repository\DestinoRepository;
use App\Repository\ActividadRepository;
use App\Repository\AlojamientoRepository;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

use App\Service\SubirImagenService;
use Psr\Log\LoggerInterface;


/**
 * Controlador para gestionar el álbum de imágenes de un viaje.
 */
#[Route('/viajes/{id}/album')]
#[IsGranted('ROLE_USER')]
class AlbumController extends AbstractController {
    private const ALLOWED_MIME_TYPES = ['image/jpeg'];
    private const MAX_FILE_SIZE = 10 * 1024 * 1024; // 10 MB

    public function __construct(
        private LoggerInterface $logger,
        private ViajeRepository $viajeRepo,
        private ImagenRepository $imagenRepo,
        private DestinoRepository $destinoRepo,
        private ActividadRepository $actividadRepo,
        private AlojamientoRepository $alojamientoRepository,
        private EntityManagerInterface $em,
        private SluggerInterface $sluggerInterface,
        private SubirImagenService $subirImagenService
    ) {
    }


    /**
     * Listado de imágenes del álbum de un viaje
     */
    #[Route('/', name: 'viajes_album', methods: ['GET'])]
    public function listado(string $id,): Response {

        $viaje = $this->viajeRepo->find($id);
        if (!$viaje) {
            $this->logger->error('[AlbumController->listado] El viaje solicitado no existe.');
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        // Verificar que el usuario es participante
        /** @var Usuario $usuario */
        $usuario = $this->getUser();
        $esParticipante = false;
        $esAdmin = false;
        foreach ($viaje->getParticipantes() as $p) {
            if ($p->getUsuario()->getId() === $usuario->getId() && $p->getEstadoParticipacion() === 'aceptado') {
                $esParticipante = true;
                $esAdmin = $p->getEsAdmin();
                break;
            }
        }

        if (!$esParticipante) {
            $this->logger->error('[AlbumController->listado] No tienes acceso a este viaje.');
            $this->addFlash('error', 'No tienes acceso a este viaje.');
            return $this->redirectToRoute('viajes_listado');
        }

        // Obtener imágenes del álbum
        $imagenes = $this->imagenRepo->findBy(['viaje' => $viaje], ['creado_en' => 'DESC']);

        // Enriquecer imágenes con nombres de relaciones
        $imagenesEnriquecidas = [];
        foreach ($imagenes as $imagen) {
            $relacionNombre = null;
            if ($imagen->getRelacionTipo() && $imagen->getRelacionId()) {
                switch ($imagen->getRelacionTipo()) {
                    case 'destino':
                        $destino = $this->destinoRepo->find($imagen->getRelacionId());
                        $relacionNombre = $destino ? $destino->getNombre() : null;
                        break;
                    case 'actividad':
                        $actividad = $this->actividadRepo->find($imagen->getRelacionId());
                        $relacionNombre = $actividad ? $actividad->getTitulo() : null;
                        break;
                    case 'alojamiento':
                        $alojamiento = $this->alojamientoRepository->find($imagen->getRelacionId());
                        $relacionNombre = $alojamiento ? $alojamiento->getNombre() : null;
                        break;
                }
            }

            $imagenesEnriquecidas[] = [
                'id' => $imagen->getId(),
                'viaje' => $imagen->getViaje(),
                'subidoPor' => $imagen->getSubidoPor(),
                'nombreArchivo' => $imagen->getNombreArchivo(),
                'url' => $imagen->getUrl(),
                'miniaturaUrl' => $imagen->getMiniaturaUrl(),
                'tamanoBits' => $imagen->getTamanoBits(),
                'mimeType' => $imagen->getMimeType(),
                'relacionTipo' => $imagen->getRelacionTipo(),
                'relacionId' => $imagen->getRelacionId(),
                'relacionNombre' => $relacionNombre,
                'creadoEn' => $imagen->getCreadoEn(),
            ];
        }

        // Construir estructura completa: Todos los Destinos con sus Alojamiento y Actividades asociados, con imágenes donde correspondan
        $estructura = [];
        $destinos = $this->destinoRepo->findBy(['viaje' => $viaje], ['orden' => 'ASC']);
        $alojamientos = $this->alojamientoRepository->findBy(['viaje' => $viaje]);
        $actividades = $this->actividadRepo->findBy(['viaje' => $viaje]);

        foreach ($destinos as $destino) {
            $destinoData = [
                'tipo' => 'destino',
                'id' => $destino->getId(),
                'nombre' => $destino->getNombre(),
                'imagenes' => [],
                'hijos' => []
            ];

            // Imágenes del destino
            foreach ($imagenesEnriquecidas as $img) {
                if ($img['relacionTipo'] == 'destino' && $img['relacionId'] == $destino->getId()) {
                    $destinoData['imagenes'][] = $img;
                }
            }

            // Alojamiento asociados al destino
            foreach ($alojamientos as $alojamiento) {
                if ($alojamiento->getDestino() && $alojamiento->getDestino()->getId() === $destino->getId()) {
                    $alojamientoData = [
                        'tipo' => 'alojamiento',
                        'id' => $alojamiento->getId(),
                        'nombre' => $alojamiento->getNombre(),
                        'imagenes' => [],
                        'hijos' => []
                    ];

                    // Imágenes del alojamiento
                    foreach ($imagenesEnriquecidas as $img) {
                        if ($img['relacionTipo'] == 'alojamiento' && $img['relacionId'] == $alojamiento->getId()) {
                            $alojamientoData['imagenes'][] = $img;
                        }
                    }

                    $destinoData['hijos'][] = $alojamientoData;
                }
            }

            // Actividades asociadas al destino
            foreach ($actividades as $actividad) {
                if ($actividad->getDestino() && $actividad->getDestino()->getId() === $destino->getId()) {
                    $actividadData = [
                        'tipo' => 'actividad',
                        'id' => $actividad->getId(),
                        'nombre' => $actividad->getTitulo(),
                        'imagenes' => [],
                        'hijos' => []
                    ];

                    // Imágenes de la actividad
                    foreach ($imagenesEnriquecidas as $img) {
                        if ($img['relacionTipo'] == 'actividad' && $img['relacionId'] == $actividad->getId()) {
                            $actividadData['imagenes'][] = $img;
                        }
                    }

                    $destinoData['hijos'][] = $actividadData;
                }
            }

            $estructura[] = $destinoData;
        }

        // Imágenes sin asociar
        $sinAsociar = [];
        foreach ($imagenesEnriquecidas as $img) {
            if (!$img['relacionTipo']) {
                $sinAsociar[] = $img;
            }
        }
        if (!empty($sinAsociar)) {
            $estructura[] = [
                'tipo' => 'sin_asociar',
                'nombre' => 'Imágenes sin asociar',
                'imagenes' => $sinAsociar,
                'hijos' => []
            ];
        }

        $this->logger->info('[AlbumController->listado] Listando imágenes para el viaje', ['viaje' => $viaje->getId()]);
        return $this->render('viajes/album.html.twig', [
            'title' => 'Álbum de ' . $viaje->getTitulo(),
            'viaje' => $viaje,
            'estructura' => $estructura,
            'esAdmin' => $esAdmin
        ]);
    }


    /**
     * Obtener elementos asociados para selección (destinos, actividades, alojamientos)
     * Y asociarlos a las imágenes
     */
    #[Route('/elementos/{tipo}', name: 'viajes_album_elementos', methods: ['GET'])]
    public function obtenerElementos(string $id, string $tipo): JsonResponse {

        $viaje = $this->viajeRepo->find($id);
        if (!$viaje) {
            $this->logger->error('[AlbumController->obtenerElementos] El viaje solicitado no existe.');
            return $this->json(['error' => 'Viaje no encontrado'], 404);
        }

        // Verificar que el usuario es participante
        /** @var Usuario $usuario */
        $usuario = $this->getUser();
        $esParticipante = false;
        foreach ($viaje->getParticipantes() as $p) {
            if ($p->getUsuario()->getId() === $usuario->getId() && $p->getEstadoParticipacion() === 'aceptado') {
                $esParticipante = true;
                break;
            }
        }

        if (!$esParticipante) {
            $this->logger->error('[AlbumController->obtenerElementos] No tienes acceso a este viaje.');
            return $this->json(['error' => 'No tienes acceso a este viaje'], 403);
        }

        $elementos = [];

        // Obtener elementos según el tipo 
        switch ($tipo) {
            case 'destino':
                $this->logger->info('[AlbumController->obtenerElementos] Obteniendo destinos para el viaje', ['viaje' => $viaje->getId()]);
                $destinos = $this->destinoRepo->findBy(['viaje' => $viaje], ['orden' => 'ASC']);
                foreach ($destinos as $destino) {
                    $elementos[] = [
                        'id' => $destino->getId(),
                        'nombre' => $destino->getNombre()
                    ];
                }
                break;

            case 'actividad':
                $this->logger->info('[AlbumController->obtenerElementos] Obteniendo actividades para el viaje', ['viaje' => $viaje->getId()]);
                $actividades = $this->actividadRepo->findBy(['viaje' => $viaje]);
                foreach ($actividades as $actividad) {
                    $elementos[] = [
                        'id' => $actividad->getId(),
                        'nombre' => $actividad->getTitulo()
                    ];
                }
                break;

            case 'alojamiento':
                $this->logger->info('[AlbumController->obtenerElementos] Obteniendo alojamientos para el viaje', ['viaje' => $viaje->getId()]);
                $alojamientos = $this->alojamientoRepository->findBy(['viaje' => $viaje]);
                foreach ($alojamientos as $alojamiento) {
                    $elementos[] = [
                        'id' => $alojamiento->getId(),
                        'nombre' => $alojamiento->getNombre()
                    ];
                }
                break;

            default:
                $this->logger->error('[AlbumController->obtenerElementos] Tipo no válido solicitado: ' . $tipo);
                return $this->json(['error' => 'Tipo no válido'], 400);
        }

        $this->logger->info('[AlbumController->obtenerElementos] Elementos obtenidos con éxito', ['viaje' => $viaje->getId(), 'tipo' => $tipo]);
        return $this->json($elementos);
    }


    /**
     * Subir imágenes al álbum
     */
    #[Route('/subir', name: 'viajes_album_subir', methods: ['POST'])]
    public function subir(string $id, Request $request): Response {

        $viaje = $this->viajeRepo->find($id);
        if (!$viaje) {
            $this->logger->error('[AlbumController->subir] El viaje solicitado no existe.');
            $this->addFlash('error', 'El viaje solicitado no existe.');
            return $this->redirectToRoute('home');
        }

        // Verificar que el usuario es participante
        /** @var Usuario $usuario */
        $usuario = $this->getUser();
        $esParticipante = false;
        foreach ($viaje->getParticipantes() as $p) {
            if ($p->getUsuario()->getId() === $usuario->getId() && $p->getEstadoParticipacion() === 'aceptado') {
                $esParticipante = true;
                break;
            }
        }

        if (!$esParticipante) {
            $this->logger->error('[AlbumController->subir] No tienes permiso para subir imágenes a este viaje.');
            $this->addFlash('error', 'No tienes permiso para subir imágenes a este viaje.');
            return $this->redirectToRoute('viajes_listado');
        }

        /** @var UploadedFile[] $archivos */
        $archivos = $request->files->get('imagenes');

        if (!$archivos) {
            $this->logger->warning('[AlbumController->subir] No se seleccionaron imágenes.');
            $this->addFlash('warning', 'No se seleccionaron imágenes.');
            return $this->redirectToRoute('viajes_album', ['id' => $id]);
        }

        // Obtener datos de asociación (opcional)
        $relacionTipo = $request->request->get('relacion_tipo');
        $relacionId = $request->request->get('relacion_id');

        $subidas = 0;
        $errores = [];

        foreach ($archivos as $archivo) {
            // Validar tipo MIME
            $mimeType = $archivo->getMimeType();
            if (!in_array($mimeType, self::ALLOWED_MIME_TYPES)) {
                $errores[] = $archivo->getClientOriginalName() . ' - Formato no permitido (solo JPG)';
                continue;
            }

            // Validar tamaño
            $fileSize = $archivo->getSize();
            if ($fileSize > self::MAX_FILE_SIZE) {
                $errores[] = $archivo->getClientOriginalName() . ' - Tamaño máximo 10 MB';
                continue;
            }

            // Subir imagen usando el servicio
            $resultadoSubida = $this->subirImagenService->uploadAlbumImage($archivo, $viaje->getId());

            if ($resultadoSubida === null) {
                $errores[] = $archivo->getClientOriginalName() . ' - Error al subir la imagen';
                continue;
            }

            // Crear entidad Imagen
            $imagen = new Imagen();
            $imagen->setViaje($viaje);
            $imagen->setSubidoPor($usuario);
            $imagen->setNombreArchivo($archivo->getClientOriginalName());
            $imagen->setUrl($resultadoSubida['url']);
            $imagen->setMiniaturaUrl(null); // Sin miniaturas por ahora
            $imagen->setTamanoBits($fileSize);
            $imagen->setMimeType($mimeType);

            // Guardar asociación si existe
            if ($relacionTipo && $relacionId) {
                $imagen->setRelacionTipo($relacionTipo);
                $imagen->setRelacionId($relacionId);
            }

            $this->em->persist($imagen);
            $subidas++;
        }

        $this->em->flush();

        // Mensajes de feedback
        if ($subidas > 0) {
            $this->logger->info('[AlbumController->subir] Se subieron ' . $subidas . ' imagen(es) correctamente.');
            $this->addFlash('success', "Se subieron {$subidas} imagen(es) correctamente.");
        }

        if (count($errores) > 0) {
            foreach ($errores as $error) {
                $this->logger->warning('[AlbumController->subir] ' . $error);
                $this->addFlash('warning', $error);
            }
        }

        $this->logger->info('[AlbumController->subir] Proceso de subida finalizado', ['id' => $id]);
        return $this->redirectToRoute('viajes_album', ['id' => $id]);
    }


    /**
     * Eliminar una imagen del álbum
     */
    #[Route('/eliminar/{imagenId}', name: 'viajes_album_eliminar', methods: ['POST'])]
    public function eliminar(string $id, string $imagenId): Response {

        $viaje = $this->viajeRepo->find($id);
        $imagen = $this->imagenRepo->find($imagenId);

        if (!$viaje || !$imagen || $imagen->getViaje()->getId() !== $viaje->getId()) {
            $this->logger->error('[AlbumController->eliminar] La imagen solicitada no existe o no pertenece a este viaje.');
            $this->addFlash('error', 'La imagen solicitada no existe o no pertenece a este viaje.');
            return $this->redirectToRoute('home');
        }

        /** @var Usuario $usuario */
        $usuario = $this->getUser();

        // Solo el subidor o un admin puede eliminar
        $puedeEliminar = false;
        if ($imagen->getSubidoPor()->getId() === $usuario->getId()) {
            $puedeEliminar = true;
        } else {
            foreach ($viaje->getParticipantes() as $p) {
                if ($p->getUsuario()->getId() === $usuario->getId() && $p->getEsAdmin()) {
                    $puedeEliminar = true;
                    break;
                }
            }
        }

        if (!$puedeEliminar) {
            $this->logger->error('[AlbumController->eliminar] No tienes permiso para eliminar esta imagen.');
            $this->addFlash('error', 'No tienes permiso para eliminar esta imagen.');
            return $this->redirectToRoute('viajes_album', ['id' => $id]);
        }

        // Eliminar archivo físico y miniatura
        $rutaArchivo = $this->getParameter('kernel.project_dir') . '/public' . $imagen->getUrl();
        if (file_exists($rutaArchivo)) {
            unlink($rutaArchivo);
        }

        if ($imagen->getMiniaturaUrl()) {
            $rutaMiniatura = $this->getParameter('kernel.project_dir') . '/public' . $imagen->getMiniaturaUrl();
            if (file_exists($rutaMiniatura)) {
                unlink($rutaMiniatura);
            }
        }

        // Eliminar entidad
        $this->em->remove($imagen);
        $this->em->flush();

        $this->logger->info('[AlbumController->eliminar] Imagen eliminada correctamente.');
        $this->addFlash('success', 'Imagen eliminada correctamente.');
        return $this->redirectToRoute('viajes_album', ['id' => $id]);
    }
}
