<?php

namespace App\Filament\Resources\Sucursales\Pages;

use App\Filament\Resources\Sucursales\SucursalResource;
use App\Models\Sucursal;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditSucursal extends EditRecord
{
    protected static string $resource = SucursalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (DeleteAction $action, Sucursal $record): void {
                    SucursalResource::impedirBorrado($action, $record);
                }),
            ForceDeleteAction::make()
                ->before(function (ForceDeleteAction $action, Sucursal $record): void {
                    SucursalResource::impedirBorrado($action, $record);
                }),
            RestoreAction::make(),
        ];
    }
}
