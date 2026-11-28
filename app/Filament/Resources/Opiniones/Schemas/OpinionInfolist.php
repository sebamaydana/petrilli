<?php

namespace App\Filament\Resources\Opiniones\Schemas;

use App\Filament\Resources\Opiniones\OpinionResource;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;

class OpinionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Opinión')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Fecha')
                            ->dateTime('d/m/Y H:i'),
                        TextEntry::make('sucursal.nombre')
                            ->label('Sucursal'),
                        TextEntry::make('satisfaccion')
                            ->label('Satisfacción')
                            ->badge()
                            ->size(TextSize::Large),
                        TextEntry::make('promedio_estrellas')
                            ->label('Promedio')
                            ->formatStateUsing(fn ($state): ?string => OpinionResource::textoPromedio(
                                $state === null || $state === '' ? null : (float) $state
                            ))
                            ->placeholder('—')
                            ->size(TextSize::Large),
                    ]),
                Section::make('Calificaciones')
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('calificaciones')
                            ->hiddenLabel()
                            ->schema([
                                TextEntry::make('criterio_nombre')
                                    ->label('Criterio'),
                                TextEntry::make('puntaje')
                                    ->label('Estrellas')
                                    ->formatStateUsing(fn (int $state): string => OpinionResource::textoEstrellas($state)),
                            ])
                            ->columns(2)
                            ->placeholder('Sin calificaciones'),
                    ]),
                Section::make('Datos del paciente')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextEntry::make('nombre')
                            ->label('Nombre')
                            ->placeholder('—'),
                        TextEntry::make('apellido')
                            ->label('Apellido')
                            ->placeholder('—'),
                        TextEntry::make('telefono')
                            ->label('Teléfono')
                            ->placeholder('—')
                            ->url(fn (?string $state): ?string => filled($state) ? 'tel:'.$state : null),
                        TextEntry::make('correo')
                            ->label('Correo')
                            ->placeholder('—')
                            ->url(fn (?string $state): ?string => filled($state) ? 'mailto:'.$state : null),
                        TextEntry::make('resena')
                            ->label('Reseña')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),
                Section::make('Gestión')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextEntry::make('estado')
                            ->label('Estado')
                            ->badge(),
                        TextEntry::make('gestor.name')
                            ->label('Gestionada por')
                            ->placeholder('—'),
                        TextEntry::make('gestionada_at')
                            ->label('Fecha')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('—'),
                        TextEntry::make('nota_interna')
                            ->label('Nota interna')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
