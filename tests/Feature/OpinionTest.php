<?php

namespace Tests\Feature;

use App\Models\OpinionCriterio;
use App\Models\Sucursal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpinionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        $_ENV['OPINIONES_DOMAIN'] = 'opiniones.test';
        $_SERVER['OPINIONES_DOMAIN'] = 'opiniones.test';
        putenv('OPINIONES_DOMAIN=opiniones.test');

        parent::setUp();

        config(['app.opiniones_domain' => 'opiniones.test']);
    }

    public function test_envio_valido_guarda_opinion_y_calificaciones(): void
    {
        $sucursal = Sucursal::create([
            'nombre' => 'Centro',
            'direccion' => 'Calle 123',
            'color' => '#3368c6',
            'activo' => true,
        ]);

        $atencion = OpinionCriterio::create([
            'nombre' => 'Atención',
            'descripcion' => 'Cómo te atendimos',
            'activo' => true,
            'orden' => 1,
        ]);

        $limpieza = OpinionCriterio::create([
            'nombre' => 'Limpieza',
            'descripcion' => 'Estado de la sala',
            'activo' => true,
            'orden' => 2,
        ]);

        $response = $this->postJson($this->url('/enviar'), $this->payload($sucursal, [$atencion, $limpieza]));

        $response->assertOk();
        $response->assertJson([
            'ok' => true,
            'redirect' => route('opiniones.gracias'),
        ]);
        $response->assertSessionHas('opinion_enviada', true);

        $this->assertDatabaseHas('opiniones', [
            'sucursal_id' => $sucursal->id,
            'satisfaccion' => 3,
            'nombre' => 'Ana',
            'apellido' => 'Pérez',
            'telefono' => '+54 11 5555-0000',
            'correo' => 'ana@example.com',
            'estado' => 'nueva',
            'ip' => '127.0.0.1',
        ]);

        $this->assertDatabaseCount('opinion_calificaciones', 2);

        $this->assertDatabaseHas('opinion_calificaciones', [
            'opinion_criterio_id' => $atencion->id,
            'criterio_nombre' => 'Atención',
            'puntaje' => 5,
        ]);

        $this->assertDatabaseHas('opinion_calificaciones', [
            'opinion_criterio_id' => $limpieza->id,
            'criterio_nombre' => 'Limpieza',
            'puntaje' => 4,
        ]);
    }

    public function test_falta_un_criterio_responde_422(): void
    {
        $sucursal = Sucursal::create(['nombre' => 'Centro', 'activo' => true]);
        $atencion = OpinionCriterio::create(['nombre' => 'Atención', 'activo' => true, 'orden' => 1]);
        $limpieza = OpinionCriterio::create(['nombre' => 'Limpieza', 'activo' => true, 'orden' => 2]);

        $payload = $this->payload($sucursal, [$atencion, $limpieza]);
        unset($payload['calificaciones'][$limpieza->id]);

        $response = $this->postJson($this->url('/enviar'), $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('calificaciones');
        $this->assertDatabaseCount('opiniones', 0);
    }

    public function test_sucursal_inactiva_responde_422(): void
    {
        $sucursal = Sucursal::create(['nombre' => 'Cerrada', 'activo' => false]);
        $criterio = OpinionCriterio::create(['nombre' => 'Atención', 'activo' => true, 'orden' => 1]);

        $response = $this->postJson($this->url('/enviar'), $this->payload($sucursal, [$criterio]));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('sucursal_id');
        $this->assertDatabaseCount('opiniones', 0);
    }

    public function test_honeypot_lleno_responde_422(): void
    {
        $sucursal = Sucursal::create(['nombre' => 'Centro', 'activo' => true]);
        $criterio = OpinionCriterio::create(['nombre' => 'Atención', 'activo' => true, 'orden' => 1]);

        $payload = $this->payload($sucursal, [$criterio]);
        $payload['website'] = 'http://spam.test';

        $response = $this->postJson($this->url('/enviar'), $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('website');
        $this->assertDatabaseCount('opiniones', 0);
    }

    public function test_gracias_sin_envio_previo_redirige_al_inicio(): void
    {
        $response = $this->get($this->url('/gracias'));

        $response->assertRedirect(route('opiniones.index'));
    }

    private function url(string $path): string
    {
        return 'http://opiniones.test'.$path;
    }

    /**
     * @param  array<int, OpinionCriterio>  $criterios
     * @return array<string, mixed>
     */
    private function payload(Sucursal $sucursal, array $criterios): array
    {
        $calificaciones = [];

        foreach ($criterios as $indice => $criterio) {
            $calificaciones[$criterio->id] = $indice === 0 ? 5 : 4;
        }

        return [
            'sucursal_id' => $sucursal->id,
            'satisfaccion' => 3,
            'calificaciones' => $calificaciones,
            'nombre' => 'Ana',
            'apellido' => 'Pérez',
            'telefono' => '+54 11 5555-0000',
            'correo' => 'ana@example.com',
            'resena' => 'Muy buena atención.',
            'website' => '',
            'ts' => now()->subSeconds(10)->timestamp,
        ];
    }
}
