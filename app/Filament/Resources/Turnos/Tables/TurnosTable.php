<?php

namespace App\Filament\Resources\Turnos\Tables;

use App\Models\Turno;
use Filament\Support\Colors\Color;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TurnosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('inicio')->label('Inicio')->dateTime('d/m/Y H:i'),
                TextColumn::make('fin')->label('Fin')->dateTime('d/m/Y H:i'),
                TextColumn::make('sucursal.nombre')
                    ->label('Sucursal')
                    ->sortable()
                    ->badge()
                    ->color(function (Turno $record): string|array {
                        $hex = $record->sucursal?->color;

                        return is_string($hex) && preg_match('/^#[0-9A-Fa-f]{6}$/', $hex) === 1
                            ? Color::hex($hex)
                            : 'gray';
                    }),
                TextColumn::make('titulo')->label('Título')->searchable(),
                TextColumn::make('nombre')->label('Nombre')->searchable(),
                TextColumn::make('estado')->label('Estado')->badge(),
            ])
            ->defaultSort('inicio', 'desc')
            ->filters([
                SelectFilter::make('sucursal_id')
                    ->label('Sucursal')
                    ->relationship('sucursal', 'nombre'),
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options([
                        'libre' => 'Libre',
                        'pendiente' => 'Pendiente',
                        'confirmado' => 'Confirmado',
                        'cancelado' => 'Cancelado',
                    ]),
            ])
            ->actions([
                \Filament\Actions\EditAction::make(),
                \Filament\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                \Filament\Actions\DeleteBulkAction::make(),
            ]);
    }
}


