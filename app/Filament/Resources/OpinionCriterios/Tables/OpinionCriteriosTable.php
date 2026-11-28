<?php

namespace App\Filament\Resources\OpinionCriterios\Tables;

use App\Filament\Resources\OpinionCriterios\OpinionCriterioResource;
use App\Models\OpinionCriterio;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class OpinionCriteriosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre')
                    ->label('Nombre')
                    ->searchable(),
                TextColumn::make('descripcion')
                    ->label('Descripción')
                    ->limit(60),
                ToggleColumn::make('activo')
                    ->label('Activo'),
                TextColumn::make('calificaciones_count')
                    ->label('Calificaciones')
                    ->counts('calificaciones'),
            ])
            ->reorderable('orden')
            ->defaultSort('orden')
            ->paginated(false)
            ->reorderRecordsTriggerAction(
                fn (Action $action, bool $isReordering): Action => $action->tooltip(
                    $isReordering
                        ? 'Arrastrá las filas para cambiar el orden'
                        : 'Activá el reorden para arrastrar las filas'
                )
            )
            ->filters([
                TrashedFilter::make(),
                TernaryFilter::make('activo')
                    ->label('Activo'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make()
                    ->before(function (ForceDeleteAction $action, OpinionCriterio $record): void {
                        OpinionCriterioResource::impedirBorradoDefinitivo($action, $record);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
