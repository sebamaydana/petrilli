<?php

namespace App\Filament\Resources\OpinionCriterios\Pages;

use App\Filament\Resources\OpinionCriterios\OpinionCriterioResource;
use App\Models\OpinionCriterio;
use Filament\Resources\Pages\CreateRecord;

class CreateOpinionCriterio extends CreateRecord
{
    protected static string $resource = OpinionCriterioResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['orden'] = ((int) OpinionCriterio::withTrashed()->max('orden')) + 1;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
