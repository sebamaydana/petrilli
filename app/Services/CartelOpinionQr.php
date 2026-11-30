<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Data\QRMatrix;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use GdImage;

class CartelOpinionQr
{
    private const ANCHO = 1748;

    private const ALTO = 2480;

    private const COLOR_FONDO = 'f4f7fb';

    private const COLOR_TITULO = '3368c6';

    private const COLOR_TEXTO = '444444';

    private const COLOR_ENLACE = '1e76bd';

    private const COLOR_QR = '10233f';

    public function nombreArchivo(): string
    {
        return 'cartel-opiniones.png';
    }

    public function url(): string
    {
        return route('opiniones.index');
    }

    public function png(): string
    {
        $imagen = imagecreatetruecolor(self::ANCHO, self::ALTO);

        if ($imagen === false) {
            throw new \RuntimeException('No se pudo crear el cartel.');
        }

        imagealphablending($imagen, true);

        if (function_exists('imageantialias')) {
            imageantialias($imagen, true);
        }

        $this->dibujar($imagen);

        ob_start();
        imagepng($imagen, null, 6);
        imagedestroy($imagen);
        $png = ob_get_clean();

        if (! is_string($png) || $png === '') {
            throw new \RuntimeException('No se pudo generar el cartel.');
        }

        return $this->conResolucionDeImpresion($png);
    }

    private function dibujar(GdImage $imagen): void
    {
        $blanco = $this->color($imagen, 'ffffff');
        $fondo = $this->color($imagen, self::COLOR_FONDO);
        $sombra = $this->color($imagen, 'd5deea');
        $marco = $this->color($imagen, 'e7eef8');
        $acento = $this->color($imagen, '00aaa6');

        imagefilledrectangle($imagen, 0, 0, self::ANCHO - 1, self::ALTO - 1, $fondo);

        $margen = 96;
        $altoFranja = 72;
        $tarjetaX = $margen;
        $tarjetaY = $margen;
        $tarjetaAncho = self::ANCHO - ($margen * 2);
        $tarjetaAlto = self::ALTO - $tarjetaY - $margen - $altoFranja - 28;

        $this->rectanguloRedondeado($imagen, $tarjetaX + 10, $tarjetaY + 16, $tarjetaAncho, $tarjetaAlto, 56, $sombra);
        $this->rectanguloRedondeado($imagen, $tarjetaX, $tarjetaY, $tarjetaAncho, $tarjetaAlto, 56, $blanco);

        $fuenteTitulo = resource_path('fonts/Poppins-SemiBold.ttf');
        $fuenteTexto = resource_path('fonts/Poppins-Regular.ttf');
        $titulo = 'Dejanos tu opinión';
        $tamanoTitulo = 86.0;
        $lineas = [
            'Escaneá el código y contanos',
            'cómo te atendimos',
        ];
        $tamanoTexto = 46.0;
        $enlace = $this->textoEnlace();
        $tamanoEnlace = 40.0;

        $logo = $this->logo();
        $logoAncho = 760;
        $logoAlto = $logo instanceof GdImage
            ? (int) round(imagesy($logo) * ($logoAncho / imagesx($logo)))
            : 0;

        $matriz = $this->matriz();
        $modulos = $matriz->getSize();
        $rellenoMarco = 44;
        $ladoMaximo = $tarjetaAncho - 180 - ($rellenoMarco * 2);
        $modulo = max(8, min(28, (int) floor($ladoMaximo / $modulos)));
        $ladoQr = $modulo * $modulos;
        $altoTitulo = $this->alto($titulo, $fuenteTitulo, $tamanoTitulo);
        $altoLinea = $this->alto('Ay', $fuenteTexto, $tamanoTexto);
        $interlineado = $altoLinea + 16;
        $altoEnlace = $this->alto($enlace, $fuenteTexto, $tamanoEnlace);

        $altoBloque = $logoAlto
            + 68
            + $altoTitulo
            + 28
            + 14
            + 36
            + ($interlineado * count($lineas))
            + 56
            + $ladoQr
            + ($rellenoMarco * 2)
            + 48
            + $altoEnlace;

        $y = $tarjetaY + (int) max(72, ($tarjetaAlto - $altoBloque) / 2);
        $centro = (int) (self::ANCHO / 2);

        if ($logo instanceof GdImage) {
            $this->pegarLogo($imagen, $logo, $centro - (int) ($logoAncho / 2), $y, $logoAncho, $logoAlto);
            imagedestroy($logo);
            $y += $logoAlto + 68;
        }

        $this->texto($imagen, $titulo, $fuenteTitulo, $tamanoTitulo, $centro, $y, $this->color($imagen, self::COLOR_TITULO));
        $y += $altoTitulo + 28;

        $this->rectanguloRedondeado($imagen, $centro - 64, $y, 128, 14, 7, $acento);
        $y += 14 + 36;

        foreach ($lineas as $linea) {
            $this->texto($imagen, $linea, $fuenteTexto, $tamanoTexto, $centro, $y, $this->color($imagen, self::COLOR_TEXTO));
            $y += $interlineado;
        }

        $y += 40;

        $marcoLado = $ladoQr + ($rellenoMarco * 2);
        $marcoX = $centro - (int) ($marcoLado / 2);
        $this->rectanguloRedondeado($imagen, $marcoX, $y, $marcoLado, $marcoLado, 40, $marco);
        $this->dibujarQr($imagen, $matriz, $marcoX + $rellenoMarco, $y + $rellenoMarco, $modulo, $this->color($imagen, self::COLOR_QR), $blanco);
        $y += $marcoLado + 48;

        $this->texto($imagen, $enlace, $fuenteTexto, $tamanoEnlace, $centro, $y, $this->color($imagen, self::COLOR_ENLACE));

        $this->dibujarFranja($imagen);
    }

