<?php

namespace Tests\Feature;

use App\Enums\EstadoOpinion;
use App\Enums\Satisfaccion;
use App\Filament\Resources\Opiniones\OpinionResource;
use App\Filament\Resources\Opiniones\Pages\ListOpiniones;
use App\Filament\Resources\Opiniones\Pages\ViewOpinion;
use App\Models\Opinion;
use App\Models\OpinionCriterio;
use App\Models\Sucursal;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OpinionResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs(User::factory()->create());
    }

    public function test_no_se_pueden_crear_ni_editar_opiniones(): void
    {
        $opinion = $this->opinion();

        $this->assertFalse(OpinionResource::canCreate());
        $this->assertFalse(OpinionResource::canEdit($opinion));
    }

    public function test_el_listado_muestra_anonimo_promedio_y_filtra(): void
    {
        $conDatos = $this->opinion([
            'nombre' => 'Ana',
            'apellido' => 'Pérez',
            'telefono' => '111',
            'resena' => 'Muy buena atención en el laboratorio',
            'satisfaccion' => Satisfaccion::Positiva,
        ], puntaje: 5);

        $anonima = $this->opinion([
            'satisfaccion' => Satisfaccion::Negativa,
            'estado' => EstadoOpinion::Leida,
        ], puntaje: 2);

        Livewire::test(ListOpiniones::class)
            ->assertCanSeeTableRecords([$conDatos, $anonima])
            ->assertSee('Ana Pérez')
            ->assertSee('Anónimo')
            ->assertSee('5,0 ★')
            ->assertSee('2,0 ★')
            ->filterTable('con_resena', true)
            ->assertCanSeeTableRecords([$conDatos])
            ->assertCanNotSeeTableRecords([$anonima])
            ->filterTable('con_resena', false)
            ->assertCanSeeTableRecords([$anonima])
            ->assertCanNotSeeTableRecords([$conDatos])
            ->resetTableFilters()
            ->filterTable('con_contacto', true)
            ->assertCanSeeTableRecords([$conDatos])
            ->assertCanNotSeeTableRecords([$anonima])
            ->resetTableFilters()
            ->filterTable('satisfaccion', [Satisfaccion::Negativa])
            ->assertCanSeeTableRecords([$anonima])
            ->assertCanNotSeeTableRecords([$conDatos]);
    }

    public function test_abrir_una_opinion_nueva_la_marca_como_leida(): void
    {
        $opinion = $this->opinion();

        Livewire::test(ViewOpinion::class, ['record' => $opinion->getRouteKey()])
            ->assertSuccessful()
            ->assertSee('Atención')
            ->assertSee('★★★★☆')
            ->assertSee('Leída');

        $this->assertSame(EstadoOpinion::Leida, $opinion->refresh()->estado);
    }

    public function test_marcar_como_gestionada_guarda_nota_usuario_y_fecha(): void
    {
        $opinion = $this->opinion();

        Livewire::test(ViewOpinion::class, ['record' => $opinion->getRouteKey()])
            ->callAction('marcarGestionada', data: [
                'nota_interna' => 'Llamamos al paciente',
            ])
            ->assertNotified();

        $opinion->refresh();

        $this->assertSame(EstadoOpinion::Gestionada, $opinion->estado);
        $this->assertSame('Llamamos al paciente', $opinion->nota_interna);
        $this->assertSame(auth()->id(), $opinion->gestionada_por);
        $this->assertNotNull($opinion->gestionada_at);
    }

    public function test_el_listado_descarga_el_cartel_qr(): void
    {
        Livewire::test(ListOpiniones::class)
            ->assertSee('Descargar cartel QR')
            ->assertActionExists('descargarCartelQr')
            ->assertActionHasLabel('descargarCartelQr', 'Descargar cartel QR')
            ->assertActionHasIcon('descargarCartelQr', Heroicon::OutlinedQrCode)
            ->callAction('descargarCartelQr')
            ->assertFileDownloaded('cartel-opiniones.png', contentType: 'image/png');
    }

    public function test_marcar_como_leidas_no_pisa_las_gestionadas(): void
    {
        $nueva = $this->opinion();
        $gestionada = $this->opinion([
            'estado' => EstadoOpinion::Gestionada,
            'nota_interna' => 'Ya resuelta',
        ]);

        Livewire::test(ListOpiniones::class)
            ->callTableBulkAction('marcarLeidas', [$nueva, $gestionada]);

        $this->assertSame(EstadoOpinion::Leida, $nueva->refresh()->estado);
        $this->assertSame(EstadoOpinion::Gestionada, $gestionada->refresh()->estado);
        $this->assertSame('Ya resuelta', $gestionada->nota_interna);
    }

    /**
     * @param  array<string, mixed>  $atributos
     */
    private function opinion(array $atributos = [], int $puntaje = 4): Opinion
    {
        $sucursal = Sucursal::create([
            'nombre' => 'Centro',
            'activo' => true,
        ]);

        $criterio = OpinionCriterio::create([
            'nombre' => 'Atención',
            'activo' => true,
            'orden' => 1,
        ]);

        $opinion = Opinion::create([
            'sucursal_id' => $sucursal->id,
            'satisfaccion' => Satisfaccion::Regular,
            'estado' => EstadoOpinion::Nueva,
            ...$atributos,
        ]);

        $opinion->calificaciones()->create([
            'opinion_criterio_id' => $criterio->id,
            'criterio_nombre' => $criterio->nombre,
            'puntaje' => $puntaje,
        ]);

        return $opinion->fresh(['sucursal', 'calificaciones']);
    }
}
