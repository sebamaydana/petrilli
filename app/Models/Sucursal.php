<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sucursal extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'sucursales';

    protected $fillable = [
        'nombre',
        'direccion',
        'telefono',
        'correo',
        'color',
        'activo',
        'orden',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'orden' => 'integer',
    ];

    protected $attributes = [
        'activo' => true,
        'orden' => 0,
    ];

    public function turnos()
    {
        return $this->hasMany(Turno::class);
    }

    public function opiniones()
    {
        return $this->hasMany(Opinion::class);
    }

    public function scopeActivas($query)
    {
        return $query->where('activo', true)->orderBy('orden')->orderBy('nombre');
    }

    public function tieneTurnosFuturosPendientesOConfirmados(): bool
    {
        return $this->turnos()
            ->where('inicio', '>', now())
            ->whereIn('estado', ['pendiente', 'confirmado'])
            ->exists();
    }
}