    private function matriz(): QRMatrix
    {
        $codigo = new QRCode(new QROptions([
            'eccLevel' => EccLevel::H,
            'quietzoneSize' => 4,
        ]));

        $codigo->addByteSegment($this->url());

        return $codigo->getQRMatrix();
    }

    private function dibujarQr(GdImage $imagen, QRMatrix $matriz, int $x, int $y, int $modulo, int $oscuro, int $claro): void
    {
        $lado = $matriz->getSize() * $modulo;
        imagefilledrectangle($imagen, $x, $y, $x + $lado - 1, $y + $lado - 1, $claro);

        for ($fila = 0; $fila < $matriz->getSize(); $fila++) {
            for ($columna = 0; $columna < $matriz->getSize(); $columna++) {
                if (! $matriz->check($columna, $fila)) {
                    continue;
                }

                $origenX = $x + ($columna * $modulo);
                $origenY = $y + ($fila * $modulo);
                imagefilledrectangle(
                    $imagen,
                    $origenX,
                    $origenY,
                    $origenX + $modulo - 1,
                    $origenY + $modulo - 1,
                    $oscuro,
                );
            }
        }
    }

    private function dibujarFranja(GdImage $imagen): void
    {
        $colores = ['3368c6', '00aaa6', '89b222', 'e48a00'];
        $alto = 72;
        $y = self::ALTO - $alto;
        $cantidad = count($colores);

        foreach ($colores as $indice => $hex) {
            $desde = (int) floor($indice * self::ANCHO / $cantidad);
            $hasta = (int) floor(($indice + 1) * self::ANCHO / $cantidad) - 1;
            imagefilledrectangle($imagen, $desde, $y, $hasta, self::ALTO - 1, $this->color($imagen, $hex));
        }
    }

    private function logo(): ?GdImage
    {
        $ruta = public_path('images/logo.png');

        if (! is_file($ruta)) {
            return null;
        }

        $contenido = file_get_contents($ruta);

        if ($contenido === false) {
            return null;
        }

        $imagen = @imagecreatefromstring($contenido);

        return $imagen instanceof GdImage ? $imagen : null;
    }

    private function pegarLogo(GdImage $destino, GdImage $logo, int $x, int $y, int $ancho, int $alto): void
    {
        $escalado = imagecreatetruecolor($ancho, $alto);

        if ($escalado === false) {
            return;
        }

        imagealphablending($escalado, false);
        imagesavealpha($escalado, true);
        $transparente = imagecolorallocatealpha($escalado, 0, 0, 0, 127);
        imagefilledrectangle($escalado, 0, 0, $ancho, $alto, $transparente);
        imagealphablending($escalado, true);
        imagecopyresampled(
            $escalado,
            $logo,
            0,
            0,
            0,
            0,
            $ancho,
            $alto,
            imagesx($logo),
            imagesy($logo),
        );

        imagecopy($destino, $escalado, $x, $y, 0, 0, $ancho, $alto);
        imagedestroy($escalado);
    }

