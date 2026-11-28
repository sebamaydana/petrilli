<?php

namespace App\Filament\Resources\Opiniones\Pages;

use App\Filament\Resources\Opiniones\OpinionResource;
use App\Filament\Resources\Opiniones\Widgets\OpinionesStatsOverview;
use App\Filament\Resources\Opiniones\Widgets\PromedioPorCriterioChart;
use App\Filament\Resources\Opiniones\Widgets\SatisfaccionPorSucursalChart;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Resources\Pages\ListRecords;

class ListOpiniones extends ListRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = OpinionResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            OpinionesStatsOverview::class,
            PromedioPorCriterioChart::class,
            SatisfaccionPorSucursalChart::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 2;
    }
}
