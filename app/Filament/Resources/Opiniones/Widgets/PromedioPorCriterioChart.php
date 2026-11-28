<?php

namespace App\Filament\Resources\Opiniones\Widgets;

use App\Filament\Resources\Opiniones\Widgets\Concerns\ConsultaOpinionesDeLaTabla;
use App\Models\OpinionCalificacion;
use Filament\Widgets\ChartWidget;

class PromedioPorCriterioChart extends ChartWidget
{
    use ConsultaOpinionesDeLaTabla;

    protected static bool $isDiscovered = false;

    protected ?string $heading = 'Promedio por criterio';

    protected ?string $maxHeight = '280px';

    protected function getPollingInterval(): ?string
    {
        return null;
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $filas = OpinionCalificacion::query()
            ->whereIn('opinion_calificaciones.opinion_id', $this->idsFiltrados())
            ->leftJoin('opinion_criterios', 'opinion_criterios.id', '=', 'opinion_calificaciones.opinion_criterio_id')
            ->select('opinion_calificaciones.opinion_criterio_id')
            ->selectRaw('MAX(opinion_calificaciones.criterio_nombre) as nombre')
            ->selectRaw('AVG(opinion_calificaciones.puntaje) as promedio')
            ->groupBy('opinion_calificaciones.opinion_criterio_id')
            ->orderByRaw('MIN(opinion_criterios.orden)')
            ->orderByRaw('MAX(opinion_calificaciones.criterio_nombre)')
            ->toBase()
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Promedio',
                    'data' => $filas->map(fn (object $fila): float => round((float) $fila->promedio, 2))->all(),
                    'backgroundColor' => '#3368c6',
                ],
            ],
            'labels' => $filas->map(fn (object $fila): string => (string) $fila->nombre)->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'scales' => [
                'x' => [
                    'min' => 0,
                    'max' => 5,
                    'ticks' => [
                        'stepSize' => 1,
                    ],
                ],
            ],
        ];
    }
}
