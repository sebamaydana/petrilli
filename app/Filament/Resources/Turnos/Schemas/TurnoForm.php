<?php

namespace App\Filament\Resources\Turnos\Schemas;

use App\Models\Sucursal;
use App\Models\Turno;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
// Note: typehinting closures with callable for get/set for compatibility
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

class TurnoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->schema([
                static::campoSucursal(),
                // Fecha + horas (UI) -> se combinan en los campos reales 'inicio' y 'fin'
                DatePicker::make('fecha')
                    ->label('Fecha')
                    ->required()
                    ->minDate(now())
                    ->reactive()
                    ->formatStateUsing(function ($state, callable $get) {
                        $inicio = $get('inicio');

                        return $inicio ? Carbon::parse($inicio)->toDateString() : $state;
                    })
                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                        $horaInicio = $get('hora_inicio');
                        $horaFin = $get('hora_fin');
                        if ($state && $horaInicio) {
                            $set('inicio', Carbon::parse("{$state} {$horaInicio}")->toDateTimeString());
                        }
                        if ($state && $horaFin) {
                            $set('fin', Carbon::parse("{$state} {$horaFin}")->toDateTimeString());
                        }
                    }),
                TimePicker::make('hora_inicio')
                    ->label('Hora inicio')
                    ->required()
                    ->seconds(false)
                    ->reactive()
                    ->formatStateUsing(function ($state, callable $get) {
                        $inicio = $get('inicio');

                        return $inicio ? Carbon::parse($inicio)->format('H:i') : $state;
                    })
                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                        // Si no hay hora_fin aún, copiarla desde hora_inicio
                        if (blank($get('hora_fin')) && filled($state)) {
                            $set('hora_fin', $state);
                        }
                        $fecha = $get('fecha');
                        if ($fecha && $state) {
                            $set('inicio', Carbon::parse("{$fecha} {$state}")->toDateTimeString());
                        }
                    }),
                TimePicker::make('hora_fin')
                    ->label('Hora fin')
                    ->required()
                    ->seconds(false)
                    ->reactive()
                    ->rule(static::reglaSinSuperposicion())
                    ->formatStateUsing(function ($state, callable $get) {
                        $fin = $get('fin');

                        return $fin ? Carbon::parse($fin)->format('H:i') : $state;
                    })
                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                        $fecha = $get('fecha');
                        if ($fecha && $state) {
                            $set('fin', Carbon::parse("{$fecha} {$state}")->toDateTimeString());
                        }
                    }),
                // Campos reales que se guardan en la base de datos
                Hidden::make('inicio'),
                Hidden::make('fin'),
                TextInput::make('titulo')->label('Título')->required()->maxLength(255),
                TextInput::make('nombre')->label('Nombre')->maxLength(255),
                TextInput::make('celular')->label('Celular')->tel()->maxLength(50),
                TextInput::make('correo')->label('Correo')->email()->maxLength(255),
                TextInput::make('dni')->label('DNI')->maxLength(50),
                Select::make('estado')->label('Estado')->options([
                    'libre' => 'Libre',
                    'pendiente' => 'Pendiente',
                    'confirmado' => 'Confirmado',
                    'cancelado' => 'Cancelado',
                ])->default('libre'),
                Textarea::make('comentario')->label('Comentario')->rows(3)->columnSpanFull(),
            ]);
    }

    public static function campoSucursal(): Select
    {
        return Select::make('sucursal_id')
            ->label('Sucursal')
            ->relationship('sucursal', 'nombre', fn ($query) => $query->activas())
            ->required()
            ->searchable()
            ->preload()
            ->default(function () {
                $ids = Sucursal::query()->activas()->pluck('id');

                return $ids->count() === 1 ? $ids->first() : null;
            });
    }

    public static function reglaSinSuperposicion(): Closure
    {
        return function (Get $get, ?Turno $record) {
            return function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                if ($get('estado') === 'cancelado') {
                    return;
                }

                $sucursalId = $get('sucursal_id');
                $fecha = $get('fecha');
                $horaInicio = $get('hora_inicio');
                $horaFin = $value ?: $get('hora_fin');

                if (blank($sucursalId) || blank($fecha) || blank($horaInicio) || blank($horaFin)) {
                    return;
                }

                $inicio = Carbon::parse("{$fecha} {$horaInicio}");
                $fin = Carbon::parse("{$fecha} {$horaFin}");
                $ignorarId = $record?->exists ? (int) $record->getKey() : null;

                if (Turno::existeSuperposicion((int) $sucursalId, $inicio, $fin, $ignorarId)) {
                    $fail('Ya hay otro turno en esa sucursal para ese horario.');
                }
            };
        };
    }
}
