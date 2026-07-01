<?php

namespace App\Controllers;

use App\Models\Actividad;
use App\Views\JsonView;

/**
 * ActividadController
 * Expone la maestra UNSPSC para que Vue.js cargue el select
 * de actividades de forma dinámica mediante Axios.
 *
 * Rutas:
 *   GET /actividad/index          → Lista todas las actividades
 *   GET /actividad/buscar?q=...   → Búsqueda por producto o clase
 */
class ActividadController
{
    /**
     * Devuelve el listado completo de actividades.
     * Soporta búsqueda opcional por query param `q`.
     */
    public function index(?string $param = null): void
    {
        $busqueda = trim($_GET['q'] ?? '');

        $query = Actividad::orderBy('segmento')->orderBy('familia')->orderBy('clase')->orderBy('producto');

        if ($busqueda !== '') {
            $like = "%{$busqueda}%";
            $query->where(function ($q) use ($like) {
                $q->where('producto', 'LIKE', $like)
                  ->orWhere('clase', 'LIKE', $like)
                  ->orWhere('familia', 'LIKE', $like)
                  ->orWhere('segmento', 'LIKE', $like)
                  ->orWhere('codigo_producto', 'LIKE', $like);
            });
        }

        // Límite para no sobrecargar el select: el frontend puede paginar si lo requiere
        $actividades = $query->limit(492023)->get([
            'id',
            'codigo_producto',
            'producto',
            'clase',
            'familia',
            'segmento',
        ]);

        JsonView::render($actividades);
    }
}
