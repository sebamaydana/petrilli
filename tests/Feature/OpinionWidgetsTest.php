<?php

namespace Tests\Feature;

use App\Enums\EstadoOpinion;
use App\Enums\Satisfaccion;
use App\Filament\Resources\Opiniones\Pages\ListOpiniones;
use App\Filament\Resources\Opiniones\Widgets\OpinionesStatsOverview;
use App\Filament\Resources\Opiniones\Widgets\PromedioPorCriterioChart;
use App\Filament\Resources\Opiniones\Widgets\SatisfaccionPorSucursalChart;
use App\Models\Opinion;
use App\Models\OpinionCriterio;
use App\Models\Sucursal;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class OpinionWidgetsTest extends TestCase
{
    use RefreshDatabase;

    private Sucursal $centro;

    private Sucursal $norte;

    private OpinionCriterio $atencion;

    private OpinionCriterio $limpieza;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs(User::factory()->create());

        Carbon::setTestNow(Carbon::parse('2026-11-28 15:00:00'));

        $this->centro = Sucursal::create([
            'nombre' => 'Centro',
            'activo' => true,
            'orden' => 1,
        ]);

        $this->norte = Sucursal::create([
            'nombre' => 'Norte',
            'activo' => true,
            'orden' => 2,
        ]);

        $this->atencion = OpinionCriterio::create([
            'nombre' => 'Atención',
            'activo' => true,
            'orden' => 1,
        ]);

        $this->limpieza = OpinionCriterio::create([
            'nombre' => 'Limpieza',
            'activo' => true,
            'orden' => 2,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_los_widgets_respetan_sucursal_y_rango_de_fechas(): void
    {
        $this->opinion($this->centro, Satisfaccion::Positiva, EstadoOpinion::Nueva, '2026-11-10', 5, 5);
        $this->opinion($this->centro, Satisfaccion::Positiva, EstadoOpinion::Gestionada, '2026-11-10', 5, 3);
        $this->opinion($this->centro, Satisfaccion::Regular, EstadoOpinion::Leida, '2026-11-15', 4, 2);
        $this->opinion($this->centro, Satisfaccion::Negativa, EstadoOpinion::Nueva, '2026-11-18', 1, 1);
        $this->opinion($this->centro, Satisfaccion::Positiva, EstadoOpinion::Nueva, '2026-11-25', 5, 5);
        $this->opinion($this->centro, Satisfaccion::Positiva, EstadoOpinion::Nueva, '2026-10-01', 5, 5);
        $this->opinion($this->norte, Satisfaccion::Negativa, EstadoOpinion::Nueva, '2026-11-12', 1, 1);

        $filtros = Livewire::test(ListOpiniones::class)
            ->filterTable('sucursal_id', $this->centro->id)
            ->filterTable('created_at', [
                'desde' => '2026-11-01',
                'hasta' => '2026-11-20',
            ])
            ->instance()
            ->tableFilters;

        $stats = collect(Livewire::test(OpinionesStatsOverview::class, [
            'tableFilters' => $filtros,
        ])->invade()->getStats())->keyBy(fn (Stat $stat): string => (string) $stat->getLabel());

        $this->assertSame('4', (string) $stats->get('Total')->getValue());
        $this->assertSame('50,0%', $stats->get('Positivas')->getValue());
        $this->assertSame('25,0%', $stats->get('Regulares')->getValue());
        $this->assertSame('25,0%', $stats->get('Negativas')->getValue());
        $this->assertSame('3,3 ★', $stats->get('Promedio')->getValue());
        $this->assertSame('3', (string) $stats->get('Sin gestionar')->getValue());
        $this->assertSame('success', $stats->get('Positivas')->getColor());
        $this->assertSame('warning', $stats->get('Regulares')->getColor());
        $this->assertSame('danger', $stats->get('Negativas')->getColor());

        foreach ($stats as $stat) {
            $this->assertCount(30, $stat->getChart());
        }

        $indice10 = $this->indiceDelDia('2026-11-10');
        $indice25 = $this->indiceDelDia('2026-11-25');

        $this->assertSame(2.0, $stats->get('Total')->getChart()[$indice10]);
        $this->assertSame(0.0, $stats->get('Total')->getChart()[$indice25]);
        $this->assertSame(100.0, $stats->get('Positivas')->getChart()[$indice10]);
        $this->assertSame(1.0, $stats->get('Sin gestionar')->getChart()[$indice10]);
        $this->assertEqualsWithDelta(4.5, $stats->get('Promedio')->getChart()[$indice10], 0.01);
        $this->assertSame(4.0, array_sum($stats->get('Total')->getChart()));

        $criterios = Livewire::test(PromedioPorCriterioChart::class, [
            'tableFilters' => $filtros,
        ])->invade()->getData();

        $this->assertSame(['Atención', 'Limpieza'], $criterios['labels']);
        $this->assertEqualsWithDelta(3.75, $criterios['datasets'][0]['data'][0], 0.01);
        $this->assertEqualsWithDelta(2.75, $criterios['datasets'][0]['data'][1], 0.01);
        $this->assertSame('#3368c6', $criterios['datasets'][0]['backgroundColor']);
        $this->assertSame('y', Livewire::test(PromedioPorCriterioChart::class, [
            'tableFilters' => $filtros,
        ])->invade()->getOptions()['indexAxis']);

        $sucursales = Livewire::test(SatisfaccionPorSucursalChart::class, [
            'tableFilters' => $filtros,
        ])->invade();
        $datos = $sucursales->getData();

        $this->assertSame(['Centro'], $datos['labels']);
        $this->assertSame([1], $datos['datasets'][0]['data']);
        $this->assertSame([1], $datos['datasets'][1]['data']);
        $this->assertSame([2], $datos['datasets'][2]['data']);
        $this->assertSame('#dc5512', $datos['datasets'][0]['backgroundColor']);
        $this->assertSame('#e48a00', $datos['datasets'][1]['backgroundColor']);
        $this->assertSame('#89b222', $datos['datasets'][2]['backgroundColor']);
        $this->assertTrue($sucursales->getOptions()['scales']['x']['stacked']);
        $this->assertTrue($sucursales->getOptions()['scales']['y']['stacked']);
    }

    public function test_el_listado_muestra_los_widgets_y_no_se_descubren_en_el_dashboard(): void
    {
        $widgets = Livewire::test(ListOpiniones::class)
            ->assertSuccessful()
            ->invade()
            ->getHeaderWidgets();

        $this->assertSame([
            OpinionesStatsOverview::class,
            PromedioPorCriterioChart::class,
            SatisfaccionPorSucursalChart::class,
        ], $widgets);

        $this->assertFalse(OpinionesStatsOverview::isDiscovered());
        $this->assertFalse(PromedioPorCriterioChart::isDiscovered());
        $this->assertFalse(SatisfaccionPorSucursalChart::isDiscovered());

        Livewire::test(OpinionesStatsOverview::class)
            ->assertSee('0%')
            ->assertSee('—');

        Livewire::test(PromedioPorCriterioChart::class)
            ->assertSee('Promedio por criterio');

        Livewire::test(SatisfaccionPorSucursalChart::class)
            ->assertSee('Satisfacción por sucursal');
    }

    private function indiceDelDia(string $dia): int
    {
        for ($i = 29; $i >= 0; $i--) {
            if (now()->copy()->subDays($i)->toDateString() === $dia) {
                return 29 - $i;
            }
        }

        $this->fail("El día {$dia} no entra en los últimos 30 días.");
    }

    private function opinion(
        Sucursal $sucursal,
        Satisfaccion $satisfaccion,
        EstadoOpinion $estado,
        string $fecha,
        int $puntajeAtencion,
        int $puntajeLimpieza,
    ): Opinion {
        $opinion = Opinion::create([
            'sucursal_id' => $sucursal->id,
            'satisfaccion' => $satisfaccion,
            'estado' => $estado,
        ]);

        $opinion->created_at = Carbon::parse($fecha.' 12:00:00');
        $opinion->save();

        $opinion->calificaciones()->create([
            'opinion_criterio_id' => $this->atencion->id,
            'criterio_nombre' => $this->atencion->nombre,
            'puntaje' => $puntajeAtencion,
        ]);

        $opinion->calificaciones()->create([
            'opinion_criterio_id' => $this->limpieza->id,
            'criterio_nombre' => $this->limpieza->nombre,
            'puntaje' => $puntajeLimpieza,
        ]);

        return $opinion;
    }
}
