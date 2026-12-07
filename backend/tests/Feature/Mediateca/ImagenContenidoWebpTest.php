<?php

declare(strict_types=1);

namespace Tests\Feature\Mediateca;

use App\Exceptions\ImagenNoDecodificable;
use App\Models\User;
use App\Support\Acceso\CatalogoPermisos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * La imagen que el editor inserta en el contenido, cuando llega como WebP.
 */
final class ImagenContenidoWebpTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo([...CatalogoPermisos::de('noticias'), 'archivos.ver']);

        return $usuario;
    }

    private function webpFijo(): string
    {
        $lienzo = imagecreatetruecolor(4, 4);
        ob_start();
        imagewebp($lienzo, null, IMG_WEBP_LOSSLESS);

        return (string) ob_get_clean();
    }

    /**
     * Un WebP animado de dos cuadros: el fragmento `VP8X` lleva la bandera de animación (0x02).
     */
    private function webpAnimado(): string
    {
        $cuadro = substr($this->webpFijo(), 12);
        $fragmento = static fn (string $tipo, string $datos): string => $tipo.pack('V', strlen($datos)).$datos.(strlen($datos) % 2 === 1 ? "\x00" : '');
        $medida = static fn (int $valor): string => substr(pack('V', $valor), 0, 3);
        $anmf = $fragmento('ANMF', $medida(0).$medida(0).$medida(3).$medida(3).$medida(100)."\x00".$cuadro);
        $cuerpo = 'WEBP'
            .$fragmento('VP8X', "\x02\x00\x00\x00".$medida(3).$medida(3))
            .$fragmento('ANIM', "\x00\x00\x00\x00\x00\x00")
            .$anmf.$anmf;

        return 'RIFF'.pack('V', strlen($cuerpo)).$cuerpo;
    }

    public function test_un_webp_animado_se_rechaza_con_422_y_no_con_500(): void
    {
        $this->actingAs($this->editor())->postJson('/api/v1/panel/contenido/imagenes', [
            'imagen' => UploadedFile::fake()->createWithContent('animado.webp', $this->webpAnimado()),
            'alt' => 'Descripción',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.imagen.0', ImagenNoDecodificable::MENSAJE);
    }

    public function test_un_webp_fijo_se_sigue_aceptando(): void
    {
        $this->actingAs($this->editor())->postJson('/api/v1/panel/contenido/imagenes', [
            'imagen' => UploadedFile::fake()->createWithContent('fijo.webp', $this->webpFijo()),
            'alt' => 'Descripción',
        ])->assertCreated();
    }
}
