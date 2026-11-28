<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpinionCalificacion extends Model
{
    protected $table = 'opinion_calificaciones';

    protected $fillable = [
        'opinion_id',
        'opinion_criterio_id',
        'criterio_nombre',
        'puntaje',
    ];

    protected $casts = [
        'puntaje' => 'integer',
    ];

    public function opinion()
    {
        return $this->belongsTo(Opinion::class);
    }

    public function criterio()
    {
        return $this->belongsTo(OpinionCriterio::class, 'opinion_criterio_id')->withTrashed();
    }
}
