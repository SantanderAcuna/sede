<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\Cms\Pagina;
use App\Models\Cms\PaginaVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * F7.2b · Versiones de página y flujo editorial de siete estados.
 *
 * Los pasos permitidos entre estados viven en `cms.transicion_estado` (la base los prueba en `CmsEsquemaTest`). Aquí se
 * comprueba lo que añade la aplicación: que cada paso lo dé solo quien tiene el rol editorial que exige en la sección
 * de la página, que lo que la base rechaza llegue como 422 legible y que la publicación y su programación funcionen.
 */
final class VersionesDePaginaTest extends TestCase
{
    use ConSitioDePrueba;
    use RefreshDatabase;

    private Pagina $pagina;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararElCms();
        $this->pagina = $this->crearPagina('transparencia');
    }

    private function crearPagina(string $clave, ?Pagina $padre = null): Pagina
    {
        return Pagina::create([
            'sitio_id' => $this->sitio->id,
            'tipo_pagina_id' => $this->tipoId('seccion'),
            'pagina_padre_id' => $padre?->id,
            'clave' => $clave,
        ]);
    }

    /**
     * Usuario con las pantallas del módulo abiertas y los roles editoriales dados sobre una sección.
     *
     * @param  list<string>  $roles  Códigos de `cms.rol_editorial`.
     */
    private function personaCon(array $roles, ?Pagina $seccion = null): User
    {
        $usuario = $this->editorDePaginas();
        foreach ($roles as $rol) {
            DB::table('cms.permiso_seccion')->insert([
                'usuario_id' => $usuario->id,
                'pagina_raiz_id' => ($seccion ?? $this->pagina)->id,
                'rol_editorial_id' => DB::table('cms.rol_editorial')->where('codigo', $rol)->value('id'),
            ]);
        }

        return $usuario;
    }

    private function versionEn(string $estado, ?Pagina $pagina = null, string $titulo = 'Transparencia'): PaginaVersion
    {
        $pagina ??= $this->pagina;

        return PaginaVersion::create([
            'pagina_id' => $pagina->id,
            'idioma_id' => $this->idiomaId('es-CO'),
            'estado_id' => DB::table('cms.estado_contenido')->where('codigo', $estado)->value('id'),
            'numero_version' => ((int) PaginaVersion::query()->where('pagina_id', $pagina->id)->max('numero_version')) + 1,
            'titulo' => $titulo,
        ])->refresh();
    }

    private function estadoDe(PaginaVersion $version): string
    {
        return (string) DB::table('cms.estado_contenido')->where('id', $version->refresh()->estado_id)->value('codigo');
    }

    private function rutaVersion(PaginaVersion $version, string $sufijo = ''): string
    {
        return "/api/v1/panel/cms/versiones/{$version->uuid}{$sufijo}";
    }

    /**
     * Los doce pasos del flujo: origen, destino y el rol que los da. El motivo se envía siempre; la base lo exige solo
     * en retirar, archivar y reabrir un retirado.
     *
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function pasosDelFlujo(): array
    {
        return [
            'enviar a revisión' => ['borrador', 'en_revision', 'editor'],
            'devolver a borrador' => ['en_revision', 'borrador', 'revisor'],
            'aprobar' => ['en_revision', 'aprobado', 'revisor'],
            'publicar' => ['aprobado', 'publicado', 'aprobador'],
            'programar' => ['aprobado', 'programado', 'aprobador'],
            'publicar lo programado' => ['programado', 'publicado', 'aprobador'],
            'cancelar la programación' => ['programado', 'aprobado', 'aprobador'],
            'retirar' => ['publicado', 'retirado', 'aprobador'],
            'archivar lo publicado' => ['publicado', 'archivado', 'administrador_contenido'],
            'archivar lo retirado' => ['retirado', 'archivado', 'administrador_contenido'],
            'reabrir lo retirado' => ['retirado', 'aprobado', 'aprobador'],
            'archivar un borrador' => ['borrador', 'archivado', 'administrador_contenido'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cuerpoDelPaso(string $destino): array
    {
        return array_filter([
            'estado' => $destino,
            'motivo' => 'Motivo de la prueba',
            'programada_para' => $destino === 'programado' ? now()->addDay()->toIso8601String() : null,
        ]);
    }

    public function test_sin_permiso_no_se_listan_versiones(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson("/api/v1/panel/cms/paginas/{$this->pagina->uuid}/versiones")->assertForbidden();
    }

    public function test_el_editor_abre_versiones_numeradas_y_se_listan_de_la_mas_reciente(): void
    {
        $editor = $this->personaCon(['editor']);
        $ruta = "/api/v1/panel/cms/paginas/{$this->pagina->uuid}/versiones";

        $this->actingAs($editor)->postJson($ruta, ['idioma' => 'es-CO', 'titulo' => 'Primera'])
            ->assertCreated()
            ->assertJsonPath('data.numero_version', 1)
            ->assertJsonPath('data.estado.codigo', 'borrador')
            ->assertJsonPath('data.pagina_uuid', $this->pagina->uuid)
            ->assertJsonPath('data.transiciones_disponibles', ['en_revision']);
        $this->actingAs($editor)->postJson($ruta, ['idioma' => 'es-CO', 'titulo' => 'Segunda'])
            ->assertCreated()->assertJsonPath('data.numero_version', 2);

        $this->actingAs($editor)->getJson($ruta)->assertOk()
            ->assertJsonPath('data.0.titulo', 'Segunda')
            ->assertJsonPath('data.1.titulo', 'Primera');
        $this->assertSame($editor->id, (int) PaginaVersion::query()->where('titulo', 'Primera')->value('autor_id'));
    }

    public function test_abrir_una_version_exige_ser_editor_de_la_seccion(): void
    {
        $ruta = "/api/v1/panel/cms/paginas/{$this->pagina->uuid}/versiones";

        $this->actingAs($this->personaCon(['revisor', 'aprobador']))
            ->postJson($ruta, ['idioma' => 'es-CO', 'titulo' => 'No'])->assertForbidden();
        $this->actingAs($this->personaCon([]))
            ->postJson($ruta, ['idioma' => 'es-CO', 'titulo' => 'No'])->assertForbidden();
        $this->assertSame(0, PaginaVersion::query()->count());
    }

    public function test_rechaza_idioma_inexistente_titulo_ausente_y_robots_invalido(): void
    {
        $editor = $this->personaCon(['editor']);
        $ruta = "/api/v1/panel/cms/paginas/{$this->pagina->uuid}/versiones";

        $this->actingAs($editor)->postJson($ruta, ['idioma' => 'xx-XX', 'titulo' => 'Algo'])
            ->assertUnprocessable()->assertJsonValidationErrors(['idioma']);
        $this->actingAs($editor)->postJson($ruta, ['idioma' => 'es-CO'])
            ->assertUnprocessable()->assertJsonValidationErrors(['titulo']);
        $this->actingAs($editor)->postJson($ruta, ['idioma' => 'es-CO', 'titulo' => 'Algo', 'seo_robots' => 'cualquiera'])
            ->assertUnprocessable()->assertJsonValidationErrors(['seo_robots']);
    }

    public function test_edita_un_borrador_pero_no_cambia_su_idioma(): void
    {
        $editor = $this->personaCon(['editor']);
        $version = $this->versionEn('borrador');

        $this->actingAs($editor)->patchJson($this->rutaVersion($version), ['titulo' => 'Nuevo título', 'resumen' => 'Resumen'])
            ->assertOk()->assertJsonPath('data.titulo', 'Nuevo título')->assertJsonPath('data.resumen', 'Resumen');
        $this->actingAs($editor)->patchJson($this->rutaVersion($version), ['idioma' => 'es-CO'])
            ->assertUnprocessable()->assertJsonValidationErrors(['idioma']);
    }

    #[DataProvider('estadosFueraDelBorrador')]
    public function test_una_version_fuera_del_borrador_no_se_edita(string $estado): void
    {
        $version = $this->versionEn($estado);

        $this->actingAs($this->personaCon(['editor']))
            ->patchJson($this->rutaVersion($version), ['titulo' => 'Cambio'])->assertConflict();
        $this->assertSame('Transparencia', $version->refresh()->titulo);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function estadosFueraDelBorrador(): array
    {
        return [
            'en revisión' => ['en_revision'],
            'aprobado' => ['aprobado'],
            'programado' => ['programado'],
            'publicado' => ['publicado'],
            'retirado' => ['retirado'],
            'archivado' => ['archivado'],
        ];
    }

    #[DataProvider('pasosDelFlujo')]
    public function test_cada_paso_del_flujo_lo_da_quien_tiene_su_rol(string $origen, string $destino, string $rol): void
    {
        $version = $this->versionEn($origen);

        $this->actingAs($this->personaCon([$rol]))
            ->postJson($this->rutaVersion($version, '/transiciones'), $this->cuerpoDelPaso($destino))
            ->assertOk()->assertJsonPath('data.estado.codigo', $destino);
        $this->assertSame($destino, $this->estadoDe($version));
    }

    #[DataProvider('pasosDelFlujo')]
    public function test_cada_paso_del_flujo_se_rechaza_a_quien_no_tiene_su_rol(string $origen, string $destino, string $rol): void
    {
        $version = $this->versionEn($origen);
        $otro = $rol === 'editor' ? 'revisor' : 'editor';

        $this->actingAs($this->personaCon([$otro]))
            ->postJson($this->rutaVersion($version, '/transiciones'), $this->cuerpoDelPaso($destino))->assertForbidden();
        $this->assertSame($origen, $this->estadoDe($version));
    }

    public function test_un_paso_que_el_flujo_no_tiene_es_un_422(): void
    {
        $version = $this->versionEn('borrador');
        $todos = $this->personaCon(['editor', 'revisor', 'aprobador', 'administrador_contenido']);

        $this->actingAs($todos)->postJson($this->rutaVersion($version, '/transiciones'), ['estado' => 'publicado'])
            ->assertUnprocessable()->assertJsonValidationErrors(['estado']);
        $this->actingAs($todos)->postJson($this->rutaVersion($version, '/transiciones'), ['estado' => 'inventado'])
            ->assertUnprocessable()->assertJsonValidationErrors(['estado']);
        $this->assertSame('borrador', $this->estadoDe($version));
    }

    #[DataProvider('pasosConMotivo')]
    public function test_los_pasos_que_exigen_motivo_lo_piden(string $origen, string $destino, string $rol): void
    {
        $version = $this->versionEn($origen);
        $ruta = $this->rutaVersion($version, '/transiciones');
        $persona = $this->personaCon([$rol]);

        $this->actingAs($persona)->postJson($ruta, ['estado' => $destino])
            ->assertUnprocessable()->assertJsonValidationErrors(['motivo']);
        $this->actingAs($persona)->postJson($ruta, ['estado' => $destino, 'motivo' => '   '])
            ->assertUnprocessable()->assertJsonValidationErrors(['motivo']);
        $this->assertSame($origen, $this->estadoDe($version));
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function pasosConMotivo(): array
    {
        return array_intersect_key(self::pasosDelFlujo(), array_flip([
            'retirar', 'archivar lo publicado', 'archivar lo retirado', 'reabrir lo retirado', 'archivar un borrador',
        ]));
    }

    public function test_programar_exige_una_fecha_futura_y_la_guarda(): void
    {
        $version = $this->versionEn('aprobado');
        $ruta = $this->rutaVersion($version, '/transiciones');
        $aprobador = $this->personaCon(['aprobador']);

        $this->actingAs($aprobador)->postJson($ruta, ['estado' => 'programado'])
            ->assertUnprocessable()->assertJsonValidationErrors(['programada_para']);
        $this->actingAs($aprobador)->postJson($ruta, ['estado' => 'programado', 'programada_para' => now()->subHour()->toIso8601String()])
            ->assertUnprocessable()->assertJsonValidationErrors(['programada_para']);

        $cuando = now()->addDays(2)->startOfSecond();
        $this->actingAs($aprobador)->postJson($ruta, ['estado' => 'programado', 'programada_para' => $cuando->toIso8601String()])
            ->assertOk()->assertJsonPath('data.estado.codigo', 'programado');
        $this->assertSame($cuando->getTimestamp(), $version->refresh()->programada_para?->getTimestamp());
        $this->assertSame($aprobador->id, $version->aprobador_id);
    }

    public function test_publicar_retira_la_version_anterior_y_deja_una_sola_publicada(): void
    {
        $anterior = $this->versionEn('publicado', null, 'Versión vigente');
        $nueva = $this->versionEn('aprobado', null, 'Versión nueva');
        $aprobador = $this->personaCon(['aprobador']);

        $this->actingAs($aprobador)->postJson($this->rutaVersion($nueva, '/transiciones'), ['estado' => 'publicado'])
            ->assertOk()->assertJsonPath('data.es_publicada', true);

        $this->assertSame('retirado', $this->estadoDe($anterior));
        $this->assertFalse($anterior->es_publicada);
        $this->assertSame("Sustituida por la versión {$nueva->numero_version}.", $anterior->motivo_retiro);
        $this->assertNotNull($anterior->retirado_en);
        $this->assertSame(1, PaginaVersion::query()->where('pagina_id', $this->pagina->id)->where('es_publicada', true)->count());
        $this->assertSame($aprobador->id, $nueva->refresh()->aprobador_id);
        $this->assertNotNull($nueva->publicada_en);
    }

    public function test_aprobar_deja_constancia_del_revisor(): void
    {
        $version = $this->versionEn('en_revision');
        $revisor = $this->personaCon(['revisor']);

        $this->actingAs($revisor)->postJson($this->rutaVersion($version, '/transiciones'), ['estado' => 'aprobado'])->assertOk();

        $this->assertSame($revisor->id, $version->refresh()->revisor_id);
    }

    public function test_retirar_guarda_el_motivo_y_la_fecha(): void
    {
        $version = $this->versionEn('publicado');

        $this->actingAs($this->personaCon(['aprobador']))
            ->postJson($this->rutaVersion($version, '/transiciones'), ['estado' => 'retirado', 'motivo' => 'Contenido desactualizado'])
            ->assertOk()->assertJsonPath('data.motivo_retiro', 'Contenido desactualizado');
        $this->assertNotNull($version->refresh()->retirado_en);
        $this->assertFalse($version->es_publicada);
    }

    public function test_el_rol_de_una_seccion_alcanza_a_sus_paginas_hijas_y_no_a_las_hermanas(): void
    {
        $hija = $this->crearPagina('presupuesto', $this->pagina);
        $hermana = $this->crearPagina('contratacion');
        $editor = $this->personaCon(['editor'], $this->pagina);

        $this->actingAs($editor)->postJson("/api/v1/panel/cms/paginas/{$hija->uuid}/versiones", ['idioma' => 'es-CO', 'titulo' => 'Hija'])
            ->assertCreated();
        $this->actingAs($editor)->postJson("/api/v1/panel/cms/paginas/{$hermana->uuid}/versiones", ['idioma' => 'es-CO', 'titulo' => 'Hermana'])
            ->assertForbidden();
    }

    public function test_el_administrador_tiene_todos_los_roles_editoriales(): void
    {
        $admin = $this->editorDePaginas();
        $admin->assignRole(Role::findByName('admin', 'web'));
        $version = $this->versionEn('en_revision');

        $this->actingAs($admin)->postJson($this->rutaVersion($version, '/transiciones'), ['estado' => 'aprobado'])->assertOk();
        $this->actingAs($admin)->postJson($this->rutaVersion($version, '/transiciones'), ['estado' => 'publicado'])->assertOk();
        $this->actingAs($admin)->postJson($this->rutaVersion($version, '/transiciones'), ['estado' => 'archivado', 'motivo' => 'Cierre'])->assertOk();
        $this->assertSame('archivado', $this->estadoDe($version));
    }

    public function test_el_detalle_dice_a_que_estados_puede_llevarla_quien_consulta(): void
    {
        $version = $this->versionEn('en_revision');

        $this->actingAs($this->personaCon(['revisor']))->getJson($this->rutaVersion($version))
            ->assertOk()->assertJsonPath('data.transiciones_disponibles', ['borrador', 'aprobado']);
        $this->actingAs($this->personaCon(['editor']))->getJson($this->rutaVersion($version))
            ->assertOk()->assertJsonPath('data.transiciones_disponibles', []);
    }

    public function test_el_planificador_publica_lo_programado_que_ya_llego_y_deja_lo_futuro(): void
    {
        $vigente = $this->versionEn('publicado', null, 'Vigente');
        $vencida = $this->versionEn('programado', null, 'Vencida');
        $vencida->update(['programada_para' => now()->subMinute()]);
        $otraPagina = $this->crearPagina('contratacion');
        $futura = $this->versionEn('programado', $otraPagina, 'Futura');
        $futura->update(['programada_para' => now()->addHour()]);

        $this->assertSame(0, Artisan::call('cms:publicar-programadas'));
        $this->assertStringContainsString('Versiones publicadas: 1.', Artisan::output());

        $this->assertSame('publicado', $this->estadoDe($vencida));
        $this->assertSame('retirado', $this->estadoDe($vigente));
        $this->assertSame('programado', $this->estadoDe($futura));
        $this->assertSame(0, Artisan::call('cms:publicar-programadas'));
        $this->assertStringContainsString('Versiones publicadas: 0.', Artisan::output());
    }

    public function test_la_bitacora_guarda_quien_cambio_el_estado(): void
    {
        $version = $this->versionEn('borrador');
        $editor = $this->personaCon(['editor']);

        $this->actingAs($editor)->postJson($this->rutaVersion($version, '/transiciones'), ['estado' => 'en_revision'])->assertOk();

        $registro = DB::table('cms.auditoria_cambio')->where('tabla_afectada', 'pagina_version')
            ->where('registro_id', $version->id)->where('operacion', 'UPDATE')->first();
        $this->assertNotNull($registro);
        $this->assertSame($editor->id, (int) $registro->usuario_id);
    }
}
