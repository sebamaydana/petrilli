<?php

namespace App\Models;

use App\Enums\EstadoOpinion;
use App\Enums\Satisfaccion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Opinion extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'opiniones';

    protected $fillable = [
        'sucursal_id',
        'satisfaccion',
        'nombre',
        'apellido',
        'telefono',
        'correo',
        'resena',
        'estado',
        'nota_interna',
        'gestionada_por',
        'gestionada_at',
    ];

    protected $casts = [
        'satisfaccion' => Satisfaccion::class,
        'estado' => EstadoOpinion::class,
        'gestionada_at' => 'datetime',
    ];

    protected $hidden = [
        'ip',
        'user_agent',
    ];

    protected $appends = [
        'nombre_completo',
        'promedio_estrellas',
    ];

    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class)->withTrashed();
    }

    public function calificaciones()
    {
        return $this->hasMany(OpinionCalificacion::class);
    }

    public function gestor()
    {
        return $this->belongsTo(User::class, 'gestionada_por');
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim(implode(' ', array_filter([$this->nombre, $this->apellido])));
    }

    public function getPromedioEstrellasAttribute(): ?float
    {
        $calificaciones = $this->calificaciones;

        if ($calificaciones->isEmpty()) {
            return null;
        }

        return round((float) $calificaciones->avg('puntaje'), 1);
    }
}
