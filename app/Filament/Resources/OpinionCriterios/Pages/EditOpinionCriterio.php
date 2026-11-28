<?php

namespace App\Filament\Resources\OpinionCriterios\Pages;

use App\Filament\Resources\OpinionCriterios\OpinionCriterioResource;
use App\Models\OpinionCriterio;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditOpinionCriterio extends EditRecord
{
    protected static string $resource = OpinionCriterioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make()
                ->before(function (ForceDeleteAction $action, OpinionCriterio $record): void {
                    OpinionCriterioResource::impedirBorradoDefinitivo($action, $record);
                }),
            RestoreAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
