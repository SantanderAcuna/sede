<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\Cms\Medio;
use App\Models\FileMedia;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Retirar un medio en vez de borrarlo (auditoría de Mediateca, A-2).
 *
 * Retirar guarda cuándo y por qué, conserva la ficha y el archivo, saca el medio de lo que se sirve al público y se puede
 * deshacer. Un medio que una página, un bloque o una noticia usan no se retira.
 */
final class MediatecaRetiroTest extends TestCase
{
    use ConSitioDePrueba;
    use ConVersionesDePrueba;
    use RefreshDatabase;

    private const PNG_DE_UN_PIXEL = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGNgYGD4DwABBAEAHnOcQAAAAABJRU5ErkJggg==';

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

    private function rutaMedios(string $consulta = ''): string
    {
        return "/api/v1/panel/cms/sitios/{$this->sitio->uuid}/medios".($consulta === '' ? '' : '?'.$consulta);
    }

    private function rutaDe(string $uuid, string $accion = ''): string
    {
        return "/api/v1/panel/cms/medios/{$uuid}".($accion === '' ? '' : "/{$accion}");
    }

    private function subirPublico(User $gestor, string $variante = 'a'): string
    {
        $ruta = (string) tempnam(sys_get_temp_dir(), 'md');
        file_put_contents($ruta, (string) base64_decode(self::PNG_DE_UN_PIXEL, true).$variante);

        return (string) $this->actingAs($gestor)
            ->post($this->rutaMedios(), ['archivo' => new UploadedFile($ruta, "foto-{$variante}.png", null, null, true), 'alt_defecto' => 'Foto', 'es_publico' => true], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.uuid');
    }

    public function test_retirar_guarda_cuando_y_por_que_y_conserva_la_ficha_y_el_archivo(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->subirPublico($gestor);
        $archivo = FileMedia::query()->firstOrFail();

        $this->actingAs($gestor)->postJson($this->rutaDe($uuid, 'retirar'), ['motivo_retiro' => '  Imagen reemplazada por una nueva  '])->assertOk()
            ->assertJsonPath('data.motivo_retiro', 'Imagen reemplazada por una nueva');

        $medio = Medio::query()->where('uuid', $uuid)->firstOrFail();
        $this->assertNotNull($medio->retirado_en);
        $this->assertSame($gestor->id, (int) Medio::query()->where('uuid', $uuid)->value('updated_by'));
        $this->assertSame(1, FileMedia::query()->count());
        Storage::disk($archivo->disk)->assertExists($archivo->path);
        $this->actingAs($gestor)->getJson($this->rutaDe($uuid))->assertOk()->assertJsonPath('data.motivo_retiro', 'Imagen reemplazada por una nueva');
    }

    public function test_el_motivo_es_obligatorio(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->subirPublico($gestor);

        foreach ([[], ['motivo_retiro' => ''], ['motivo_retiro' => '   '], ['motivo_retiro' => 'ab'], ['motivo_retiro' => str_repeat('x', 501)]] as $cuerpo) {
            $this->actingAs($gestor)->postJson($this->rutaDe($uuid, 'retirar'), $cuerpo)->assertStatus(422)->assertJsonValidationErrors(['motivo_retiro']);
        }
        $this->assertNull(Medio::query()->value('retirado_en'));
    }

    public function test_un_medio_retirado_deja_de_servirse_al_publico_y_al_reactivarlo_vuelve(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->subirPublico($gestor);

        $this->getJson("/api/v1/cms/medios/{$uuid}/archivo")->assertOk();
        $this->actingAs($gestor)->postJson($this->rutaDe($uuid, 'retirar'), ['motivo_retiro' => 'Ya no corresponde'])->assertOk();
        $this->getJson("/api/v1/cms/medios/{$uuid}/archivo")->assertNotFound();

        $this->actingAs($gestor)->postJson($this->rutaDe($uuid, 'reactivar'))->assertOk()
            ->assertJsonPath('data.retirado_en', null)->assertJsonPath('data.motivo_retiro', null);
        $this->getJson("/api/v1/cms/medios/{$uuid}/archivo")->assertOk();
    }

    public function test_la_lista_muestra_los_activos_y_con_retirados_solo_los_retirados(): void
    {
        $gestor = $this->gestor();
        $activo = $this->subirPublico($gestor, 'a');
        $retirado = $this->subirPublico($gestor, 'b');
        $this->actingAs($gestor)->postJson($this->rutaDe($retirado, 'retirar'), ['motivo_retiro' => 'Duplicada'])->assertOk();

        $this->assertSame([$activo], $this->actingAs($gestor)->getJson($this->rutaMedios())->assertOk()->json('data.*.uuid'));
        $this->assertSame([$retirado], $this->actingAs($gestor)->getJson($this->rutaMedios('retirados=1'))->assertOk()->json('data.*.uuid'));
        $this->assertSame([$activo], $this->actingAs($gestor)->getJson($this->rutaMedios('retirados=0'))->assertOk()->json('data.*.uuid'));
        // El panel envía `true`/`false` (axios serializa así un booleano); debe valer igual que `1`/`0`.
        $this->assertSame([$retirado], $this->actingAs($gestor)->getJson($this->rutaMedios('retirados=true'))->assertOk()->json('data.*.uuid'));
        $this->assertSame([$activo], $this->actingAs($gestor)->getJson($this->rutaMedios('retirados=false'))->assertOk()->json('data.*.uuid'));
        foreach (['quizá', 'si', 'TRUE', '2'] as $invalido) {
            $this->actingAs($gestor)->getJson($this->rutaMedios('retirados='.rawurlencode($invalido)))->assertStatus(422)->assertJsonValidationErrors(['retirados']);
        }
    }

    public function test_un_medio_en_uso_no_se_retira(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->subirPublico($gestor);
        $version = $this->versionEn('borrador');
        DB::table('cms.pagina_version')->where('id', $version->id)->update(['seo_imagen_id' => (int) Medio::query()->where('uuid', $uuid)->value('id')]);

        $this->actingAs($gestor)->postJson($this->rutaDe($uuid, 'retirar'), ['motivo_retiro' => 'Probar'])->assertConflict()
            ->assertJsonPath('message', 'El medio se usa en 1 lugar(es) y no se puede retirar. Quítalo de ellos primero.');
        $this->assertNull(Medio::query()->value('retirado_en'));
    }

    public function test_retirar_dos_veces_o_reactivar_un_activo_es_conflicto(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->subirPublico($gestor);

        $this->actingAs($gestor)->postJson($this->rutaDe($uuid, 'reactivar'))->assertConflict()->assertJsonPath('message', 'El medio no está retirado.');
        $this->actingAs($gestor)->postJson($this->rutaDe($uuid, 'retirar'), ['motivo_retiro' => 'Primera vez'])->assertOk();
        $this->actingAs($gestor)->postJson($this->rutaDe($uuid, 'retirar'), ['motivo_retiro' => 'Segunda vez'])->assertConflict()->assertJsonPath('message', 'El medio ya está retirado.');
        $this->assertSame('Primera vez', Medio::query()->value('motivo_retiro'), 'el segundo intento no pisa el motivo');
    }

    public function test_subir_de_nuevo_un_archivo_retirado_dice_que_hay_que_reactivarlo(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->subirPublico($gestor);
        $this->actingAs($gestor)->postJson($this->rutaDe($uuid, 'retirar'), ['motivo_retiro' => 'Pausada'])->assertOk();

        $ruta = (string) tempnam(sys_get_temp_dir(), 'md');
        file_put_contents($ruta, (string) base64_decode(self::PNG_DE_UN_PIXEL, true).'a');
        $this->actingAs($gestor)->post($this->rutaMedios(), ['archivo' => new UploadedFile($ruta, 'otra.png', null, null, true), 'alt_defecto' => 'Foto'], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonPath('errors.archivo.0', 'Este archivo ya está en la mediateca, retirado, como «foto-a». Reactívalo en lugar de subirlo otra vez.');
    }

    public function test_exige_archivos_eliminar_y_ya_no_existe_el_borrado(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->subirPublico($gestor);
        $sinPermiso = $this->usuarioCon(['archivos.ver', 'archivos.crear', 'archivos.editar']);

        $this->actingAs($sinPermiso)->postJson($this->rutaDe($uuid, 'retirar'), ['motivo_retiro' => 'No puedo'])->assertForbidden();
        $this->actingAs($sinPermiso)->postJson($this->rutaDe($uuid, 'reactivar'))->assertForbidden();
        $this->actingAs($gestor)->deleteJson($this->rutaDe($uuid))->assertStatus(405);
        $this->assertSame(1, Medio::query()->count());
    }

    public function test_la_base_rechaza_un_retiro_sin_motivo(): void
    {
        $this->subirPublico($this->gestor());

        $this->expectException(QueryException::class);
        DB::table('cms.medio')->update(['retirado_en' => now(), 'motivo_retiro' => '  ']);
    }
}
