<?php

declare(strict_types=1);

namespace Tests\Feature\Transparencia;

use App\Models\DocumentoTransparencia;
use App\Models\FileMedia;
use App\Models\TipoDocumentoPublicable;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Alta, edición y retiro de documentos de transparencia desde el panel. */
final class PanelDocumentoTransparenciaTest extends TestCase
{
    use RefreshDatabase;

    private const RUTA = '/api/v1/panel/transparencia/documentos';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        Storage::fake((string) config('filesystems.default'));
    }

    private function editor(): User
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(['documentos.ver', 'documentos.crear', 'documentos.editar', 'documentos.eliminar']);

        return $usuario;
    }

    /**
     * @param  array<string, mixed>  $cambios  Campos que sustituyen a los de un documento válido de la subsección 4.
     * @return array<string, mixed>
     */
    private function datos(array $cambios = []): array
    {
        return array_merge([
            'titulo' => 'Plan Anticorrupción 2026',
            'tipo_id' => (int) TipoDocumentoPublicable::query()->where('codigo', 'plan')->value('id'),
            'subseccion' => 4,
            'fecha_documento' => '2026-01-31',
            'formato_abierto' => false,
            'archivo' => UploadedFile::fake()->create('plan.pdf', 50, 'application/pdf'),
            'publicar' => true,
        ], $cambios);
    }

    public function test_crea_un_documento_con_archivo_y_aparece_en_la_lectura_publica(): void
    {
        $alta = $this->actingAs($this->editor())->post(self::RUTA, $this->datos(), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'plan-anticorrupcion-2026')
            ->assertJsonPath('data.estado', 'publicado');

        $this->assertNotNull($alta->json('data.archivo.uuid'));
        $this->getJson('/api/v1/transparencia/documentos/plan-anticorrupcion-2026')
            ->assertOk()
            ->assertJsonPath('data.titulo', 'Plan Anticorrupción 2026')
            ->assertJsonPath('data.subseccion.codigo', 'planeacion');
    }

    public function test_un_documento_sin_publicar_queda_en_borrador_y_no_es_publico(): void
    {
        $this->actingAs($this->editor())->post(self::RUTA, $this->datos(['publicar' => false]), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.estado', 'borrador');

        $this->getJson('/api/v1/transparencia/documentos')->assertJsonPath('meta.total', 0);
    }

    public function test_dos_documentos_con_el_mismo_titulo_reciben_slugs_distintos(): void
    {
        $editor = $this->editor();
        $this->actingAs($editor)->post(self::RUTA, $this->datos(), ['Accept' => 'application/json'])->assertCreated();
        $this->actingAs($editor)->post(self::RUTA, $this->datos(), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'plan-anticorrupcion-2026-2');
    }

    public function test_acepta_una_direccion_externa_en_lugar_del_archivo(): void
    {
        $this->actingAs($this->editor())->postJson(self::RUTA, $this->datos(['archivo' => null, 'url_externa' => 'https://www.datos.gov.co/doc/1']))
            ->assertCreated()
            ->assertJsonPath('data.archivo', null)
            ->assertJsonPath('data.url_externa', 'https://www.datos.gov.co/doc/1');
    }

    public function test_rechaza_un_documento_sin_archivo_ni_direccion_y_una_subseccion_inexistente(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->postJson(self::RUTA, $this->datos(['archivo' => null]))
            ->assertStatus(422)->assertJsonValidationErrors(['url_externa']);
        $this->actingAs($editor)->postJson(self::RUTA, $this->datos(['subseccion' => 11, 'archivo' => null, 'url_externa' => 'https://example.com/a']))
            ->assertStatus(422)->assertJsonValidationErrors(['subseccion']);
    }

    public function test_sin_permisos_no_se_puede_listar_ni_crear(): void
    {
        $sinPermisos = User::factory()->create();

        $this->actingAs($sinPermisos)->getJson(self::RUTA)->assertForbidden();
        $this->actingAs($sinPermisos)->postJson(self::RUTA, $this->datos(['archivo' => null, 'url_externa' => 'https://example.com/a']))->assertForbidden();
    }

    public function test_editar_conserva_el_slug_y_actualiza_los_campos(): void
    {
        $editor = $this->editor();
        $uuid = (string) $this->actingAs($editor)->post(self::RUTA, $this->datos(), ['Accept' => 'application/json'])->json('data.uuid');

        $this->actingAs($editor)->patchJson(self::RUTA.'/'.$uuid, [
            'titulo' => 'Plan Anticorrupción y de Atención al Ciudadano 2026',
            'tipo_id' => (int) TipoDocumentoPublicable::query()->where('codigo', 'plan')->value('id'),
            'subseccion' => 4,
            'publicar' => true,
        ])->assertOk()
            ->assertJsonPath('data.titulo', 'Plan Anticorrupción y de Atención al Ciudadano 2026')
            ->assertJsonPath('data.slug', 'plan-anticorrupcion-2026');
    }

    public function test_reemplaza_el_archivo_con_un_post_y_method_patch(): void
    {
        $editor = $this->editor();
        $uuid = (string) $this->actingAs($editor)->post(self::RUTA, $this->datos(), ['Accept' => 'application/json'])->json('data.uuid');
        $primero = FileMedia::query()->firstOrFail()->uuid;

        $respuesta = $this->actingAs($editor)->post(self::RUTA.'/'.$uuid, $this->datos([
            '_method' => 'PATCH',
            'archivo' => UploadedFile::fake()->create('plan-v2.pdf', 60, 'application/pdf'),
        ]), ['Accept' => 'application/json'])->assertOk();

        $this->assertNotSame($primero, $respuesta->json('data.archivo.uuid'));
        $this->assertSame('plan-anticorrupcion-2026', $respuesta->json('data.slug'));
    }

    public function test_retirar_exige_motivo_y_oculta_el_documento_al_publico(): void
    {
        $editor = $this->editor();
        $uuid = (string) $this->actingAs($editor)->post(self::RUTA, $this->datos(), ['Accept' => 'application/json'])->json('data.uuid');

        $this->actingAs($editor)->deleteJson(self::RUTA.'/'.$uuid)->assertStatus(422)->assertJsonValidationErrors(['motivo']);
        $this->actingAs($editor)->deleteJson(self::RUTA.'/'.$uuid, ['motivo' => 'Reemplazado por la versión 2'])
            ->assertOk()->assertJsonPath('data.estado', 'retirado');

        $this->getJson('/api/v1/transparencia/documentos')->assertJsonPath('meta.total', 0);
        $this->assertNotNull(DocumentoTransparencia::query()->firstOrFail()->retirado_en);
    }

    public function test_el_archivo_de_un_documento_cuenta_como_en_uso(): void
    {
        $this->actingAs($this->editor())->post(self::RUTA, $this->datos(), ['Accept' => 'application/json'])->assertCreated();
        $archivo = FileMedia::query()->firstOrFail();

        $this->assertTrue($archivo->enUso());
    }
}
