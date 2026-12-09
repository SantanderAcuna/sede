<?php

declare(strict_types=1);

namespace Tests\Feature\Acc;

use App\Models\AuditLog;
use App\Models\DocumentoTransparencia;
use App\Models\FileMedia;
use App\Models\TipoDocumentoPublicable;
use App\Models\User;
use Database\Seeders\EntidadSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F7.8 · Evaluación de accesibilidad y certificado desde el panel.
 *
 * Las evaluaciones y los certificados no se borran: se retiran con su motivo. El certificado no se publica sin evaluaciones
 * registradas, y la persona evaluadora queda en el panel pero nunca llega al sitio público.
 */
final class PanelAccesibilidadTest extends TestCase
{
    use RefreshDatabase;

    private const EVALUACIONES = '/api/v1/panel/accesibilidad/evaluaciones';

    private const CERTIFICADOS = '/api/v1/panel/accesibilidad/certificados';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(EntidadSeeder::class);
    }

    /** @param  list<string>  $permisos */
    private function usuarioCon(array $permisos): User
    {
        $usuario = User::factory()->create(['name' => 'Persona de la Oficina TIC']);
        $usuario->givePermissionTo($permisos);

        return $usuario;
    }

    private function gestor(): User
    {
        return $this->usuarioCon(['accesibilidad.ver', 'accesibilidad.crear', 'accesibilidad.editar', 'accesibilidad.publicar']);
    }

    /** @param  array<string, mixed>  $extra */
    private function evaluar(User $gestor, array $extra = []): string
    {
        $respuesta = $this->actingAs($gestor)->postJson(self::EVALUACIONES, $extra + [
            'criterio' => 'CC1',
            'url_evaluada' => 'https://ejemplo.test/',
            'cumple' => true,
            'nivel_conformidad' => 'AA',
            'herramienta' => 'axe-core 4.10',
            'hallazgo' => 'Sin hallazgos',
            'evaluado_en' => '2026-12-01',
        ]);
        $respuesta->assertCreated();

        return (string) $respuesta->json('data.uuid');
    }

    /** @param  array<string, mixed>  $extra */
    private function borrador(User $gestor, array $extra = []): string
    {
        $respuesta = $this->actingAs($gestor)->postJson(self::CERTIFICADOS, $extra + [
            'emisor_nombre' => 'Representante de prueba',
            'emisor_cargo' => 'Representante legal',
            'fecha_emision' => '2026-12-02',
            'nivel_wcag' => 'AA',
            'url_certificado' => 'https://ejemplo.test/certificado.pdf',
            'porcentaje_cumplimiento' => 96.5,
        ]);
        $respuesta->assertCreated();

        return (string) $respuesta->json('data.uuid');
    }

    public function test_sin_permiso_es_403_y_sin_sesion_es_401(): void
    {
        $this->getJson(self::EVALUACIONES)->assertUnauthorized();
        $sinPermiso = User::factory()->create();

        $this->actingAs($sinPermiso)->getJson(self::EVALUACIONES)->assertForbidden();
        $this->actingAs($sinPermiso)->postJson(self::EVALUACIONES, [])->assertForbidden();
        $this->actingAs($this->usuarioCon(['accesibilidad.ver']))->postJson(self::EVALUACIONES, [])->assertForbidden();
        $certificado = $this->borrador($this->gestor());
        $this->actingAs($this->usuarioCon(['accesibilidad.crear', 'accesibilidad.editar']))->postJson(self::CERTIFICADOS."/{$certificado}/publicar")->assertForbidden();
    }

    public function test_registra_una_evaluacion_con_la_persona_que_la_hizo_y_deja_huella(): void
    {
        $gestor = $this->gestor();

        $this->actingAs($gestor)->postJson(self::EVALUACIONES, [
            'criterio' => 'CC5', 'url_evaluada' => '/transparencia', 'cumple' => false, 'hallazgo' => 'Contraste bajo', 'evaluado_en' => '2026-12-03',
        ])
            ->assertCreated()
            ->assertJsonPath('data.criterio.codigo', 'CC5')
            ->assertJsonPath('data.nivel_conformidad', 'no_cumple')
            ->assertJsonPath('data.estado', 'vigente')
            ->assertJsonPath('data.evaluador', 'Persona de la Oficina TIC');

        $this->assertTrue(AuditLog::query()->where('accion', 'evaluacion_accesibilidad_creada')->exists());
    }

    public function test_rechaza_lo_que_no_cuadra(): void
    {
        $gestor = $this->gestor();
        $base = ['criterio' => 'CC1', 'url_evaluada' => 'https://ejemplo.test/', 'cumple' => true, 'nivel_conformidad' => 'AA', 'evaluado_en' => '2026-12-01'];

        $this->actingAs($gestor)->postJson(self::EVALUACIONES, ['criterio' => 'CC99'] + $base)->assertUnprocessable()->assertJsonValidationErrors(['criterio']);
        $this->actingAs($gestor)->postJson(self::EVALUACIONES, ['nivel_conformidad' => null] + $base)->assertUnprocessable()->assertJsonValidationErrors(['nivel_conformidad']);
        $this->actingAs($gestor)->postJson(self::EVALUACIONES, ['cumple' => false, 'nivel_conformidad' => 'AA'] + $base)->assertUnprocessable()->assertJsonValidationErrors(['nivel_conformidad']);
        $this->actingAs($gestor)->postJson(self::EVALUACIONES, ['evaluado_en' => '2999-01-01'] + $base)->assertUnprocessable()->assertJsonValidationErrors(['evaluado_en']);
        $this->actingAs($gestor)->postJson(self::EVALUACIONES, ['url_evaluada' => 'javascript:alert(1)'] + $base)->assertUnprocessable()->assertJsonValidationErrors(['url_evaluada']);
    }

    public function test_lista_filtra_y_retira_con_motivo_sin_borrar(): void
    {
        $gestor = $this->gestor();
        $primera = $this->evaluar($gestor, ['criterio' => 'CC1']);
        $this->evaluar($gestor, ['criterio' => 'CC2']);

        $this->actingAs($gestor)->getJson(self::EVALUACIONES.'?criterio=CC2')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($gestor)->postJson(self::EVALUACIONES."/{$primera}/retirar", [])->assertUnprocessable()->assertJsonValidationErrors(['motivo']);
        $this->actingAs($gestor)->postJson(self::EVALUACIONES."/{$primera}/retirar", ['motivo' => 'Se registró sobre otra página'])
            ->assertOk()->assertJsonPath('data.estado', 'retirada');
        $this->actingAs($gestor)->postJson(self::EVALUACIONES."/{$primera}/retirar", ['motivo' => 'Otra vez'])->assertUnprocessable();

        $this->actingAs($gestor)->getJson(self::EVALUACIONES.'?estado=vigente')->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame(2, (int) DB::table('acc.evaluacion')->count());
    }

    public function test_la_evaluacion_se_ve_en_el_sitio_pero_no_quien_la_hizo(): void
    {
        $this->evaluar($this->gestor());

        $publico = (string) $this->getJson('/api/v1/accesibilidad/evaluacion')->assertOk()->assertJsonPath('data.criterios.0.estado', 'cumple')->getContent();

        $this->assertStringNotContainsString('Persona de la Oficina TIC', $publico);
        $this->assertStringNotContainsString('Sin hallazgos', $publico);
    }

    /** @param  array<string, mixed>  $campos */
    private function documento(array $campos = []): DocumentoTransparencia
    {
        return DocumentoTransparencia::create($campos + [
            'slug' => 'informe-de-auditoria',
            'titulo' => 'Informe de la auditoría interna',
            'tipo_id' => (int) TipoDocumentoPublicable::query()->where('codigo', 'informe')->value('id'),
            'subseccion' => 1,
            'url_externa' => 'https://ejemplo.test/informe.pdf',
            'fecha_publicacion' => now()->subDay(),
        ]);
    }

    public function test_la_evidencia_es_un_documento_publicado_y_el_sitio_enlaza_solo_ese(): void
    {
        $gestor = $this->gestor();
        $publicado = $this->documento();
        $borrador = $this->documento(['slug' => 'borrador', 'fecha_publicacion' => null]);

        $this->actingAs($gestor)->postJson(self::EVALUACIONES, ['evidencia_documento_uuid' => $borrador->uuid, 'criterio' => 'CC1', 'url_evaluada' => '/', 'cumple' => true, 'nivel_conformidad' => 'AA', 'evaluado_en' => '2026-12-01'])
            ->assertUnprocessable()->assertJsonValidationErrors(['evidencia_documento_uuid']);
        $this->evaluar($gestor, ['evidencia_documento_uuid' => $publicado->uuid]);

        $panel = $this->actingAs($gestor)->getJson(self::EVALUACIONES)->assertOk()->json('data.0.evidencia');
        $this->assertSame('Informe de la auditoría interna', $panel['titulo']);
        $publico = $this->getJson('/api/v1/accesibilidad/evaluacion')->json('data.criterios.0.evidencia');
        $this->assertSame(['titulo' => 'Informe de la auditoría interna', 'url' => 'https://ejemplo.test/informe.pdf'], $publico);

        $media = FileMedia::create([
            'uso' => 'documento', 'filename' => 'informe.pdf', 'original_filename' => 'Informe.pdf', 'mime_type' => 'application/pdf', 'size' => 18,
            'disk' => 'local', 'path' => 'file_media/documento/informe.pdf', 'hash_sha256' => hash('sha256', '%PDF-1.4 contenido'),
        ]);
        $publicado->update(['url_externa' => null, 'archivo_uuid' => $media->uuid]);
        $this->assertSame('/api/v1/transparencia/documentos/informe-de-auditoria/archivo', $this->getJson('/api/v1/accesibilidad/evaluacion')->json('data.criterios.0.evidencia.url'));

        $publicado->update(['retirado_en' => now(), 'motivo_retiro' => 'Se reemplazó']);
        $this->assertNull($this->getJson('/api/v1/accesibilidad/evaluacion')->json('data.criterios.0.evidencia'));
    }

    public function test_una_evaluacion_sin_evidencia_no_publica_ninguna(): void
    {
        $this->evaluar($this->gestor());

        $this->assertNull($this->getJson('/api/v1/accesibilidad/evaluacion')->json('data.criterios.0.evidencia'));
    }

    public function test_el_cruce_con_la_matriz_es_una_propuesta_que_deja_vacio_lo_dudoso(): void
    {
        $fila = static fn (string $codigo): ?int => ($valor = DB::table('acc.criterio')->where('codigo', $codigo)->value('fila_ita')) === null ? null : (int) $valor;

        $this->assertSame([7, 7, 11, 11, 11], [$fila('CC2'), $fila('CC3'), $fila('CC16'), $fila('CC17'), $fila('CC32')]);
        $this->assertSame([null, null, null, null, null, null], [$fila('CC6'), $fila('CC18'), $fila('CC22'), $fila('CC27'), $fila('CC30'), $fila('CC31')]);
        $this->assertStringContainsString('PROPUESTA', (string) DB::selectOne("SELECT col_description('acc.criterio'::regclass, (SELECT attnum FROM pg_attribute WHERE attrelid = 'acc.criterio'::regclass AND attname = 'fila_ita')) AS texto")->texto);
    }

    public function test_el_certificado_nace_borrador_y_no_se_publica_sin_evaluaciones(): void
    {
        $gestor = $this->gestor();
        $certificado = $this->borrador($gestor);

        $this->actingAs($gestor)->getJson(self::CERTIFICADOS)->assertOk()->assertJsonPath('data.0.estado', 'borrador')->assertJsonPath('data.0.porcentaje_cumplimiento', 96.5);
        $this->actingAs($gestor)->postJson(self::CERTIFICADOS."/{$certificado}/publicar")->assertUnprocessable()->assertJsonValidationErrors(['certificado']);
        $this->assertNull($this->getJson('/api/v1/accesibilidad/evaluacion')->json('data.certificado'));

        $this->evaluar($gestor);
        $this->actingAs($gestor)->postJson(self::CERTIFICADOS."/{$certificado}/publicar")->assertOk()->assertJsonPath('data.estado', 'publicado');
        $this->assertSame(1, $this->getJson('/api/v1/accesibilidad/evaluacion')->json('data.certificado.version'));
    }

    public function test_solo_se_modifica_un_borrador_y_las_versiones_suben(): void
    {
        $gestor = $this->gestor();
        $primero = $this->borrador($gestor);
        $segundo = $this->borrador($gestor);

        $this->actingAs($gestor)->patchJson(self::CERTIFICADOS."/{$primero}", ['emisor_cargo' => 'Alcalde'])->assertOk()->assertJsonPath('data.emisor_cargo', 'Alcalde');
        $this->evaluar($gestor);
        $this->actingAs($gestor)->postJson(self::CERTIFICADOS."/{$primero}/publicar")->assertOk();

        $this->actingAs($gestor)->patchJson(self::CERTIFICADOS."/{$primero}", ['emisor_cargo' => 'Otro'])->assertUnprocessable();
        $versiones = array_column($this->actingAs($gestor)->getJson(self::CERTIFICADOS)->json('data'), 'version');
        $this->assertSame([2, 1], $versiones);
        $this->assertNotSame($primero, $segundo);
    }

    public function test_retirar_un_certificado_pide_motivo_y_lo_quita_del_sitio(): void
    {
        $gestor = $this->gestor();
        $this->evaluar($gestor);
        $certificado = $this->borrador($gestor);

        $this->actingAs($gestor)->postJson(self::CERTIFICADOS."/{$certificado}/retirar", ['motivo' => 'Aún es borrador'])->assertUnprocessable();
        $this->actingAs($gestor)->postJson(self::CERTIFICADOS."/{$certificado}/publicar")->assertOk();
        $this->actingAs($gestor)->postJson(self::CERTIFICADOS."/{$certificado}/retirar", [])->assertUnprocessable()->assertJsonValidationErrors(['motivo']);
        $this->actingAs($gestor)->postJson(self::CERTIFICADOS."/{$certificado}/retirar", ['motivo' => 'Se firmó con datos errados'])
            ->assertOk()->assertJsonPath('data.estado', 'retirado');

        $this->assertNull($this->getJson('/api/v1/accesibilidad/evaluacion')->json('data.certificado'));
        $this->assertSame(1, (int) DB::table('acc.certificado')->count());
    }

    public function test_una_modificacion_parcial_compara_las_fechas_con_lo_guardado(): void
    {
        $gestor = $this->gestor();
        $certificado = $this->borrador($gestor, ['fecha_emision' => '2026-12-02', 'vigencia_hasta' => '2027-12-02']);

        $this->actingAs($gestor)->patchJson(self::CERTIFICADOS."/{$certificado}", ['vigencia_hasta' => '2028-01-01'])->assertOk()->assertJsonPath('data.vigencia_hasta', '2028-01-01');
        $this->actingAs($gestor)->patchJson(self::CERTIFICADOS."/{$certificado}", ['vigencia_hasta' => '2026-01-01'])->assertUnprocessable()->assertJsonValidationErrors(['vigencia_hasta']);
        $this->actingAs($gestor)->patchJson(self::CERTIFICADOS."/{$certificado}", ['fecha_emision' => '2029-01-01'])->assertUnprocessable();
        $this->actingAs($gestor)->patchJson(self::CERTIFICADOS."/{$certificado}", ['vigencia_hasta' => null])->assertOk()->assertJsonPath('data.vigencia_hasta', null);
    }

    public function test_una_ruta_con_barra_invertida_no_pasa_por_ruta_del_sitio(): void
    {
        $gestor = $this->gestor();
        $base = ['emisor_nombre' => 'X', 'emisor_cargo' => 'Y', 'fecha_emision' => '2026-12-02', 'nivel_wcag' => 'AA'];

        $this->actingAs($gestor)->postJson(self::CERTIFICADOS, ['url_certificado' => '/\\sitio-ajeno.test/c.pdf'] + $base)->assertUnprocessable()->assertJsonValidationErrors(['url_certificado']);
        $this->actingAs($gestor)->postJson(self::EVALUACIONES, ['criterio' => 'CC1', 'url_evaluada' => '/\\sitio-ajeno.test', 'cumple' => true, 'nivel_conformidad' => 'AA', 'evaluado_en' => '2026-12-01'])
            ->assertUnprocessable()->assertJsonValidationErrors(['url_evaluada']);
    }

    public function test_el_certificado_valida_sus_fechas_y_su_porcentaje(): void
    {
        $gestor = $this->gestor();
        $base = ['emisor_nombre' => 'X', 'emisor_cargo' => 'Y', 'fecha_emision' => '2026-12-02', 'nivel_wcag' => 'AA', 'url_certificado' => 'https://ejemplo.test/c.pdf'];

        $this->actingAs($gestor)->postJson(self::CERTIFICADOS, ['vigencia_hasta' => '2026-01-01'] + $base)->assertUnprocessable()->assertJsonValidationErrors(['vigencia_hasta']);
        $this->actingAs($gestor)->postJson(self::CERTIFICADOS, ['porcentaje_cumplimiento' => 120] + $base)->assertUnprocessable()->assertJsonValidationErrors(['porcentaje_cumplimiento']);
        $this->actingAs($gestor)->postJson(self::CERTIFICADOS, ['nivel_wcag' => 'B'] + $base)->assertUnprocessable()->assertJsonValidationErrors(['nivel_wcag']);
    }
}
