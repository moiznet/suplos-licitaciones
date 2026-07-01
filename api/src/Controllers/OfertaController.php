<?php

namespace App\Controllers;

use App\Models\Oferta;
use App\Models\OfertaDocumento;
use App\Views\JsonView;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/**
 * OfertaController
 * Controlador MVC responsable de la lógica de negocio
 * del módulo de licitaciones (ofertas).
 *
 * Rutas disponibles:
 *   GET    /oferta/index          → Listado con filtros y paginación
 *   POST   /oferta/store          → Crear nueva oferta
 *   GET    /oferta/show/{id}      → Detalle de oferta + documentos
 *   POST   /oferta/update         → Editar oferta + cargar documentos
 *   GET    /oferta/excel          → Exportar listado a Excel
 */
class OfertaController
{
    // ----------------------------------------------------------
    // GET /oferta/index
    // ----------------------------------------------------------

    /**
     * Lista todas las ofertas con filtros opcionales y paginación.
     * Parámetros GET: search, page, per_page
     */
    public function index(?string $param = null): void
    {
        $search  = trim($_GET['search']  ?? '');
        $page    = max(1, (int)($_GET['page']     ?? 1));
        $perPage = max(1, (int)($_GET['per_page'] ?? 10));

        $query = Oferta::with('actividad')
            ->orderBy('creado_en', 'DESC');

        // Filtro por consecutivo, objeto o descripción
        if ($search !== '') {
            $like = "%{$search}%";
            $query->where(function ($q) use ($like) {
                $q->where('consecutivo', 'LIKE', $like)
                  ->orWhere('objeto',     'LIKE', $like)
                  ->orWhere('descripcion','LIKE', $like);
            });
        }

        $resultado = $query->paginate($perPage, ['*'], 'page', $page);

        JsonView::render($resultado);
    }

    // ----------------------------------------------------------
    // POST /oferta/store
    // ----------------------------------------------------------

    /**
     * Crea una nueva oferta.
     * Body: JSON con los campos de información básica y cronograma.
     */
    public function store(?string $param = null): void
    {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!$data) {
            JsonView::render(['status' => 'error', 'message' => 'Cuerpo de petición inválido.'], 400);
        }

        // Validar campos obligatorios y límites
        $errores = $this->validarCamposBase($data);
        if (!empty($errores)) {
            JsonView::render(['status' => 'error', 'errors' => $errores], 422);
        }

        // Validación cruzada fecha/hora
        $errorCronograma = $this->validarCronograma(
            $data['fecha_inicio'], $data['hora_inicio'],
            $data['fecha_cierre'], $data['hora_cierre']
        );
        if ($errorCronograma) {
            JsonView::render(['status' => 'error', 'message' => $errorCronograma], 422);
        }

