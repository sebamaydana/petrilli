<?php

namespace App\Filament\Resources\Sucursales\Tables;

use App\Filament\Resources\Sucursales\SucursalResource;
use App\Models\Sucursal;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class SucursalesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('direccion')
                    ->label('Dirección'),
                TextColumn::make('telefono')
                    ->label('Teléfono'),
                ColorColumn::make('color')
                    ->label('Color'),
                IconColumn::make('activo')
                    ->label('Activo')
                    ->boolean(),
                TextColumn::make('turnos_count')
                    ->label('Turnos')
                    ->counts('turnos'),
            ])
            ->defaultSort('orden')
            ->filters([
                TernaryFilter::make('activo')
                    ->label('Activo'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, Sucursal $record): void {
                        SucursalResource::impedirBorrado($action, $record);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(function (DeleteBulkAction $action, Collection $records): void {
                            SucursalResource::impedirBorradoMasivo($action, $records);
                        }),
                ]),
            ]);
    }
}
