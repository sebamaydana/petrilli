<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Turno extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'turnos';

    protected $fillable = [
        'sucursal_id',
        'inicio',
        'fin',
        'titulo',
        'nombre',
        'celular',
        'correo',
        'dni',
        'estado',
        'comentario',
    ];

    protected $casts = [
        'inicio' => 'datetime',
        'fin' => 'datetime',
    ];

    protected $attributes = [
        'estado' => 'libre',
    ];

    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class);
    }

    public static function existeSuperposicion(int $sucursalId, Carbon $inicio, Carbon $fin, ?int $ignorarId = null): bool
    {
        return static::query()
            ->where('sucursal_id', $sucursalId)
            ->where('estado', '!=', 'cancelado')
            ->when($ignorarId !== null, fn ($query) => $query->whereKeyNot($ignorarId))
            ->where('inicio', '<', $fin)
            ->where('fin', '>', $inicio)
            ->exists();
    }
}


