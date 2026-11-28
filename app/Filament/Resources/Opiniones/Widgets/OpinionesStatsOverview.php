<?php

namespace App\Filament\Resources\Opiniones\Widgets;

use App\Enums\EstadoOpinion;
use App\Enums\Satisfaccion;
use App\Filament\Resources\Opiniones\OpinionResource;
use App\Filament\Resources\Opiniones\Widgets\Concerns\ConsultaOpinionesDeLaTabla;
use App\Models\OpinionCalificacion;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OpinionesStatsOverview extends StatsOverviewWidget
{
    use ConsultaOpinionesDeLaTabla;

    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    protected function getPollingInterval(): ?string
    {
        return null;
    }

    protected function getStats(): array
    {
        $totales = $this->totales();
        $total = (int) $totales->total;
        $positivas = (int) ($totales->positivas ?? 0);
        $regulares = (int) ($totales->regulares ?? 0);
        $negativas = (int) ($totales->negativas ?? 0);
        $sinGestionar = (int) ($totales->sin_gestionar ?? 0);
        $promedio = $this->promedioGeneral();
        $conteos = $this->conteosDiarios();
        $promedios = $this->promediosDiarios();

        return [
            Stat::make('Total', $total)
                ->chart($this->serieDiaria(fn (string $dia): float => (float) ($conteos->get($dia)->total ?? 0)))
                ->color('primary'),
            Stat::make('Positivas', $this->textoPorcentaje($positivas, $total))
                ->chart($this->serieDiaria(fn (string $dia): float => $this->porcentajeDiario($conteos, $dia, 'positivas')))
                ->color('success'),
            Stat::make('Regulares', $this->textoPorcentaje($regulares, $total))
                ->chart($this->serieDiaria(fn (string $dia): float => $this->porcentajeDiario($conteos, $dia, 'regulares')))
                ->color('warning'),
            Stat::make('Negativas', $this->textoPorcentaje($negativas, $total))
                ->chart($this->serieDiaria(fn (string $dia): float => $this->porcentajeDiario($conteos, $dia, 'negativas')))
                ->color('danger'),
            Stat::make('Promedio', $promedio === null ? '—' : OpinionResource::textoPromedio($promedio))
                ->chart($this->serieDiaria(fn (string $dia): float => round((float) ($promedios->get($dia)->promedio ?? 0), 1)))
                ->color('primary'),
            Stat::make('Sin gestionar', $sinGestionar)
                ->chart($this->serieDiaria(fn (string $dia): float => (float) ($conteos->get($dia)->sin_gestionar ?? 0)))
                ->color('gray'),
        ];
    }

    private function totales(): object
    {
        return $this->consultaFiltrada()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN opiniones.satisfaccion = ? THEN 1 ELSE 0 END) as positivas', [Satisfaccion::Positiva->value])
            ->selectRaw('SUM(CASE WHEN opiniones.satisfaccion = ? THEN 1 ELSE 0 END) as regulares', [Satisfaccion::Regular->value])
            ->selectRaw('SUM(CASE WHEN opiniones.satisfaccion = ? THEN 1 ELSE 0 END) as negativas', [Satisfaccion::Negativa->value])
            ->selectRaw('SUM(CASE WHEN opiniones.estado <> ? THEN 1 ELSE 0 END) as sin_gestionar', [EstadoOpinion::Gestionada->value])
            ->toBase()
            ->first();
    }

    private function promedioGeneral(): ?float
    {
        $porOpinion = OpinionCalificacion::query()
            ->whereIn('opinion_id', $this->idsFiltrados())
            ->select('opinion_id')
            ->selectRaw('AVG(puntaje) as promedio_opinion')
            ->groupBy('opinion_id')
            ->toBase();

        $promedio = DB::query()
            ->fromSub($porOpinion, 'promedios')
            ->avg('promedio_opinion');

        return $promedio === null ? null : (float) $promedio;
    }

    /**
     * @return Collection<string, object>
     */
    private function conteosDiarios(): Collection
    {
        return $this->consultaFiltrada()
            ->where('opiniones.created_at', '>=', $this->inicioMiniChart())
            ->selectRaw('date(opiniones.created_at) as dia')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN opiniones.satisfaccion = ? THEN 1 ELSE 0 END) as positivas', [Satisfaccion::Positiva->value])
            ->selectRaw('SUM(CASE WHEN opiniones.satisfaccion = ? THEN 1 ELSE 0 END) as regulares', [Satisfaccion::Regular->value])
            ->selectRaw('SUM(CASE WHEN opiniones.satisfaccion = ? THEN 1 ELSE 0 END) as negativas', [Satisfaccion::Negativa->value])
            ->selectRaw('SUM(CASE WHEN opiniones.estado <> ? THEN 1 ELSE 0 END) as sin_gestionar', [EstadoOpinion::Gestionada->value])
            ->groupByRaw('date(opiniones.created_at)')
            ->toBase()
            ->get()
            ->keyBy(fn (object $fila): string => Carbon::parse($fila->dia)->toDateString());
    }

    /**
     * @return Collection<string, object>
     */
    private function promediosDiarios(): Collection
    {
        $porOpinion = OpinionCalificacion::query()
            ->join('opiniones', 'opiniones.id', '=', 'opinion_calificaciones.opinion_id')
            ->whereIn('opinion_calificaciones.opinion_id', $this->idsFiltrados())
            ->where('opiniones.created_at', '>=', $this->inicioMiniChart())
            ->select('opinion_calificaciones.opinion_id')
            ->selectRaw('date(opiniones.created_at) as dia')
            ->selectRaw('AVG(opinion_calificaciones.puntaje) as promedio_opinion')
            ->groupBy('opinion_calificaciones.opinion_id')
            ->groupByRaw('date(opiniones.created_at)')
            ->toBase();

        return DB::query()
            ->fromSub($porOpinion, 'promedios')
            ->select('dia')
            ->selectRaw('AVG(promedio_opinion) as promedio')
            ->groupBy('dia')
            ->get()
            ->keyBy(fn (object $fila): string => Carbon::parse($fila->dia)->toDateString());
    }

    private function inicioMiniChart(): Carbon
    {
        return now()->copy()->subDays(29)->startOfDay();
    }

    /**
     * @param  callable(string): float  $valor
     * @return array<int, float>
     */
    private function serieDiaria(callable $valor): array
    {
        $serie = [];

        for ($i = 29; $i >= 0; $i--) {
            $serie[] = (float) $valor(now()->copy()->subDays($i)->toDateString());
        }

        return $serie;
    }

    private function porcentajeDiario(Collection $conteos, string $dia, string $campo): float
    {
        $fila = $conteos->get($dia);
        $total = (int) ($fila->total ?? 0);

        if ($fila === null || $total === 0) {
            return 0.0;
        }

        return round((int) $fila->{$campo} / $total * 100, 1);
    }

    private function textoPorcentaje(int $parte, int $total): string
    {
        if ($total === 0) {
            return '0%';
        }

        return number_format($parte / $total * 100, 1, ',', '').'%';
    }
}