    private function texto(GdImage $imagen, string $texto, string $fuente, float $tamano, int $centroX, int $arriba, int $color): void
    {
        $medidas = $this->medidas($texto, $fuente, $tamano);
        $x = $centroX - (int) round($medidas['ancho'] / 2);

        imagettftext($imagen, $tamano, 0, $x, $arriba + $medidas['ascenso'], $color, $fuente, $texto);
    }

    private function alto(string $texto, string $fuente, float $tamano): int
    {
        $medidas = $this->medidas($texto, $fuente, $tamano);

        return $medidas['ascenso'] + $medidas['descenso'];
    }

    /**
     * @return array{ancho: int, ascenso: int, descenso: int}
     */
    private function medidas(string $texto, string $fuente, float $tamano): array
    {
        $caja = imagettfbbox($tamano, 0, $fuente, $texto);

        if ($caja === false) {
            throw new \RuntimeException('No se pudo medir el texto del cartel.');
        }

        return [
            'ancho' => (int) abs($caja[2] - $caja[0]),
            'ascenso' => (int) abs($caja[7]),
            'descenso' => (int) abs($caja[1]),
        ];
    }

    private function rectanguloRedondeado(GdImage $imagen, int $x, int $y, int $ancho, int $alto, int $radio, int $color): void
    {
        $radio = min($radio, (int) floor($ancho / 2), (int) floor($alto / 2));

        imagefilledrectangle($imagen, $x + $radio, $y, $x + $ancho - $radio - 1, $y + $alto - 1, $color);
        imagefilledrectangle($imagen, $x, $y + $radio, $x + $ancho - 1, $y + $alto - $radio - 1, $color);
        imagefilledellipse($imagen, $x + $radio, $y + $radio, $radio * 2, $radio * 2, $color);
        imagefilledellipse($imagen, $x + $ancho - $radio - 1, $y + $radio, $radio * 2, $radio * 2, $color);
        imagefilledellipse($imagen, $x + $radio, $y + $alto - $radio - 1, $radio * 2, $radio * 2, $color);
        imagefilledellipse($imagen, $x + $ancho - $radio - 1, $y + $alto - $radio - 1, $radio * 2, $radio * 2, $color);
    }

    private function textoEnlace(): string
    {
        $partes = parse_url($this->url());
        $host = is_array($partes) ? ($partes['host'] ?? '') : '';
        $ruta = is_array($partes) ? ($partes['path'] ?? '') : '';

        if ($host === '') {
            return $this->url();
        }

        if ($ruta === '' || $ruta === '/') {
            return $host;
        }

        return $host.$ruta;
    }

    private function color(GdImage $imagen, string $hex): int
    {
        $hex = ltrim($hex, '#');
        $color = imagecolorallocate(
            $imagen,
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        );

        if ($color === false) {
            throw new \RuntimeException('No se pudo preparar el color del cartel.');
        }

        return $color;
    }

    /**
     * Agrega la resolución para que el PNG se imprima en A5 (148 × 210 mm).
     */
    private function conResolucionDeImpresion(string $png): string
    {
        $pixelesPorMetro = (int) round(300 / 0.0254);
        $datos = pack('NNc', $pixelesPorMetro, $pixelesPorMetro, 1);
        $chunk = pack('N', 9).'pHYs'.$datos.pack('N', crc32('pHYs'.$datos));
        $resultado = substr($png, 0, 8);
        $offset = 8;
        $largo = strlen($png);

        while ($offset + 12 <= $largo) {
            $longitud = unpack('N', substr($png, $offset, 4))[1];
            $tipo = substr($png, $offset + 4, 4);
            $fin = $offset + 12 + $longitud;

            if ($tipo !== 'pHYs') {
                $resultado .= substr($png, $offset, $fin - $offset);
            }

            if ($tipo === 'IHDR') {
                $resultado .= $chunk;
            }

            if ($tipo === 'IEND') {
                break;
            }

            $offset = $fin;
        }

        return $resultado;
    }
}
