<?php

namespace App\Filament\Resources\Opiniones\Pages;

use App\Enums\EstadoOpinion;
use App\Filament\Resources\Opiniones\OpinionResource;
use App\Models\Opinion;
use Filament\Resources\Pages\ViewRecord;

class ViewOpinion extends ViewRecord
{
    protected static string $resource = OpinionResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $opinion = $this->getRecord();

        if (! $opinion instanceof Opinion) {
            return;
        }

        if ($opinion->estado !== EstadoOpinion::Nueva) {
            return;
        }

        $opinion->update([
            'estado' => EstadoOpinion::Leida,
        ]);

        $opinion->refresh();
    }

    protected function getHeaderActions(): array
    {
        return [
            OpinionResource::accionMarcarGestionada(),
        ];
    }
}
