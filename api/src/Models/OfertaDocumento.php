<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * OfertaDocumento
 * Modelo Eloquent para los documentos adjuntos de una oferta.
 * Solo tiene created_at (creado_en), sin updated_at.
 */
class OfertaDocumento extends Model
{
    protected $table      = 'ofertas_documentos';
    protected $primaryKey = 'id';

    // Solo tiene creado_en, no actualizado_en
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = null;

    protected $fillable = [
        'licitacion_id',
        'titulo',
        'descripcion',
        'archivo',
    ];

    // -----------------------------------------------------------
    // Relaciones
    // -----------------------------------------------------------

    /**
     * Un documento pertenece a una oferta.
     */
    public function oferta()
    {
        return $this->belongsTo(Oferta::class, 'licitacion_id');
    }
}
