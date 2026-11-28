<?php

namespace App\Exports;

use App\Models\Opinion;
use App\Models\OpinionCalificacion;
use App\Models\OpinionCriterio;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class OpinionesExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    /**
     * @var list<array{id: int, encabezado: string}>
     */
    private array $criterios;

    public function __construct(private Builder $query)
    {
        $this->criterios = $this->columnasCriterio();
    }

    public static function nombreArchivo(): string
    {
        return 'opiniones_'.now()->format('Y-m-d_Hi').'.xlsx';
    }

    public function query(): Builder
    {
        $query = clone $this->query;

        $query->with([
            'sucursal',
            'calificaciones',
            'gestor',
        ]);

        // Maatwebsite pagina con chunk(), que exige un orderBy.
        if (blank($query->getQuery()->orders)) {
            $query->orderBy($query->getModel()->getQualifiedKeyName());
        }

        return $query;
    }

    public function headings(): array
    {
        return [
            'Fecha',
            'Sucursal',
            'Satisfacción',
            ...array_column($this->criterios, 'encabezado'),
            'Promedio',
            'Nombre',
            'Apellido',
            'Teléfono',
            'Correo',
            'Reseña',
            'Estado',
            'Nota interna',
            'Gestionada por',
        ];
    }

    /**
     * @param  Opinion  $row
     */
    public function map($row): array
    {
        $puntajes = $row->calificaciones->keyBy('opinion_criterio_id');

        $calificaciones = array_map(
            fn (array $criterio): ?int => $puntajes->get($criterio['id'])?->puntaje,
            $this->criterios,
        );

        return [
            $row->created_at?->format('d/m/Y H:i'),
            $row->sucursal?->nombre,
            $row->satisfaccion?->getLabel(),
            ...$calificaciones,
            $row->promedio_estrellas,
            $row->nombre,
            $row->apellido,
            $row->telefono,
            $row->correo,
            $row->resena,
            $row->estado?->getLabel(),
            $row->nota_interna,
            $row->gestor?->name,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('A2');

        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '3368C6'],
                ],
            ],
        ];
    }

    /**
     * @return list<array{id: int, encabezado: string}>
     */
    private function columnasCriterio(): array
    {
        $nombres = OpinionCalificacion::query()
            ->whereIn('opinion_id', $this->consultaIds())
            ->orderByDesc('id')
            ->get(['opinion_criterio_id', 'criterio_nombre'])
            ->unique('opinion_criterio_id')
            ->pluck('criterio_nombre', 'opinion_criterio_id');

        $activos = OpinionCriterio::query()->activos()->get();

        $eliminados = OpinionCriterio::onlyTrashed()
            ->whereIn('id', OpinionCalificacion::query()
                ->whereIn('opinion_id', $this->consultaIds())
                ->whereIn('opinion_criterio_id', OpinionCriterio::onlyTrashed()->select('id'))
                ->select('opinion_criterio_id'))
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();

        return $this->columnasDesde($activos->concat($eliminados), $nombres);
    }

    /**
     * @param  Collection<int, OpinionCriterio>  $criterios
     * @param  Collection<int|string, string>  $nombres
     * @return list<array{id: int, encabezado: string}>
     */
    private function columnasDesde(Collection $criterios, Collection $nombres): array
    {
        return $criterios
            ->map(fn (OpinionCriterio $criterio): array => [
                'id' => $criterio->id,
                'encabezado' => $nombres->get($criterio->id) ?? $criterio->nombre,
            ])
            ->values()
            ->all();
    }

    private function consultaIds(): Builder
    {
        $consulta = clone $this->query;

        return $consulta
            ->reorder()
            ->select($consulta->getModel()->getQualifiedKeyName());
    }
}
