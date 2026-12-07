<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Contracts\Services\FilesMediaServiceInterface;
use App\Exceptions\ArchivoEnUso;
use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\FileMedia;
use App\Models\Persona;
use App\Models\User;
use App\Models\Vinculacion;
use App\Services\ResponsableDeDependencia;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Directorio público de funcionarios y fotos en la mediateca.
 *
 * Lo que se protege: que el Alcalde, los secretarios, los directivos y los servidores salgan en una
 * sola lista con su perfil; que se filtre por perfil, cargo, dependencia y responsable; que quien
 * es responsable y servidor a la vez salga una vez; que las fotos vivan en `file_media` y se sirvan
 * por una ruta estable; y que una foto en uso no se pueda borrar de la mediateca.
 */
final class FuncionariosPublicosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        Storage::fake((string) config('filesystems.default'));
    }

    private function entidad(): Entidad
    {
        return Entidad::create(['uuid' => (string) Str::uuid(), 'nombre' => 'Alcaldía Distrital de Santa Marta']);
    }

    private function dependencia(Entidad $entidad, string $nombre, ?string $responsable, ?string $cargo): Dependencia
    {
        return Dependencia::create([
            'uuid' => (string) Str::uuid(),
            'entidad_id' => $entidad->id,
            'nombre' => $nombre,
            'nivel_jerarquia' => 1,
            'responsable_nombre' => $responsable,
            'responsable_cargo' => $cargo,
            'fecha_publicacion' => now(),
        ]);
    }

    private function servidor(Dependencia $dependencia, string $nombre, string $cargo, string $documento): Persona
    {
        $persona = new Persona;
        $persona->setAttribute('tipo_documento_id', (int) DB::table('ref.tipos_documento_identidad')->where('codigo', 'CC')->value('id'));
        $persona->numero_documento = $documento;
        $persona->nombres_apellidos = $nombre;
        $persona->fecha_publicacion = now();
        $persona->save();

        Vinculacion::create([
            'uuid' => (string) Str::uuid(),
            'persona_id' => $persona->id,
            'dependencia_id' => $dependencia->id,
            'tipo_vinculacion_id' => DB::table('ref.tipos_vinculacion')->where('codigo', 'servidor_publico')->value('id'),
            'cargo' => $cargo,
            'desde' => now()->subYear()->toDateString(),
            'fecha_publicacion' => now(),
        ]);

        return $persona;
    }

    private function imagen(): UploadedFile
    {
        return UploadedFile::fake()->image('foto.png', 200, 200);
    }

    /**
     * Número de documento del técnico del escenario. Es largo a propósito: la prueba comprueba que el listado público no lo
     * publica, y el JSON lleva UUID aleatorios; uno corto como «111» aparecía por casualidad dentro de un UUID y la prueba
     * fallaba de vez en cuando.
     */
    private const DOCUMENTO_DEL_TECNICO = '1098765432';

    /**
     * Una lista con el Alcalde, un secretario, un directivo y un servidor de cada tipo de cargo.
     *
     * @return array{despacho: Dependencia, gobierno: Dependencia, contratacion: Dependencia, tecnico: Persona}
     */
    private function escenario(): array
    {
        $entidad = $this->entidad();
        $despacho = $this->dependencia($entidad, 'Despacho del Alcalde', 'Carlos Pinedo', 'Alcalde Distrital');
        $gobierno = $this->dependencia($entidad, 'Secretaría de Gobierno', 'Luz Duarte', 'Secretario');
        $contratacion = $this->dependencia($entidad, 'Dirección de Contratación', 'Liliana Caicedo', 'Directora de Contratación');
        $tecnico = $this->servidor($gobierno, 'Joaquín Charris', 'Técnico Operativo', self::DOCUMENTO_DEL_TECNICO);
        foreach ([$despacho, $gobierno, $contratacion] as $dependencia) {
            app(ResponsableDeDependencia::class)->asegurar($dependencia);
        }

        return compact('despacho', 'gobierno', 'contratacion', 'tecnico');
    }

    public function test_lista_alcalde_secretarios_directivos_y_servidores_en_una_sola_lista(): void
    {
        $this->escenario();

        $respuesta = $this->getJson('/api/v1/funcionarios')->assertOk()->assertJsonPath('meta.total', 4);

        $this->assertSame(
            ['alcalde', 'secretario', 'directivo', 'funcionario'],
            array_column($respuesta->json('data'), 'perfil'),
            'El orden es Alcalde, secretarios, directivos y el resto.',
        );
        $this->assertSame('Alcalde', $respuesta->json('data.0.perfil_etiqueta'));
        $this->assertTrue($respuesta->json('data.0.es_responsable'));
        $this->assertFalse($respuesta->json('data.3.es_responsable'));
    }

    public function test_filtra_por_perfil_dependencia_cargo_y_responsable(): void
    {
        $datos = $this->escenario();

        $this->getJson('/api/v1/funcionarios?perfil=secretario')->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.nombre', 'Luz Duarte');
        $this->getJson('/api/v1/funcionarios?dependencia_uuid='.$datos['gobierno']->uuid)->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/funcionarios?q=tecnico')->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.nombre', 'Joaquín Charris');
        $this->getJson('/api/v1/funcionarios?responsable=1')->assertJsonPath('meta.total', 3);
        $this->getJson('/api/v1/funcionarios?responsable=0')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/funcionarios?perfil=inventado')->assertStatus(422);
    }

    public function test_quien_ya_es_servidor_y_se_nombra_responsable_sale_una_vez_con_su_foto(): void
    {
        $entidad = $this->entidad();
        $contratacion = $this->dependencia($entidad, 'Dirección de Contratación', 'Liliana Caicedo', 'Directora de Contratación');
        $persona = $this->servidor($contratacion, 'LILIANA CAICEDO', 'Directora de Contratación', '222');
        $archivo = app(FilesMediaServiceInterface::class)->upload($this->imagen(), FileMedia::USO_IMAGEN);
        $persona->foto_uuid = $archivo->uuid;
        $persona->save();

        app(ResponsableDeDependencia::class)->asegurar($contratacion);

        $respuesta = $this->getJson('/api/v1/funcionarios')->assertOk();
        $respuesta->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.es_responsable', true)
            ->assertJsonPath('data.0.origen', 'responsable')
            ->assertJsonPath('data.0.uuid', $persona->uuid)
            ->assertJsonPath('data.0.foto_url', '/api/v1/servidores/'.$persona->uuid.'/foto');
    }

    public function test_no_publica_documento_ni_datos_personales(): void
    {
        $this->escenario();

        $texto = (string) json_encode($this->getJson('/api/v1/funcionarios')->json(), JSON_UNESCAPED_UNICODE);

        $this->assertStringNotContainsString(self::DOCUMENTO_DEL_TECNICO, $texto);
        $this->assertStringNotContainsString('documento', $texto);
        $this->assertStringNotContainsString('correo', $texto);
    }

    public function test_el_panel_guarda_la_foto_del_responsable_en_la_mediateca_y_el_sitio_la_sirve(): void
    {
        $datos = $this->escenario();
        $gestor = User::factory()->create();
        $gestor->givePermissionTo(['dependencias.ver', 'dependencias.editar']);

        $this->actingAs($gestor)
            ->postJson('/api/v1/panel/catalogos/dependencias/'.$datos['gobierno']->id.'/media/responsable-foto', ['imagen' => $this->imagen()])
            ->assertOk();

        $uuid = (string) $datos['gobierno']->refresh()->responsable_foto_uuid;
        $this->assertNotSame('', $uuid);
        $this->assertDatabaseHas('file_media', ['uuid' => $uuid, 'uso' => FileMedia::USO_IMAGEN]);
        $responsable = $datos['gobierno']->responsableVinculacion()->firstOrFail()->persona;
        $this->assertSame($uuid, $responsable->foto_uuid, 'La foto del responsable es la de su servidor.');
        $this->getJson('/api/v1/funcionarios?perfil=secretario')
            ->assertJsonPath('data.0.foto_url', '/api/v1/servidores/'.$responsable->uuid.'/foto');
        $this->get('/api/v1/dependencias/'.$datos['gobierno']->uuid.'/responsable/foto')->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_dependencia_sin_imagen_da_404_y_con_organigrama_lo_publica_en_su_ficha(): void
    {
        $datos = $this->escenario();
        $gestor = User::factory()->create();
        $gestor->givePermissionTo(['dependencias.ver', 'dependencias.editar']);
        $this->get('/api/v1/dependencias/'.$datos['gobierno']->uuid.'/organigrama')->assertNotFound();

        $this->actingAs($gestor)
            ->postJson('/api/v1/panel/catalogos/dependencias/'.$datos['gobierno']->id.'/media/organigrama', ['imagen' => $this->imagen()])
            ->assertOk();

        $this->getJson('/api/v1/dependencias/'.$datos['gobierno']->uuid)->assertOk()
            ->assertJsonPath('data.organigrama.url', '/api/v1/dependencias/'.$datos['gobierno']->uuid.'/organigrama')
            ->assertJsonPath('data.organigrama.alt', 'Organigrama de procedimientos de Secretaría de Gobierno')
            ->assertJsonPath('data.organigrama.formato', 'PNG')
            ->assertJsonPath('data.organigrama.bytes', fn (int $bytes): bool => $bytes > 0);
        $this->get('/api/v1/dependencias/'.$datos['gobierno']->uuid.'/organigrama')->assertOk();
    }

    public function test_reemplazar_la_imagen_borra_la_anterior_y_quitarla_borra_la_actual(): void
    {
        $datos = $this->escenario();
        $gestor = User::factory()->create();
        $gestor->givePermissionTo(['dependencias.ver', 'dependencias.editar']);
        $ruta = '/api/v1/panel/catalogos/dependencias/'.$datos['gobierno']->id.'/media/imagen';

        $this->actingAs($gestor)->postJson($ruta, ['imagen' => $this->imagen()])->assertOk();
        $primera = (string) $datos['gobierno']->refresh()->imagen_uuid;
        $this->actingAs($gestor)->postJson($ruta, ['imagen' => $this->imagen()])->assertOk();
        $segunda = (string) $datos['gobierno']->refresh()->imagen_uuid;

        $this->assertNotSame($primera, $segunda);
        $this->assertDatabaseMissing('file_media', ['uuid' => $primera]);

        $this->actingAs($gestor)->deleteJson($ruta)->assertOk();
        $this->assertNull($datos['gobierno']->refresh()->imagen_uuid);
        $this->assertDatabaseMissing('file_media', ['uuid' => $segunda]);
    }

    public function test_una_foto_en_uso_no_se_puede_borrar_de_la_mediateca(): void
    {
        $datos = $this->escenario();
        $archivo = app(FilesMediaServiceInterface::class)->upload($this->imagen(), FileMedia::USO_IMAGEN);
        $datos['tecnico']->foto_uuid = $archivo->uuid;
        $datos['tecnico']->save();

        $this->assertTrue($archivo->enUso());
        $this->expectException(ArchivoEnUso::class);
        $archivo->deleteFully();
    }

    public function test_solo_acepta_imagenes_png_jpg_o_webp_y_exige_permiso(): void
    {
        $datos = $this->escenario();
        $gestor = User::factory()->create();
        $gestor->givePermissionTo(['dependencias.ver', 'dependencias.editar']);
        $ruta = '/api/v1/panel/catalogos/dependencias/'.$datos['gobierno']->id.'/media/imagen';

        $this->actingAs($gestor)->postJson($ruta, ['imagen' => UploadedFile::fake()->createWithContent('x.svg', '<svg onload="alert(1)"/>')])
            ->assertStatus(422);
        $this->actingAs(User::factory()->create())->postJson($ruta, ['imagen' => $this->imagen()])->assertForbidden();
        $this->assertNull($datos['gobierno']->refresh()->imagen_uuid);
    }

    public function test_la_foto_de_un_servidor_se_guarda_y_se_sirve_solo_si_esta_publicado(): void
    {
        $datos = $this->escenario();
        $gestor = User::factory()->create();
        $gestor->givePermissionTo(['servidores.ver', 'servidores.editar']);

        $this->actingAs($gestor)->postJson('/api/v1/panel/servidores/'.$datos['tecnico']->uuid.'/foto', ['imagen' => $this->imagen()])
            ->assertOk();
        $this->get('/api/v1/servidores/'.$datos['tecnico']->uuid.'/foto')->assertOk();
        $this->actingAs($gestor)->get('/api/v1/panel/servidores/'.$datos['tecnico']->uuid.'/foto')->assertOk();

        $datos['tecnico']->forceFill(['fecha_publicacion' => null])->save();
        $this->get('/api/v1/servidores/'.$datos['tecnico']->uuid.'/foto')->assertNotFound();
    }
}
