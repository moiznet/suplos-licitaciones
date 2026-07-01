<?php

/**
 * Front Controller - Punto de entrada único de la API.
 * Todas las peticiones pasan por aquí gracias al .htaccess.
 *
 * Estructura de URL: /{controlador}/{metodo}/{param?}
 * Ejemplos:
 *   GET  /oferta/index
 *   POST /oferta/store
 *   GET  /oferta/show/5
 *   GET  /actividad/index?q=software
 */

declare(strict_types=1);

// Mostrar errores en desarrollo para diagnosticar fallos internos.
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/error.log');

// Autoloader de Composer (PSR-4) + dependencias
require_once __DIR__ . '/vendor/autoload.php';

// Arrancar Eloquent ORM
\App\Config\Database::boot();

// Parsear la URL limpia que envió el .htaccess o el servidor integrado de PHP
$rawUrl = '';

if (!empty($_GET['url'])) {
    $rawUrl = trim((string)$_GET['url'], '/');
} else {
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    $path = parse_url($requestUri, PHP_URL_PATH) ?? '';

    if ($path !== '' && $path !== '/') {
        $path = str_replace('\\', '/', $path);

        if (strpos($path, '/index.php') === 0) {
            $path = substr($path, strlen('/index.php'));
        }

        $rawUrl = trim($path, '/');
    }
}

$segmentos = $rawUrl !== '' ? explode('/', $rawUrl) : [];

// Valores por defecto
$controladorSlug = $segmentos[0] ?? 'oferta';
$metodo          = $segmentos[1] ?? 'index';
$param           = $segmentos[2] ?? null;

// Construir nombre de clase con namespace
$claseControlador = 'App\\Controllers\\' . ucfirst(strtolower($controladorSlug)) . 'Controller';

// Verificar existencia de controlador y método
if (!class_exists($claseControlador)) {
    \App\Views\JsonView::render(
        ['status' => 'error', 'message' => "Controlador '{$controladorSlug}' no encontrado."],
        404
    );
}

$controlador = new $claseControlador();

if (!method_exists($controlador, $metodo)) {
    \App\Views\JsonView::render(
        ['status' => 'error', 'message' => "Método '{$metodo}' no encontrado en '{$controladorSlug}'."],
        404
    );
}

// Invocar el método pasando el parámetro opcional (ej: ID)
$controlador->$metodo($param);
