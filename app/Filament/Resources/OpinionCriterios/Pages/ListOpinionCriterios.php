<?php

namespace App\Filament\Resources\OpinionCriterios\Pages;

use App\Filament\Resources\OpinionCriterios\OpinionCriterioResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListOpinionCriterios extends ListRecords
{
    protected static string $resource = OpinionCriterioResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        return 'Arrastrá las filas para cambiar el orden en que se muestran en la encuesta.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
