<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Exceptions\ArchivoEnUso;
use App\Models\AuditLog;
use App\Models\Cms\Medio;
use App\Models\FileMedia;
use App\Models\TipoDocumentoPublicable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * F7.3b · Mediateca del CMS sobre `file_media`.
 *
 * Se prueba que subir un archivo use el servicio central de archivos (validación, hash, disco), que la ficha editorial
 * quede aparte, que el mismo archivo no se repita en un sitio, que lo que está en uso no se elimine y que `file_media` sepa
 * que la ficha existe, para que su limpieza no lo borre.
 */
final class MediatecaCmsTest extends TestCase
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

    private function rutaMedios(): string
    {
        return "/api/v1/panel/cms/sitios/{$this->sitio->uuid}/medios";
    }

    /** Un archivo real en disco: el detector de tipos mira sus bytes, como en producción. */
    private function archivoReal(string $nombre, string $contenido): UploadedFile
    {
        $ruta = (string) tempnam(sys_get_temp_dir(), 'md');
        file_put_contents($ruta, $contenido);

        return new UploadedFile($ruta, $nombre, null, null, true);
    }

    private function png(string $nombre = 'fachada.png'): UploadedFile
    {
        return $this->archivoReal($nombre, (string) base64_decode(self::PNG_DE_UN_PIXEL, true));
    }

    /**
     * @param  array<string, mixed>  $campos
     */
    private function subir(User $usuario, UploadedFile $archivo, array $campos = []): string
    {
        $campos += ['alt_defecto' => 'Texto alternativo de prueba'];

        return (string) $this->actingAs($usuario)->post($this->rutaMedios(), ['archivo' => $archivo] + $campos, ['Accept' => 'application/json'])
            ->assertCreated()->json('data.uuid');
    }

    public function test_sin_permisos_de_archivos_no_se_ve_ni_se_sube_nada(): void
    {
        $sinPermisos = $this->usuarioCon([]);

        $this->actingAs($sinPermisos)->getJson($this->rutaMedios())->assertForbidden();
        $this->actingAs($sinPermisos)->post($this->rutaMedios(), ['archivo' => $this->png()], ['Accept' => 'application/json'])->assertForbidden();
        $this->assertSame(0, FileMedia::query()->count());
    }

    public function test_una_imagen_se_guarda_en_file_media_y_su_ficha_apunta_a_ella(): void
    {
        $gestor = $this->gestor();

        $respuesta = $this->actingAs($gestor)->post($this->rutaMedios(), [
            'archivo' => $this->png(),
            'alt_defecto' => 'Fachada de la alcaldía',
            'credito' => 'Oficina de prensa',
            'licencia' => 'CC BY 4.0',
        ], ['Accept' => 'application/json'])->assertCreated()
            ->assertJsonPath('data.nombre', 'fachada')
            ->assertJsonPath('data.tipo.codigo', 'imagen')
            ->assertJsonPath('data.ancho_px', 1)
            ->assertJsonPath('data.alto_px', 1)
            ->assertJsonPath('data.alt_defecto', 'Fachada de la alcaldía')
            ->assertJsonPath('data.archivo.mime', 'image/png');

        $archivo = FileMedia::query()->where('uuid', $respuesta->json('data.archivo.uuid'))->firstOrFail();
        $this->assertSame(FileMedia::USO_IMAGEN, $archivo->uso);
        $this->assertSame($gestor->id, $archivo->subido_por);
        Storage::disk($archivo->disk)->assertExists($archivo->path);
        $this->assertSame($archivo->uuid, Medio::query()->where('uuid', $respuesta->json('data.uuid'))->value('file_media_uuid'));
    }

    public function test_un_documento_de_datos_abiertos_queda_como_documento(): void
    {
        $respuesta = $this->actingAs($this->gestor())
            ->post($this->rutaMedios(), ['archivo' => $this->archivoReal('contratos.csv', "id,valor\n1,100\n"), 'nombre' => 'Contratos 2026'], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.tipo.codigo', 'documento')->assertJsonPath('data.nombre', 'Contratos 2026');

        $this->assertSame(FileMedia::USO_DOCUMENTO, FileMedia::query()->where('uuid', $respuesta->json('data.archivo.uuid'))->value('uso'));
    }

    public function test_el_mismo_archivo_no_se_sube_dos_veces_al_mismo_sitio(): void
    {
        $gestor = $this->gestor();
        $this->subir($gestor, $this->png('uno.png'));

        $this->actingAs($gestor)->post($this->rutaMedios(), ['archivo' => $this->png('otro-nombre.png')], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors(['archivo']);
        $this->assertSame(1, FileMedia::query()->count());
        $this->assertSame(1, Medio::query()->count());
    }

    public function test_un_tipo_no_permitido_o_un_idioma_inexistente_se_rechazan_sin_dejar_archivos_sueltos(): void
    {
        $gestor = $this->gestor();

        $this->actingAs($gestor)->post($this->rutaMedios(), ['archivo' => $this->archivoReal('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors(['archivo']);
        $this->actingAs($gestor)->post($this->rutaMedios(), ['archivo' => $this->png(), 'idioma' => 'xx-XX'], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors(['idioma']);
        $this->assertSame(0, FileMedia::query()->count());
    }

    public function test_lista_con_busqueda_por_nombre_o_texto_alternativo_y_filtro_por_tipo(): void
    {
        $gestor = $this->gestor();
        $this->subir($gestor, $this->png('escudo.png'), ['alt_defecto' => 'Escudo oficial']);
        $this->subir($gestor, $this->archivoReal('plan.csv', "a,b\n1,2\n"), ['nombre' => 'Plan de acción']);

        $this->actingAs($gestor)->getJson($this->rutaMedios())->assertOk()->assertJsonPath('meta.total', 2);
        $this->actingAs($gestor)->getJson($this->rutaMedios().'?q=oficial')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.nombre', 'escudo');
        $this->actingAs($gestor)->getJson($this->rutaMedios().'?tipo=documento')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.nombre', 'Plan de acción');
        $this->actingAs($gestor)->getJson($this->rutaMedios().'?q=100%25')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_edita_la_ficha_pero_no_el_archivo(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->subir($gestor, $this->png());
        $ruta = "/api/v1/panel/cms/medios/{$uuid}";

        $this->actingAs($gestor)->patchJson($ruta, ['nombre' => 'Escudo', 'alt_defecto' => 'Escudo de la ciudad', 'credito' => 'Archivo', 'licencia' => 'CC0', 'idioma' => 'es-CO', 'es_publico' => false])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Escudo')
            ->assertJsonPath('data.idioma', 'es-CO')
            ->assertJsonPath('data.es_publico', false);
        $this->actingAs($gestor)->patchJson($ruta, ['idioma' => 'xx-XX'])->assertUnprocessable()->assertJsonValidationErrors(['idioma']);
        $this->actingAs($gestor)->patch($ruta, ['archivo' => $this->png('nuevo.png')], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors(['archivo']);
    }

    public function test_editar_la_ficha_exige_archivos_editar_y_no_basta_con_archivos_crear(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->subir($gestor, $this->png());
        $ruta = "/api/v1/panel/cms/medios/{$uuid}";
        $soloSube = $this->usuarioCon(['archivos.ver', 'archivos.crear']);

        $this->actingAs($soloSube)->patchJson($ruta, ['nombre' => 'Otro'])->assertForbidden();
        $this->actingAs($this->usuarioCon(['archivos.ver', 'archivos.editar']))->patchJson($ruta, ['nombre' => 'Otro'])->assertOk();
    }

    public function test_el_detalle_dice_donde_se_usa_y_lo_que_se_usa_no_se_elimina(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->subir($gestor, $this->png());
        $ruta = "/api/v1/panel/cms/medios/{$uuid}";
        $this->actingAs($gestor)->getJson($ruta)->assertOk()->assertJsonPath('data.usos', []);

        $version = $this->versionEn('borrador');
        $medioId = (int) Medio::query()->where('uuid', $uuid)->value('id');
        DB::table('cms.pagina_version')->where('id', $version->id)->update(['seo_imagen_id' => $medioId]);

        $this->actingAs($gestor)->getJson($ruta)->assertOk()
            ->assertJsonPath('data.usos.0.tabla', 'pagina_version')
            ->assertJsonPath('data.usos.0.columna', 'seo_imagen_id')
            ->assertJsonPath('data.usos.0.cantidad', 1);
        $this->actingAs($gestor)->deleteJson($ruta)->assertConflict();
        $this->assertSame(1, Medio::query()->count());
    }

    public function test_un_bloque_de_imagen_cuenta_como_uso_del_medio(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->subir($gestor, $this->png());
        $version = $this->versionEn('borrador');

        $this->actingAs($this->personaCon(['editor']))
            ->postJson("/api/v1/panel/cms/versiones/{$version->uuid}/bloques", ['tipo' => 'imagen', 'region' => 'principal', 'contenido' => ['medio_uuid' => $uuid, 'alt' => 'Fachada']])
            ->assertCreated();

        $this->actingAs($gestor)->getJson("/api/v1/panel/cms/medios/{$uuid}")->assertOk()->assertJsonPath('data.usos.0.tabla', 'bloque_medio');
        $this->actingAs($gestor)->deleteJson("/api/v1/panel/cms/medios/{$uuid}")->assertConflict();
    }

    public function test_eliminar_un_medio_sin_uso_borra_la_ficha_y_el_archivo(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->subir($gestor, $this->png());
        $archivo = FileMedia::query()->firstOrFail();

        $this->actingAs($gestor)->deleteJson("/api/v1/panel/cms/medios/{$uuid}")->assertOk();

        $this->assertSame(0, Medio::query()->count());
        $this->assertSame(0, FileMedia::query()->count());
        Storage::disk($archivo->disk)->assertMissing($archivo->path);
    }

    public function test_si_otro_lugar_usa_el_archivo_solo_se_quita_la_ficha(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->subir($gestor, $this->png());
        $archivo = FileMedia::query()->firstOrFail();
        DB::table('doc.documento')->insert([
            'slug' => 'foto', 'titulo' => 'Foto', 'tipo_id' => TipoDocumentoPublicable::query()->where('codigo', 'informe')->value('id'),
            'subseccion' => 1, 'archivo_uuid' => $archivo->uuid,
        ]);

        $this->actingAs($gestor)->deleteJson("/api/v1/panel/cms/medios/{$uuid}")->assertOk();

        $this->assertSame(0, Medio::query()->count());
        $this->assertSame(1, FileMedia::query()->count());
        Storage::disk($archivo->disk)->assertExists($archivo->path);
    }

    public function test_file_media_sabe_que_la_ficha_existe_y_no_borra_el_archivo(): void
    {
        $this->subir($this->gestor(), $this->png());
        $archivo = FileMedia::query()->firstOrFail();

        $this->assertTrue($archivo->enUso());
        $this->expectException(ArchivoEnUso::class);
        $archivo->deleteFully();
    }

    public function test_crear_actualizar_y_eliminar_quedan_en_la_auditoria(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->subir($gestor, $this->png());
        $this->actingAs($gestor)->patchJson("/api/v1/panel/cms/medios/{$uuid}", ['credito' => 'Prensa'])->assertOk();
        $this->actingAs($gestor)->deleteJson("/api/v1/panel/cms/medios/{$uuid}")->assertOk();

        foreach (['medio_creado', 'medio_actualizado', 'medio_eliminado'] as $accion) {
            $this->assertSame(1, AuditLog::query()->where('accion', $accion)->where('causer_id', $gestor->id)->count(), $accion);
        }
    }
}
