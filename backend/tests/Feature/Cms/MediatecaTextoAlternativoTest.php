<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\Cms\Medio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * El texto alternativo de la mediateca (auditoría de Mediateca, A-1; WCAG 1.1.1).
 *
 * Una imagen necesita texto alternativo o declararse decorativa, al crear y al editar. Los documentos no lo necesitan. Las imágenes que
 * ya existían sin texto alternativo no se tocan en la base de datos: la regla se les aplica cuando alguien edita su ficha.
 */
final class MediatecaTextoAlternativoTest extends TestCase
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
        return $this->usuarioCon(['archivos.ver', 'archivos.crear', 'archivos.editar']);
    }

    private function ruta(string $sufijo = ''): string
    {
        return "/api/v1/panel/cms/sitios/{$this->sitio->uuid}/medios".$sufijo;
    }

    private function rutaDeMedio(string $uuid): string
    {
        return "/api/v1/panel/cms/medios/{$uuid}";
    }

    /** Un PNG real en disco: el detector de tipos mira sus bytes, como en producción. */
    private function png(string $nombre): UploadedFile
    {
        $ruta = (string) tempnam(sys_get_temp_dir(), 'md');
        file_put_contents($ruta, (string) base64_decode(self::PNG_DE_UN_PIXEL, true));

        return new UploadedFile($ruta, $nombre, null, null, true);
    }

    /**
     * @param  array<string, mixed>  $campos
     * @return TestResponse<Response>
     */
    private function subirImagen(User $usuario, array $campos = [], string $nombre = 'foto.png'): TestResponse
    {
        return $this->actingAs($usuario)->post($this->ruta(), ['archivo' => $this->png($nombre)] + $campos, ['Accept' => 'application/json']);
    }

    public function test_una_imagen_sin_texto_alternativo_ni_marca_de_decorativa_se_rechaza_al_crear(): void
    {
        $gestor = $this->gestor();

        $this->subirImagen($gestor)->assertStatus(422)->assertJsonValidationErrors(['alt_defecto'])
            ->assertJsonPath('errors.alt_defecto.0', 'Describe la imagen o márcala como decorativa.');
        $this->subirImagen($gestor, ['alt_defecto' => '   '])->assertStatus(422)->assertJsonValidationErrors(['alt_defecto']);
        $this->subirImagen($gestor, ['alt_defecto' => '', 'es_decorativo' => false])->assertStatus(422)->assertJsonValidationErrors(['alt_defecto']);
        $this->assertSame(0, Medio::query()->count(), 'una imagen rechazada no deja ficha');
        $this->assertSame([], Storage::disk((string) config('filesystems.default'))->allFiles(), 'ni archivo suelto');
    }

    public function test_una_imagen_con_texto_alternativo_se_crea_y_no_es_decorativa(): void
    {
        $this->subirImagen($this->gestor(), ['alt_defecto' => '  Escudo de la alcaldía  '])->assertCreated()
            ->assertJsonPath('data.alt_defecto', 'Escudo de la alcaldía')->assertJsonPath('data.es_decorativo', false);
    }

    public function test_una_imagen_decorativa_se_crea_sin_texto_alternativo(): void
    {
        $this->subirImagen($this->gestor(), ['es_decorativo' => true])->assertCreated()
            ->assertJsonPath('data.es_decorativo', true)->assertJsonPath('data.alt_defecto', null);
    }

    public function test_decorativa_con_texto_alternativo_guarda_el_texto_vacio(): void
    {
        $this->subirImagen($this->gestor(), ['es_decorativo' => true, 'alt_defecto' => 'Adorno'], 'adorno.png')->assertCreated()
            ->assertJsonPath('data.es_decorativo', true)->assertJsonPath('data.alt_defecto', null);
    }

    public function test_un_documento_no_necesita_texto_alternativo(): void
    {
        $ruta = (string) tempnam(sys_get_temp_dir(), 'doc');
        file_put_contents($ruta, "a,b\n1,2\n");

        $this->actingAs($this->gestor())->post($this->ruta(), ['archivo' => new UploadedFile($ruta, 'datos.csv', null, null, true)], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.tipo.codigo', 'documento')->assertJsonPath('data.es_decorativo', false);
    }

    public function test_al_editar_no_se_puede_dejar_una_imagen_sin_texto_alternativo(): void
    {
        $gestor = $this->gestor();
        $uuid = (string) $this->subirImagen($gestor, ['alt_defecto' => 'Escudo'])->assertCreated()->json('data.uuid');

        $this->actingAs($gestor)->patchJson($this->rutaDeMedio($uuid), ['alt_defecto' => ''])->assertStatus(422)->assertJsonValidationErrors(['alt_defecto']);
        $this->actingAs($gestor)->patchJson($this->rutaDeMedio($uuid), ['nombre' => 'Otro nombre'])->assertOk()->assertJsonPath('data.alt_defecto', 'Escudo');
        $this->assertSame('Escudo', Medio::query()->where('uuid', $uuid)->value('alt_defecto'));
    }

    public function test_al_editar_se_puede_pasar_de_texto_a_decorativa_y_volver(): void
    {
        $gestor = $this->gestor();
        $uuid = (string) $this->subirImagen($gestor, ['alt_defecto' => 'Escudo'])->assertCreated()->json('data.uuid');

        $this->actingAs($gestor)->patchJson($this->rutaDeMedio($uuid), ['es_decorativo' => true])->assertOk()
            ->assertJsonPath('data.es_decorativo', true)->assertJsonPath('data.alt_defecto', null);
        $this->actingAs($gestor)->patchJson($this->rutaDeMedio($uuid), ['es_decorativo' => false])->assertStatus(422)->assertJsonValidationErrors(['alt_defecto']);
        $this->actingAs($gestor)->patchJson($this->rutaDeMedio($uuid), ['es_decorativo' => false, 'alt_defecto' => 'Escudo de nuevo'])->assertOk()
            ->assertJsonPath('data.es_decorativo', false)->assertJsonPath('data.alt_defecto', 'Escudo de nuevo');
    }

    public function test_una_imagen_antigua_sin_texto_se_queda_como_esta_y_se_resuelve_al_editarla(): void
    {
        $gestor = $this->gestor();
        $uuid = (string) $this->subirImagen($gestor, ['alt_defecto' => 'Provisional'], 'antigua.png')->assertCreated()->json('data.uuid');
        DB::table('cms.medio')->where('uuid', $uuid)->update(['alt_defecto' => null, 'es_decorativo' => false]);

        $this->actingAs($gestor)->getJson($this->rutaDeMedio($uuid))->assertOk()->assertJsonPath('data.alt_defecto', null)->assertJsonPath('data.es_decorativo', false);
        $this->actingAs($gestor)->patchJson($this->rutaDeMedio($uuid), ['credito' => 'Archivo municipal'])->assertStatus(422)->assertJsonValidationErrors(['alt_defecto']);
        $this->assertNull(Medio::query()->where('uuid', $uuid)->value('alt_defecto'), 'el rechazo no cambia lo guardado');

        $this->actingAs($gestor)->patchJson($this->rutaDeMedio($uuid), ['credito' => 'Archivo municipal', 'es_decorativo' => true])->assertOk()
            ->assertJsonPath('data.credito', 'Archivo municipal');
    }

    public function test_es_decorativo_debe_ser_booleano(): void
    {
        $this->subirImagen($this->gestor(), ['es_decorativo' => 'quizá'])->assertStatus(422)->assertJsonValidationErrors(['es_decorativo']);
    }

    public function test_la_columna_arranca_en_falso_para_lo_que_ya_existia(): void
    {
        $this->assertSame('false', DB::selectOne("SELECT column_default AS d FROM information_schema.columns WHERE table_schema = 'cms' AND table_name = 'medio' AND column_name = 'es_decorativo'")->d);
    }
}
