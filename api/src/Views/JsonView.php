<?php

namespace App\Views;

/**
 * JsonView
 * Capa Vista del MVC en contexto API REST.
 * Responsabilidad: formatear la respuesta HTTP como JSON
 * con las cabeceras CORS y el código de estado correcto.
 */
class JsonView
{
    /**
     * Envía una respuesta JSON al cliente.
     *
     * @param mixed $data       Datos a serializar (array, objeto Eloquent, etc.)
     * @param int   $statusCode Código HTTP (200, 201, 400, 404, 500…)
     */
    public static function render($data, int $statusCode = 200): void
    {
        // Cabeceras CORS: permite que el frontend en otro puerto consuma la API
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Content-Type: application/json; charset=UTF-8');

        // Respuesta inmediata a peticiones preflight OPTIONS del navegador
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }

        http_response_code($statusCode);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Envía un archivo binario como descarga (para el reporte Excel).
     *
     * @param string $filePath  Ruta absoluta al archivo temporal
     * @param string $fileName  Nombre que verá el usuario al descargar
     * @param string $mimeType  MIME type del archivo
     */
    public static function download(string $filePath, string $fileName, string $mimeType): void
    {
        header('Access-Control-Allow-Origin: *');
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-cache, no-store, must-revalidate');
        readfile($filePath);
        @unlink($filePath); // Eliminar archivo temporal después de enviarlo
        exit;
    }
}
