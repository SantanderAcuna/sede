<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Imagenes;

use App\Support\Imagenes\AdaptadorDeBanner;
use PHPUnit\Framework\TestCase;

/**
 * Cómo se reconoce un WebP animado, sin depender de lo que GD sepa decodificar.
 *
 * Se arman solo las cabeceras: lo que importa es la bandera del fragmento `VP8X`.
 */
final class AdaptadorDeBannerWebpTest extends TestCase
{
    /**
     * Cabecera RIFF/WEBP con un fragmento `VP8X` cuya primera bandera es la dada.
     *
     * @param  int<0, 255>  $bandera  Primer byte de banderas del fragmento (0x02 es la de animación).
     */
    private function webpConBandera(int $bandera): string
    {
        $vp8x = 'VP8X'.pack('V', 10).chr($bandera)."\x00\x00\x00"."\x03\x00\x00"."\x03\x00\x00";

        return 'RIFF'.pack('V', 4 + strlen($vp8x)).'WEBP'.$vp8x;
    }

    public function test_la_bandera_de_animacion_lo_marca_como_animado(): void
    {
        $this->assertTrue(AdaptadorDeBanner::esWebpAnimado($this->webpConBandera(0x02)));
    }

    public function test_otras_banderas_sin_animacion_no_lo_marcan(): void
    {
        // 0x10 es la de transparencia: un WebP fijo con alfa no es animado.
        $this->assertFalse(AdaptadorDeBanner::esWebpAnimado($this->webpConBandera(0x10)));
    }

    public function test_la_animacion_junto_a_otras_banderas_sigue_marcandolo(): void
    {
        $this->assertTrue(AdaptadorDeBanner::esWebpAnimado($this->webpConBandera(0x12)));
    }

    public function test_un_webp_simple_sin_vp8x_no_es_animado(): void
    {
        $simple = 'RIFF'.pack('V', 16).'WEBP'.'VP8L'.pack('V', 5)."\x2f\x00\x00\x00\x00";

        $this->assertFalse(AdaptadorDeBanner::esWebpAnimado($simple));
    }

    public function test_un_archivo_demasiado_corto_no_es_animado(): void
    {
        $this->assertFalse(AdaptadorDeBanner::esWebpAnimado('RIFF'));
    }
}
