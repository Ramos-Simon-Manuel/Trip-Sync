<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

use Psr\Log\LoggerInterface;

use DOMDocument;
use DOMXPath;

final class DocLegalController extends AbstractController {
    
    public function __construct(
        private LoggerInterface $logger
    ) {
    }

    /**
     * Ruta para cargar documentos legales vía AJAX en modal
     * Carga los archivos HTML desde public/legal/html/
     */
    #[Route('/doc/legal/{doc}', name: 'app_doc_legal_show', methods: ['GET'])]
    public function show(string $doc): Response {

        $this->logger->info('[DocLegalController->show] Accediendo al documento legal: ' . $doc);

        // Lista de documentos permitidos para seguridad
        $ficherosPermitidos = [
            'terminos-condiciones-trip_sync' => 'public/legal/html/terminos-condiciones-trip_sync.html',
            'politica-privacidad-trip_sync' => 'public/legal/html/politica-privacidad-trip_sync.html',
            'politica-cookies-trip_sync' => 'public/legal/html/politica-cookies-trip_sync.html',
            'conocenos' => 'public/legal/html/conocenos.html',
        ];

        // Verificar que el documento solicitado está en la lista permitida
        if (!array_key_exists($doc, $ficherosPermitidos)) {
            $this->logger->warning('[DocLegalController->show] Documento no permitido: ' . $doc);
            return new Response(
                json_encode(['error' => 'Documento no encontrado']), 
                404, 
                ['Content-Type' => 'application/json']
            );
        }

        // Construir la ruta completa del archivo
        $filePath = $this->getParameter('kernel.project_dir') . '/' . $ficherosPermitidos[$doc];

        // Verificar que el archivo existe
        if (!file_exists($filePath)) {
            $this->logger->error('[DocLegalController->show] Archivo no encontrado en el sistema: ' . $filePath);
            return new Response(
                json_encode(['error' => 'Archivo no encontrado en el servidor']), 
                404, 
                ['Content-Type' => 'application/json']
            );
        }

        try {
            // Leer el contenido del archivo HTML
            $content = file_get_contents($filePath);
            
            if ($content === false) {
                throw new \Exception('No se pudo leer el archivo');
            }

            // Parsear el HTML y extraer solo el contenido del div container
            $dom = new DOMDocument();
            $dom->loadHTML($content, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            $xpath = new DOMXPath($dom);
            $containerDiv = $xpath->query("//div[contains(@class, 'container')]")->item(0);

            // Si se encuentra el div container, usar su contenido
            if ($containerDiv) {
                $this->logger->info('[DocLegalController->show] Contenido del documento legal extraído correctamente: ' . $doc);
                $htmlContent = $dom->saveHTML($containerDiv);
            } else {
                // Si no encuentra el div container, usar todo el body
                $bodyDiv = $xpath->query("//body")->item(0);
                if ($bodyDiv) {
                    $htmlContent = '';
                    foreach ($bodyDiv->childNodes as $child) {
                        $htmlContent .= $dom->saveHTML($child);
                    }
                } else {
                    $htmlContent = $content; // Fallback completo
                }
                $this->logger->info('[DocLegalController->show] Usando contenido completo como fallback: ' . $doc);
            }

            // Retornar solo el HTML limpio para que JavaScript lo procese
            return new Response($htmlContent, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0'
            ]);

        } catch (\Exception $e) {
            $this->logger->error('[DocLegalController->show] Error procesando documento: ' . $e->getMessage());
            return new Response(
                json_encode(['error' => 'Error procesando el documento: ' . $e->getMessage()]), 
                500, 
                ['Content-Type' => 'application/json']
            );
        }
    }
}
