<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Oferta
 * Modelo Eloquent que representa la tabla `ofertas`.
 * Genera automáticamente el consecutivo en formato PO-0001-26
 * mediante el hook `creating` del ciclo de vida de Eloquent.
 */
class Oferta extends Model
{
    protected $table      = 'ofertas';
    protected $primaryKey = 'id';

    // Mapeo de timestamps a columnas personalizadas de la BD
    const CREATED_AT  = 'creado_en';
    const UPDATED_AT  = 'actualizado_en';

    /**
     * Campos permitidos para asignación masiva.
     * El consecutivo NO está aquí: lo genera el hook automáticamente.
     */
    protected $fillable = [
        'consecutivo',
        'objeto',
        'descripcion',
        'moneda',
        'presupuesto',
        'actividad_id',
        'fecha_inicio',
        'hora_inicio',
        'fecha_cierre',
        'hora_cierre',
        'estado',
    ];

    // -----------------------------------------------------------
    // Hooks del ciclo de vida
    // -----------------------------------------------------------

    /**
     * Boot: registra los event listeners del modelo.
     */
    protected static function boot(): void
    {
        parent::boot();

        /**
         * Antes de insertar un registro, genera el consecutivo automático.
         * Formato: PO-{4 dígitos con ceros a la izquierda}-{año en 2 dígitos}
         * Ejemplo: PO-0001-26
         */
        static::creating(function (Oferta $oferta) {
            // Obtener el último ID insertado y formar el consecutivo.
            // Se evita lockForUpdate porque en este entorno no hay transacción explícita.
            $ultimo = static::max('id') ?? 0;
            $siguiente = $ultimo + 1;

            $oferta->consecutivo = sprintf(
                'PO-%04d-%s',
                $siguiente,
                date('y') // 2 dígitos del año actual
            );

            error_log('[DEBUG] Oferta::creating hook fired, consecutivo=' . $oferta->consecutivo);
        });
    }

    // -----------------------------------------------------------
    // Relaciones
    // -----------------------------------------------------------

    /**
     * Una oferta tiene muchos documentos adjuntos.
     */
    public function documentos()
    {
        return $this->hasMany(OfertaDocumento::class, 'licitacion_id');
    }

    /**
     * Una oferta pertenece a una actividad UNSPSC.
     */
    public function actividad()
    {
        return $this->belongsTo(Actividad::class, 'actividad_id');
    }
}
