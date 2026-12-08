<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\Cms\Medio;
use App\Models\Cms\MedioVariante;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Variantes responsivas de las imágenes de la mediateca (auditoría de Mediateca, A-3; RF-F7-07).
 *
 * Al subir una imagen se generan, con GD, variantes más angostas en WebP (320, 768 y 1280 px) que el sitio ofrece en `srcset`. Nunca
 * se agranda una imagen y un fallo al generarlas no impide la subida. Las variantes se sirven solo mientras el medio es público y activo.
 */
final class MediatecaVariantesTest extends TestCase
{
    use ConSitioDePrueba;
    use ConVersionesDePrueba;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararElCms();
        $this->prepararLaPagina();
        Storage::fake((string) config('filesystems.default'));
    }

    private function gestor(): User
    {
        return $this->usuarioCon(['archivos.ver', 'archivos.crear', 'archivos.editar', 'archivos.eliminar']);
    }

    private function rutaMedios(): string
    {
        return "/api/v1/panel/cms/sitios/{$this->sitio->uuid}/medios";
    }

    /** Una imagen real del tamaño pedido, con un degradado para que no comprima a nada. */
    private function imagen(int $ancho, int $alto, string $formato = 'png', string $nombre = 'foto'): UploadedFile
    {
        $lienzo = imagecreatetruecolor(max(1, $ancho), max(1, $alto));
        for ($x = 0; $x < $ancho; $x += 20) {
            imagefilledrectangle($lienzo, $x, 0, $x + 10, $alto, (int) imagecolorallocate($lienzo, $x % 255, ($x * 3) % 255, 120));
        }
        $ruta = (string) tempnam(sys_get_temp_dir(), 'va');
        match ($formato) {
            'jpeg' => imagejpeg($lienzo, $ruta),
            'gif' => imagegif($lienzo, $ruta),
            default => imagepng($lienzo, $ruta),
        };

        return new UploadedFile($ruta, "{$nombre}.{$formato}", null, null, true);
    }

    /** @param array<string, mixed> $campos */
    private function subir(User $gestor, UploadedFile $archivo, array $campos = []): string
    {
        return (string) $this->actingAs($gestor)
            ->post($this->rutaMedios(), ['archivo' => $archivo] + $campos + ['alt_defecto' => 'Foto', 'es_publico' => true], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.uuid');
    }

    public function test_una_imagen_ancha_genera_tres_variantes_webp_guardadas_junto_al_original(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->subir($gestor, $this->imagen(1600, 1000));

        $medio = Medio::query()->where('uuid', $uuid)->firstOrFail();
        $variantes = $medio->variantes;
        $this->assertSame(['320w', '768w', '1280w'], $variantes->pluck('sufijo')->all());
        $this->assertSame([320, 768, 1280], $variantes->pluck('ancho_px')->map(fn ($a): int => (int) $a)->all());
        foreach ($variantes as $variante) {
            $this->assertSame('webp', $variante->formato);
            $this->assertSame((int) round($variante->ancho_px * 1000 / 1600), $variante->alto_px, 'conserva la proporción');
            Storage::disk($medio->archivo->disk)->assertExists($variante->ruta);
            $this->assertSame($variante->bytes, Storage::disk($medio->archivo->disk)->size($variante->ruta));
            $info = getimagesizefromstring((string) Storage::disk($medio->archivo->disk)->get($variante->ruta)) ?: [];
            $this->assertSame([$variante->ancho_px, 'image/webp'], [$info[0] ?? null, $info['mime'] ?? null]);
        }
    }

    public function test_la_ficha_lista_sus_variantes_en_el_panel(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->subir($gestor, $this->imagen(900, 600));

        $this->actingAs($gestor)->getJson("/api/v1/panel/cms/medios/{$uuid}")->assertOk()
            ->assertJsonPath('data.variantes.0.sufijo', '320w')
            ->assertJsonPath('data.variantes.1.sufijo', '768w')
            ->assertJsonCount(2, 'data.variantes');
    }

    public function test_nunca_se_agranda_una_imagen(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->subir($gestor, $this->imagen(300, 200));

        $this->assertSame(0, MedioVariante::query()->count());
        $this->actingAs($gestor)->getJson("/api/v1/panel/cms/medios/{$uuid}")->assertOk()->assertJsonPath('data.variantes', []);
    }

    public function test_un_gif_y_un_documento_no_generan_variantes_y_la_subida_funciona(): void
    {
        $gestor = $this->gestor();
        $this->subir($gestor, $this->imagen(1600, 1000, 'gif', 'animado'));
        $ruta = (string) tempnam(sys_get_temp_dir(), 'va');
        file_put_contents($ruta, "a,b\n1,2\n");
        $this->subir($gestor, new UploadedFile($ruta, 'datos.csv', null, null, true));

        $this->assertSame(0, MedioVariante::query()->count());
        $this->assertSame(2, Medio::query()->count());
    }

    public function test_un_jpeg_tambien_genera_variantes(): void
    {
        $uuid = $this->subir($this->gestor(), $this->imagen(1400, 700, 'jpeg'));

        $this->assertSame(['320w', '768w', '1280w'], Medio::query()->where('uuid', $uuid)->firstOrFail()->variantes->pluck('sufijo')->all());
    }

    public function test_una_variante_se_sirve_al_publico_con_su_tipo_y_cache(): void
    {
        $uuid = $this->subir($this->gestor(), $this->imagen(1600, 1000));

        $respuesta = $this->get("/api/v1/cms/medios/{$uuid}/variantes/768w")->assertOk();
        $this->assertSame('image/webp', $respuesta->headers->get('Content-Type'));
        $this->assertNotNull($respuesta->headers->get('ETag'));
        $this->assertStringContainsString('public', (string) $respuesta->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $respuesta->headers->get('X-Content-Type-Options'));
        $this->assertSame(768, (getimagesizefromstring($respuesta->streamedContent()) ?: [])[0] ?? null);
    }

    public function test_no_se_sirve_una_variante_de_un_medio_privado_ni_retirado_ni_inexistente(): void
    {
        $gestor = $this->gestor();
        $privado = $this->subir($gestor, $this->imagen(1600, 1000, 'png', 'privada'), ['es_publico' => false]);
        $publico = $this->subir($gestor, $this->imagen(1500, 900, 'png', 'publica'));

        $this->get("/api/v1/cms/medios/{$privado}/variantes/320w")->assertNotFound();
        $this->get("/api/v1/cms/medios/{$publico}/variantes/320w")->assertOk();
        $this->get("/api/v1/cms/medios/{$publico}/variantes/999w")->assertNotFound();
        $this->get("/api/v1/cms/medios/{$publico}/variantes/grande")->assertNotFound();
        $this->get('/api/v1/cms/medios/'.fake()->uuid().'/variantes/320w')->assertNotFound();

        $this->actingAs($gestor)->postJson("/api/v1/panel/cms/medios/{$publico}/retirar", ['motivo_retiro' => 'Pausada'])->assertOk();
        $this->get("/api/v1/cms/medios/{$publico}/variantes/320w")->assertNotFound();
        $this->actingAs($gestor)->postJson("/api/v1/panel/cms/medios/{$publico}/reactivar")->assertOk();
        $this->get("/api/v1/cms/medios/{$publico}/variantes/320w")->assertOk();
    }

    public function test_una_imagen_con_transparencia_la_conserva_en_las_variantes(): void
    {
        $lienzo = imagecreatetruecolor(1000, 500);
        imagealphablending($lienzo, false);
        imagesavealpha($lienzo, true);
        imagefill($lienzo, 0, 0, (int) imagecolorallocatealpha($lienzo, 255, 0, 0, 127));
        $ruta = (string) tempnam(sys_get_temp_dir(), 'va');
        imagepng($lienzo, $ruta);
        $uuid = $this->subir($this->gestor(), new UploadedFile($ruta, 'logo.png', null, null, true));

        $variante = Medio::query()->where('uuid', $uuid)->firstOrFail()->variantes->firstOrFail();
        $copia = imagecreatefromstring((string) Storage::disk(Medio::query()->where('uuid', $uuid)->firstOrFail()->archivo->disk)->get($variante->ruta));
        $this->assertNotFalse($copia);
        $this->assertGreaterThan(0, (imagecolorat($copia, 5, 5) >> 24) & 0x7F, 'el píxel sigue siendo transparente');
    }

    public function test_el_comando_completa_las_imagenes_anteriores_y_se_puede_repetir(): void
    {
        $uuid = $this->subir($this->gestor(), $this->imagen(1600, 1000));
        $medio = Medio::query()->where('uuid', $uuid)->firstOrFail();
        foreach ($medio->variantes as $variante) {
            Storage::disk($medio->archivo->disk)->delete($variante->ruta);
        }
        DB::table('cms.medio_variante')->delete();

        $this->assertSame(0, Artisan::call('medios:generar-variantes'));
        $this->assertSame(3, MedioVariante::query()->count());
        $this->assertSame(0, Artisan::call('medios:generar-variantes'));
        $this->assertSame(3, MedioVariante::query()->count(), 'no duplica lo que ya existe');
        Storage::disk($medio->archivo->disk)->assertExists("file_media/variantes/{$uuid}/320w.webp");
    }
}
