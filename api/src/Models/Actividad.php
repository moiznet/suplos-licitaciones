<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Actividad
 * Modelo Eloquent para la maestra UNSPSC de bienes y servicios.
 * Sin timestamps (la tabla no tiene created_at / updated_at).
 */
class Actividad extends Model
{
    protected $table      = 'actividades';
    protected $primaryKey = 'id';
    public    $timestamps = false;

    protected $fillable = [
        'codigo_segmento',
        'segmento',
        'codigo_familia',
        'familia',
        'codigo_clase',
        'clase',
        'codigo_producto',
        'producto',
    ];

    // -----------------------------------------------------------
    // Relaciones
    // -----------------------------------------------------------

    /**
     * Una actividad puede estar asociada a muchas ofertas.
     */
    public function ofertas()
    {
        return $this->hasMany(Oferta::class, 'actividad_id');
    }
}
