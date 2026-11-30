<?php

namespace App\Filament\Resources\Opiniones\Pages;

use App\Filament\Resources\Opiniones\OpinionResource;
use App\Filament\Resources\Opiniones\Widgets\OpinionesStatsOverview;
use App\Filament\Resources\Opiniones\Widgets\PromedioPorCriterioChart;
use App\Filament\Resources\Opiniones\Widgets\SatisfaccionPorSucursalChart;
use App\Services\CartelOpinionQr;
use Filament\Actions\Action;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    protected function getHeaderActions(): array
    {
        return [
            Action::make('descargarCartelQr')
                ->label('Descargar cartel QR')
                ->icon(Heroicon::OutlinedQrCode)
                ->action(function (): StreamedResponse {
                    $cartel = app(CartelOpinionQr::class);

                    return response()->streamDownload(
                        function () use ($cartel): void {
                            echo $cartel->png();
                        },
                        $cartel->nombreArchivo(),
                        ['Content-Type' => 'image/png'],
                    );
                }),
        ];
    }
}
