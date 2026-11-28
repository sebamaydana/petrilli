<?php

namespace App\Filament\Resources\Opiniones\Widgets;

use App\Enums\Satisfaccion;
use App\Filament\Resources\Opiniones\Widgets\Concerns\ConsultaOpinionesDeLaTabla;
use App\Models\Sucursal;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Collection;

class SatisfaccionPorSucursalChart extends ChartWidget
{
    use ConsultaOpinionesDeLaTabla;

    protected static bool $isDiscovered = false;

    protected ?string $heading = 'Satisfacción por sucursal';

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
        $filas = $this->consultaFiltrada()
            ->select('opiniones.sucursal_id')
            ->selectRaw('SUM(CASE WHEN opiniones.satisfaccion = ? THEN 1 ELSE 0 END) as negativas', [Satisfaccion::Negativa->value])
            ->selectRaw('SUM(CASE WHEN opiniones.satisfaccion = ? THEN 1 ELSE 0 END) as regulares', [Satisfaccion::Regular->value])
            ->selectRaw('SUM(CASE WHEN opiniones.satisfaccion = ? THEN 1 ELSE 0 END) as positivas', [Satisfaccion::Positiva->value])
            ->groupBy('opiniones.sucursal_id')
            ->toBase()
            ->get();

        $sucursales = Sucursal::withTrashed()
            ->whereIn('id', $filas->pluck('sucursal_id'))
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get()
            ->keyBy('id');

        $filas = $filas->sortBy(function (object $fila) use ($sucursales): string {
            $sucursal = $sucursales->get($fila->sucursal_id);

            return sprintf('%010d-%s', $sucursal->orden ?? 0, $sucursal->nombre ?? '');
        })->values();

        return [
            'datasets' => [
                [
                    'label' => 'Negativas',
                    'data' => $this->serie($filas, 'negativas'),
                    'backgroundColor' => '#dc5512',
                ],
                [
                    'label' => 'Regulares',
                    'data' => $this->serie($filas, 'regulares'),
                    'backgroundColor' => '#e48a00',
                ],
                [
                    'label' => 'Positivas',
                    'data' => $this->serie($filas, 'positivas'),
                    'backgroundColor' => '#89b222',
                ],
            ],
            'labels' => $filas->map(function (object $fila) use ($sucursales): string {
                return (string) ($sucursales->get($fila->sucursal_id)->nombre ?? 'Sucursal');
            })->all(),
        ];
    }

    /**
     * @param  Collection<int, object>  $filas
     * @return array<int, int>
     */
    private function serie(Collection $filas, string $campo): array
    {
        return $filas->map(fn (object $fila): int => (int) $fila->{$campo})->all();
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'x' => [
                    'stacked' => true,
                ],
                'y' => [
                    'stacked' => true,
                    'beginAtZero' => true,
                ],
            ],
        ];
    }
}
