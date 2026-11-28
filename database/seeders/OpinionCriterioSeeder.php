<?php

namespace Database\Seeders;

use App\Models\OpinionCriterio;
use Illuminate\Database\Seeder;

class OpinionCriterioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $criterios = [
            1 => 'Servicio telefónico',
            2 => 'Atención administrativa',
            3 => 'Atención profesional',
            4 => 'Limpieza de instalaciones',
        ];

        foreach ($criterios as $orden => $nombre) {
            OpinionCriterio::query()->firstOrCreate(
                ['nombre' => $nombre],
                [
                    'orden' => $orden,
                    'activo' => true,
                ],
            );
        }
    }
}