        try {
            $ultimoId = Oferta::max('id') ?? 0;
            $siguiente = $ultimoId + 1;
            $consecutivo = sprintf('PO-%04d-%s', $siguiente, date('y'));

            $oferta = Oferta::create([
                'consecutivo' => $consecutivo,
                'objeto'       => trim($data['objeto']),
                'descripcion'  => trim($data['descripcion']),
                'moneda'       => $data['moneda'],
                'presupuesto'  => (float) $data['presupuesto'],
                'actividad_id' => (int)   $data['actividad_id'],
                'fecha_inicio' => $data['fecha_inicio'],
                'hora_inicio'  => $data['hora_inicio'],
                'fecha_cierre' => $data['fecha_cierre'],
                'hora_cierre'  => $data['hora_cierre'],
                'estado'       => 'Activo',
            ]);

            JsonView::render([
                'status'      => 'success',
                'message'     => 'Oferta creada correctamente.',
                'consecutivo' => $oferta->consecutivo,
                'id'          => $oferta->id,
            ], 201);

        } catch (\Exception $e) {
            JsonView::render(['status' => 'error', 'message' => 'Error interno: ' . $e->getMessage()], 500);
        }
    }

    // ----------------------------------------------------------
    // GET /oferta/show/{id}
    // ----------------------------------------------------------

    /**
     * Devuelve el detalle de una oferta incluyendo actividad y documentos.
     */
    public function show(?string $id = null): void
    {
        if (!$id || !is_numeric($id)) {
            JsonView::render(['status' => 'error', 'message' => 'ID inválido.'], 400);
        }

        $oferta = Oferta::with(['actividad', 'documentos'])->find((int) $id);

        if (!$oferta) {
            JsonView::render(['status' => 'error', 'message' => 'Oferta no encontrada.'], 404);
        }

        JsonView::render($oferta);
    }

    // ----------------------------------------------------------
    // POST /oferta/update
    // ----------------------------------------------------------

    /**
     * Edita una oferta existente y opcionalmente carga un documento.
     * Usa multipart/form-data para soportar la carga de archivos.
     * Los campos de texto llegan en $_POST y el archivo en $_FILES.
     */
    public function update(?string $param = null): void
    {
        $id = $_POST['id'] ?? null;

        if (!$id || !is_numeric($id)) {
            JsonView::render(['status' => 'error', 'message' => 'ID inválido.'], 400);
        }

        $oferta = Oferta::find((int) $id);
        if (!$oferta) {
            JsonView::render(['status' => 'error', 'message' => 'Oferta no encontrada.'], 404);
        }

        // Validar campos base (viene de $_POST en multipart)
        $errores = $this->validarCamposBase($_POST);
        if (!empty($errores)) {
            JsonView::render(['status' => 'error', 'errors' => $errores], 422);
        }

        // Validación cruzada cronograma
        $errorCronograma = $this->validarCronograma(
            $_POST['fecha_inicio'], $_POST['hora_inicio'],
            $_POST['fecha_cierre'], $_POST['hora_cierre']
        );
        if ($errorCronograma) {
            JsonView::render(['status' => 'error', 'message' => $errorCronograma], 422);
        }

        // Contar documentos existentes
        $totalDocs = OfertaDocumento::where('licitacion_id', $oferta->id)->count();
        $hayArchivoNuevo = isset($_FILES['archivo']) && $_FILES['archivo']['error'] === UPLOAD_ERR_OK;

        // Regla: en edición debe existir al menos 1 documento
        if ($totalDocs === 0 && !$hayArchivoNuevo) {
            JsonView::render([
                'status'  => 'error',
                'message' => 'Debe cargar al menos 1 documento para guardar la edición.',
            ], 422);
        }

        // Procesar archivo si se envió uno
        if ($hayArchivoNuevo) {
            $errorArchivo = $this->procesarArchivo($_FILES['archivo'], $oferta->id, $_POST);
            if ($errorArchivo) {
                JsonView::render(['status' => 'error', 'message' => $errorArchivo], 422);
            }
        }

        // Actualizar oferta
        $oferta->update([
            'objeto'       => trim($_POST['objeto']),
            'descripcion'  => trim($_POST['descripcion']),
            'moneda'       => $_POST['moneda'],
            'presupuesto'  => (float) $_POST['presupuesto'],
            'actividad_id' => (int)   $_POST['actividad_id'],
            'fecha_inicio' => $_POST['fecha_inicio'],
            'hora_inicio'  => $_POST['hora_inicio'],
            'fecha_cierre' => $_POST['fecha_cierre'],
            'hora_cierre'  => $_POST['hora_cierre'],
        ]);

        JsonView::render(['status' => 'success', 'message' => 'Oferta actualizada correctamente.']);
    }

    // ----------------------------------------------------------
    // GET /oferta/excel
    // ----------------------------------------------------------

    /**
     * Genera y descarga un reporte Excel con el listado completo
     * (sin paginación, aplica los mismos filtros que index).
     */
    public function excel(?string $param = null): void
    {
        $search = trim($_GET['search'] ?? '');

        $query = Oferta::with('actividad')->orderBy('creado_en', 'DESC');

        if ($search !== '') {
            $like = "%{$search}%";
            $query->where(function ($q) use ($like) {
                $q->where('consecutivo', 'LIKE', $like)
                  ->orWhere('objeto',     'LIKE', $like)
                  ->orWhere('descripcion','LIKE', $like);
            });
        }

        $ofertas = $query->get();

        // Construir el Excel con PhpSpreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Licitaciones');

        // Cabeceras
        $headers = ['Consecutivo', 'Objeto', 'Descripción', 'Fecha Inicio', 'Fecha Cierre', 'Estado', 'Presupuesto', 'Moneda'];
        foreach ($headers as $col => $titulo) {
            $colIndex = $col + 1;
            $cell = Coordinate::stringFromColumnIndex($colIndex) . '1';
            $sheet->setCellValue($cell, $titulo);
        }

        // Datos
        foreach ($ofertas as $row => $o) {
            $fila = $row + 2;
            $sheet->setCellValue(Coordinate::stringFromColumnIndex(1) . $fila, $o->consecutivo);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex(2) . $fila, $o->objeto);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex(3) . $fila, $o->descripcion);

            $inicioCell = Coordinate::stringFromColumnIndex(4) . $fila;
            $cierreCell = Coordinate::stringFromColumnIndex(5) . $fila;

            $sheet->setCellValue($inicioCell, Date::stringToExcel($o->fecha_inicio));
            $sheet->getStyle($inicioCell)
                  ->getNumberFormat()
                  ->setFormatCode('yyyy-mm-dd');

            $sheet->setCellValue($cierreCell, Date::stringToExcel($o->fecha_cierre));
            $sheet->getStyle($cierreCell)
                  ->getNumberFormat()
                  ->setFormatCode('yyyy-mm-dd');

            $sheet->setCellValue(Coordinate::stringFromColumnIndex(6) . $fila, $o->estado);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex(7) . $fila, $o->presupuesto);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex(8) . $fila, $o->moneda);
        }

        // Guardar en archivo temporal y enviarlo
        $tmpFile = sys_get_temp_dir() . '/licitaciones_' . date('Ymd_His') . '.xlsx';
        $writer  = new Xlsx($spreadsheet);
        $writer->save($tmpFile);

        JsonView::download($tmpFile, 'licitaciones_' . date('Ymd') . '.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    // ----------------------------------------------------------
    // Métodos privados de soporte
    // ----------------------------------------------------------

    /**
     * Valida los campos base comunes a creación y edición.
     * Retorna array de errores (vacío si todo está bien).
     */
    private function validarCamposBase(array $data): array
    {
        $errores = [];

        // Objeto
        $objeto = trim($data['objeto'] ?? '');
        if ($objeto === '') {
            $errores[] = 'El campo Objeto es obligatorio.';
        } elseif (strlen($objeto) > 150) {
            $errores[] = 'El Objeto no puede superar 150 caracteres.';
        }

        // Descripción
        $descripcion = trim($data['descripcion'] ?? '');
        if ($descripcion === '') {
            $errores[] = 'La Descripción es obligatoria.';
        } elseif (strlen($descripcion) > 400) {
            $errores[] = 'La Descripción no puede superar 400 caracteres.';
        }

        // Moneda
        if (!in_array($data['moneda'] ?? '', ['COP', 'USD', 'EUR'], true)) {
            $errores[] = 'La Moneda debe ser COP, USD o EUR.';
        }

        // Presupuesto
        $presupuesto = $data['presupuesto'] ?? '';
        if ($presupuesto === '' || !is_numeric($presupuesto) || (float)$presupuesto <= 0) {
            $errores[] = 'El Presupuesto debe ser un número mayor a 0.';
        } elseif (preg_match('/\.\d{3,}/', (string)$presupuesto)) {
            $errores[] = 'El Presupuesto admite máximo 2 decimales.';
        }

        // Actividad
        if (empty($data['actividad_id']) || !is_numeric($data['actividad_id'])) {
            $errores[] = 'Debe seleccionar una Actividad válida.';
        }

        // Fechas y horas
        foreach (['fecha_inicio', 'hora_inicio', 'fecha_cierre', 'hora_cierre'] as $campo) {
            if (empty($data[$campo])) {
                $errores[] = "El campo {$campo} es obligatorio.";
            }
        }

        // Formato fecha
        foreach (['fecha_inicio', 'fecha_cierre'] as $campo) {
            if (!empty($data[$campo]) && !\DateTime::createFromFormat('Y-m-d', $data[$campo])) {
                $errores[] = "El campo {$campo} debe tener formato YYYY-MM-DD.";
            }
        }

        // Formato hora
        foreach (['hora_inicio', 'hora_cierre'] as $campo) {
            if (!empty($data[$campo]) && !\DateTime::createFromFormat('H:i', $data[$campo])) {
                $errores[] = "El campo {$campo} debe tener formato HH:mm.";
            }
        }

        return $errores;
    }

    /**
     * Valida que la fecha/hora de inicio sea estrictamente menor a la de cierre.
     * Retorna mensaje de error o null si es válido.
     */
    private function validarCronograma(string $fi, string $hi, string $fc, string $hc): ?string
    {
        $inicio  = strtotime("{$fi} {$hi}");
        $cierre  = strtotime("{$fc} {$hc}");

        if ($inicio === false || $cierre === false) {
            return 'Formato de fecha u hora inválido.';
        }

        if ($inicio >= $cierre) {
            return 'La fecha y hora de inicio deben ser menores a la fecha y hora de cierre.';
        }

        return null;
    }

    /**
     * Procesa, valida y mueve el archivo subido.
     * Crea el registro en ofertas_documentos.
     * Retorna mensaje de error o null si fue exitoso.
     */
    private function procesarArchivo(array $file, int $ofertaId, array $post): ?string
    {
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($extension, ['pdf', 'zip'], true)) {
            return 'Solo se permiten archivos PDF o ZIP.';
        }

        // Título y descripción del documento son obligatorios
        $titulo      = trim($post['doc_titulo']      ?? '');
        $descripcion = trim($post['doc_descripcion'] ?? '');

        if ($titulo === '') {
            return 'El título del documento es obligatorio.';
        }
        if (strlen($titulo) > 100) {
            return 'El título del documento no puede superar 100 caracteres.';
        }
        if ($descripcion === '') {
            return 'La descripción del documento es obligatoria.';
        }
        if (strlen($descripcion) > 200) {
            return 'La descripción del documento no puede superar 200 caracteres.';
        }

        // Directorio de destino (relativo a la raíz de la API)
        $uploadDir = __DIR__ . '/../../public/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Nombre único para evitar colisiones
        $nuevoNombre = uniqid('doc_', true) . '.' . $extension;
        $destino     = $uploadDir . $nuevoNombre;

        if (!move_uploaded_file($file['tmp_name'], $destino)) {
            return 'Error al guardar el archivo en el servidor.';
        }

        // Registrar en BD
        OfertaDocumento::create([
            'licitacion_id' => $ofertaId,
            'titulo'        => $titulo,
            'descripcion'   => $descripcion,
            'archivo'       => 'public/uploads/' . $nuevoNombre,
        ]);

        return null;
    }
}
