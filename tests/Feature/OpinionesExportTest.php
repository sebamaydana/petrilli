<?php

namespace Tests\Feature;

use App\Enums\EstadoOpinion;
use App\Enums\Satisfaccion;
use App\Exports\OpinionesExport;
use App\Filament\Resources\Opiniones\Pages\ListOpiniones;
use App\Models\Opinion;
use App\Models\OpinionCriterio;
use App\Models\Sucursal;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\TestCase;

class OpinionesExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs(User::factory()->create());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_exporta_criterios_activos_y_eliminados_del_conjunto(): void
    {
        $sucursal = Sucursal::create([
            'nombre' => 'Centro',
            'activo' => true,
        ]);

        $atencion = OpinionCriterio::create([
            'nombre' => 'Atención',
            'activo' => true,
            'orden' => 1,
        ]);

        OpinionCriterio::create([
            'nombre' => 'Limpieza',
            'activo' => true,
            'orden' => 2,
        ]);

        $recepcion = OpinionCriterio::create([
            'nombre' => 'Recepción anterior',
            'activo' => true,
            'orden' => 3,
        ]);

        $estacionamiento = OpinionCriterio::create([
            'nombre' => 'Estacionamiento',
            'activo' => true,
            'orden' => 4,
        ]);

        $gestor = User::factory()->create(['name' => 'María Gómez']);

        $incluida = Opinion::create([
            'sucursal_id' => $sucursal->id,
            'satisfaccion' => Satisfaccion::Positiva,
            'nombre' => 'Ana',
            'apellido' => 'Pérez',
            'telefono' => '381 555-0101',
            'correo' => 'ana@example.com',
            'resena' => 'Muy buena atención',
            'estado' => EstadoOpinion::Gestionada,
            'nota_interna' => 'Llamamos al paciente',
            'gestionada_por' => $gestor->id,
        ]);

        $incluida->forceFill(['created_at' => '2026-03-15 14:05:00'])->save();

        $incluida->calificaciones()->create([
            'opinion_criterio_id' => $atencion->id,
            'criterio_nombre' => 'Atención histórica',
            'puntaje' => 5,
        ]);

        $incluida->calificaciones()->create([
            'opinion_criterio_id' => $recepcion->id,
            'criterio_nombre' => 'Recepción',
            'puntaje' => 3,
        ]);

        $fuera = Opinion::create([
            'sucursal_id' => $sucursal->id,
            'satisfaccion' => Satisfaccion::Negativa,
            'estado' => EstadoOpinion::Nueva,
        ]);

        $fuera->calificaciones()->create([
            'opinion_criterio_id' => $estacionamiento->id,
            'criterio_nombre' => 'Estacionamiento',
            'puntaje' => 1,
        ]);

        $recepcion->delete();
        $estacionamiento->delete();

        $incluida->refresh();

        $hoja = $this->hoja(new OpinionesExport(Opinion::query()->whereKey($incluida->id)));
        $filas = $hoja->toArray();

        $this->assertSame([
            'Fecha',
            'Sucursal',
            'Satisfacción',
            'Atención histórica',
            'Limpieza',
            'Recepción',
            'Promedio',
            'Nombre',
            'Apellido',
            'Teléfono',
            'Correo',
            'Reseña',
            'Estado',
            'Nota interna',
            'Gestionada por',
        ], $filas[0]);

        $this->assertCount(2, $filas);
        $this->assertSame([
            $incluida->created_at->format('d/m/Y H:i'),
            'Centro',
            'Positiva',
            5,
            null,
            3,
            4.0,
            'Ana',
            'Pérez',
            '381 555-0101',
            'ana@example.com',
            'Muy buena atención',
            'Gestionada',
            'Llamamos al paciente',
            'María Gómez',
        ], $this->normalizarFila($filas[1]));

        $this->assertSame('A2', $hoja->getFreezePane());

        $estilo = $hoja->getStyle('A1');
        $this->assertTrue($estilo->getFont()->getBold());
        $this->assertSame('FFFFFFFF', $estilo->getFont()->getColor()->getARGB());
        $this->assertSame('FF3368C6', $estilo->getFill()->getStartColor()->getARGB());
    }

    public function test_nombre_de_archivo(): void
    {
        Carbon::setTestNow('2026-11-28 19:35:00');

        $this->assertSame('opiniones_2026-11-28_1935.xlsx', OpinionesExport::nombreArchivo());
    }

    public function test_el_listado_expone_las_acciones_de_exportacion(): void
    {
        Carbon::setTestNow('2026-11-28 19:35:00');

        Livewire::test(ListOpiniones::class)
            ->assertTableActionExists('exportarExcel')
            ->assertTableBulkActionExists('exportarSeleccionadas')
            ->callTableAction('exportarExcel')
            ->assertFileDownloaded('opiniones_2026-11-28_1935.xlsx');
    }

    private function hoja(OpinionesExport $export): Worksheet
    {
        $binario = Excel::raw($export, ExcelFormat::XLSX);
        $ruta = tempnam(sys_get_temp_dir(), 'opx');
        $xlsx = $ruta.'.xlsx';
        rename($ruta, $xlsx);
        file_put_contents($xlsx, $binario);

        try {
            return IOFactory::load($xlsx)->getActiveSheet();
        } finally {
            @unlink($xlsx);
        }
    }

    /**
     * @param  array<int, mixed>  $fila
     * @return list<mixed>
     */
    private function normalizarFila(array $fila): array
    {
        foreach ([3, 5] as $indice) {
            if (is_numeric($fila[$indice])) {
                $fila[$indice] = (int) $fila[$indice];
            }
        }

        if (is_numeric($fila[6])) {
            $fila[6] = (float) $fila[6];
        }

        return array_values($fila);
    }
}
