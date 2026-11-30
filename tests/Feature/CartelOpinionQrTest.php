<?php

namespace Tests\Feature;

use App\Services\CartelOpinionQr;
use chillerlan\QRCode\QRCode;
use Tests\TestCase;

class CartelOpinionQrTest extends TestCase
{
    public function test_la_url_del_cartel_es_la_encuesta(): void
    {
        $cartel = app(CartelOpinionQr::class);

        $this->assertSame(route('opiniones.index'), $cartel->url());
        $this->assertSame('cartel-opiniones.png', $cartel->nombreArchivo());
    }

    public function test_el_png_es_un_cartel_a5_cuyo_qr_abre_la_encuesta(): void
    {
        $cartel = app(CartelOpinionQr::class);
        $png = $cartel->png();

        $info = getimagesizefromstring($png);

        $this->assertIsArray($info);
        $this->assertSame(1748, $info[0]);
        $this->assertSame(2480, $info[1]);
        $this->assertSame('image/png', $info['mime']);

        $resolucion = unpack('Nx/Ny/Cunidad', substr($png, strpos($png, 'pHYs') + 4, 9));
        $this->assertSame((int) round(300 / 0.0254), $resolucion['x']);
        $this->assertSame($resolucion['x'], $resolucion['y']);
        $this->assertSame(1, $resolucion['unidad']);

        $imagen = imagecreatefromstring($png);
        $this->assertNotFalse($imagen);

        $reducida = imagescale($imagen, 720);
        $this->assertNotFalse($reducida);

        ob_start();
        imagepng($reducida);
        $blob = ob_get_clean();

        imagedestroy($imagen);
        imagedestroy($reducida);

        $this->assertSame($cartel->url(), (string) (new QRCode)->readFromBlob($blob));
    }
}
