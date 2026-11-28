<?php

namespace App\Filament\Resources\Opiniones\Widgets\Concerns;

use App\Filament\Resources\Opiniones\Pages\ListOpiniones;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Illuminate\Database\Eloquent\Builder;

trait ConsultaOpinionesDeLaTabla
{
    use InteractsWithPageTable;

    protected function getTablePage(): string
    {
        return ListOpiniones::class;
    }

    protected function consultaFiltrada(): Builder
    {
        $consulta = $this->getPageTableQuery()->clone()->setEagerLoads([])->reorder();
        $consulta->getQuery()->columns = null;

        return $consulta;
    }

    protected function idsFiltrados(): Builder
    {
        return $this->consultaFiltrada()->select('opiniones.id');
    }
}
