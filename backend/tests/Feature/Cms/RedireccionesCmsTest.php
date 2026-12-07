<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\AuditLog;
use App\Models\Cms\Redireccion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * F7.6c · Redirecciones del sitio: alta, edición y baja.
 *
 * Se prueba que cada acción exija su permiso, que el origen y el destino se validen, que un origen no se repita, que una
 * 410 no lleve destino, que ni un bucle directo ni uno por varias redirecciones se puedan crear, y que el sitio público
 * aplique solo las activas.
 */
final class RedireccionesCmsTest extends TestCase
{
    use ConSitioDePrueba;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararElCms();
    }

    private function gestor(): User
    {
        return $this->usuarioCon(['redirecciones.ver', 'redirecciones.crear', 'redirecciones.editar', 'redirecciones.eliminar']);
    }

    private function ruta(): string
    {
        return "/api/v1/panel/cms/sitios/{$this->sitio->uuid}/redirecciones";
    }

    /** @param array<string, mixed> $extra */
    private function crear(User $gestor, array $extra = []): string
    {
        $respuesta = $this->actingAs($gestor)->postJson($this->ruta(), $extra + ['tipo' => '301', 'origen' => '/viejo', 'destino' => '/nuevo']);
        $respuesta->assertCreated();

        return (string) $respuesta->json('data.uuid');
    }

    public function test_crea_una_redireccion_permanente_con_su_autor(): void
    {
        $gestor = $this->gestor();

        $this->actingAs($gestor)->postJson($this->ruta(), ['tipo' => '301', 'origen' => '/viejo', 'destino' => '/nuevo'])
            ->assertCreated()
            ->assertJsonPath('data.tipo.codigo', '301')
            ->assertJsonPath('data.origen', '/viejo')
            ->assertJsonPath('data.destino', '/nuevo')
            ->assertJsonPath('data.es_activa', true);

        $redireccion = Redireccion::query()->firstOrFail();
        $this->assertSame($gestor->id, (int) $redireccion->created_by);
    }

    public function test_el_destino_puede_ser_una_direccion_completa(): void
    {
        $this->actingAs($this->gestor())->postJson($this->ruta(), ['tipo' => '302', 'origen' => '/externo', 'destino' => 'https://www.gov.co/tramite'])
            ->assertCreated()->assertJsonPath('data.destino', 'https://www.gov.co/tramite');
    }

    public function test_valida_el_origen_y_el_destino(): void
    {
        $gestor = $this->gestor();

        $this->actingAs($gestor)->postJson($this->ruta(), [])->assertUnprocessable()->assertJsonValidationErrors(['tipo', 'origen']);
        foreach (['viejo', '//otro.sitio/x', '/con espacio', '/con?consulta=1', '/con#ancla', 'https://otro.co/x'] as $origen) {
            $this->actingAs($gestor)->postJson($this->ruta(), ['tipo' => '301', 'origen' => $origen, 'destino' => '/n'])
                ->assertUnprocessable()->assertJsonValidationErrors(['origen']);
        }
        foreach (['javascript:alert(1)', '//otro.sitio/x', 'nuevo', 'ftp://x.co/a'] as $destino) {
            $this->actingAs($gestor)->postJson($this->ruta(), ['tipo' => '301', 'origen' => '/a', 'destino' => $destino])
                ->assertUnprocessable()->assertJsonValidationErrors(['destino']);
        }
        $this->actingAs($gestor)->postJson($this->ruta(), ['tipo' => '301', 'origen' => '/a'])->assertUnprocessable()->assertJsonValidationErrors(['destino']);
        $this->actingAs($gestor)->postJson($this->ruta(), ['tipo' => '307', 'origen' => '/a', 'destino' => '/b'])->assertUnprocessable()->assertJsonValidationErrors(['tipo']);
        $this->assertSame(0, Redireccion::query()->count());
    }

    public function test_un_origen_no_se_repite_en_el_sitio(): void
    {
        $gestor = $this->gestor();
        $this->crear($gestor);

        $this->actingAs($gestor)->postJson($this->ruta(), ['tipo' => '302', 'origen' => '/viejo', 'destino' => '/otro'])
            ->assertUnprocessable()->assertJsonValidationErrors(['origen']);
    }

    public function test_una_410_no_lleva_destino_aunque_llegue_uno(): void
    {
        $gestor = $this->gestor();

        $this->actingAs($gestor)->postJson($this->ruta(), ['tipo' => '410', 'origen' => '/eliminado', 'destino' => '/sobra'])
            ->assertCreated()->assertJsonPath('data.destino', '');
        $this->actingAs($gestor)->postJson($this->ruta(), ['tipo' => '410', 'origen' => '/otro-eliminado'])
            ->assertCreated()->assertJsonPath('data.destino', '');
    }

    public function test_no_se_crean_bucles_directos_ni_por_varias_redirecciones(): void
    {
        $gestor = $this->gestor();

        $this->actingAs($gestor)->postJson($this->ruta(), ['tipo' => '301', 'origen' => '/a', 'destino' => '/a'])
            ->assertUnprocessable()->assertJsonValidationErrors(['destino']);

        $this->crear($gestor, ['origen' => '/a', 'destino' => '/b']);
        $this->crear($gestor, ['origen' => '/b', 'destino' => '/c']);
        $this->actingAs($gestor)->postJson($this->ruta(), ['tipo' => '301', 'origen' => '/c', 'destino' => '/a'])
            ->assertUnprocessable()->assertJsonValidationErrors(['destino']);
        $this->crear($gestor, ['origen' => '/c', 'destino' => '/d']);
    }

    public function test_una_redireccion_apagada_no_cuenta_para_los_bucles(): void
    {
        $gestor = $this->gestor();
        $this->crear($gestor, ['origen' => '/b', 'destino' => '/a', 'es_activa' => false]);

        $this->crear($gestor, ['origen' => '/a', 'destino' => '/b']);
    }

    public function test_edita_comprobando_el_resultado_completo(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crear($gestor);
        $otra = $this->crear($gestor, ['origen' => '/otra', 'destino' => '/fin']);
        $ruta = "/api/v1/panel/cms/redirecciones/{$uuid}";

        $this->actingAs($gestor)->patchJson($ruta, ['destino' => '/mejor', 'tipo' => '302'])
            ->assertOk()->assertJsonPath('data.destino', '/mejor')->assertJsonPath('data.tipo.codigo', '302');
        $this->actingAs($gestor)->patchJson($ruta, ['origen' => '/otra'])->assertUnprocessable()->assertJsonValidationErrors(['origen']);
        $this->actingAs($gestor)->patchJson($ruta, ['destino' => '/viejo'])->assertUnprocessable()->assertJsonValidationErrors(['destino']);
        $this->actingAs($gestor)->patchJson($ruta, ['tipo' => '410'])->assertOk()->assertJsonPath('data.destino', '');
        $this->actingAs($gestor)->patchJson($ruta, ['tipo' => '301'])->assertUnprocessable()->assertJsonValidationErrors(['destino']);
        $this->actingAs($gestor)->patchJson($ruta, ['es_activa' => false])->assertOk()->assertJsonPath('data.es_activa', false);
        $this->actingAs($gestor)->patchJson("/api/v1/panel/cms/redirecciones/{$otra}", ['origen' => '/otra'])->assertOk();
    }

    public function test_lista_con_busqueda_tipo_y_estado(): void
    {
        $gestor = $this->gestor();
        $this->crear($gestor, ['origen' => '/uno', 'destino' => '/x']);
        $this->crear($gestor, ['tipo' => '302', 'origen' => '/dos', 'destino' => '/y']);
        $this->crear($gestor, ['origen' => '/tres', 'destino' => '/z', 'es_activa' => false]);

        $this->actingAs($gestor)->getJson($this->ruta())->assertOk()->assertJsonPath('meta.total', 3)->assertJsonPath('data.0.origen', '/dos');
        $this->actingAs($gestor)->getJson($this->ruta().'?tipo=302')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.origen', '/dos');
        $this->actingAs($gestor)->getJson($this->ruta().'?activa=0')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.origen', '/tres');
        $this->actingAs($gestor)->getJson($this->ruta().'?activa=1')->assertOk()->assertJsonPath('meta.total', 2);
        $this->actingAs($gestor)->getJson($this->ruta().'?q=%2Fy')->assertOk()->assertJsonPath('meta.total', 1);
        $this->actingAs($gestor)->getJson($this->ruta().'?q=100%25')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_elimina_una_redireccion(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crear($gestor);

        $this->actingAs($gestor)->deleteJson("/api/v1/panel/cms/redirecciones/{$uuid}")->assertOk();
        $this->assertSame(0, Redireccion::query()->count());
        $this->actingAs($gestor)->deleteJson("/api/v1/panel/cms/redirecciones/{$uuid}")->assertNotFound();
    }

    public function test_cada_accion_exige_su_permiso(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crear($gestor);
        $soloVer = $this->usuarioCon(['redirecciones.ver']);

        $this->actingAs($this->usuarioCon([]))->getJson($this->ruta())->assertForbidden();
        $this->actingAs($soloVer)->getJson($this->ruta())->assertOk();
        $this->actingAs($soloVer)->getJson("/api/v1/panel/cms/redirecciones/{$uuid}")->assertOk();
        $this->actingAs($soloVer)->postJson($this->ruta(), ['tipo' => '301', 'origen' => '/z', 'destino' => '/y'])->assertForbidden();
        $this->actingAs($soloVer)->patchJson("/api/v1/panel/cms/redirecciones/{$uuid}", ['destino' => '/q'])->assertForbidden();
        $this->actingAs($soloVer)->deleteJson("/api/v1/panel/cms/redirecciones/{$uuid}")->assertForbidden();
    }

    public function test_sin_sesion_no_se_ven_las_redirecciones_del_panel(): void
    {
        $this->getJson($this->ruta())->assertUnauthorized();
    }

    public function test_el_sitio_publico_aplica_solo_las_activas(): void
    {
        $gestor = $this->gestor();
        $this->crear($gestor, ['origen' => '/activa', 'destino' => '/nueva']);
        $this->crear($gestor, ['origen' => '/apagada', 'destino' => '/x', 'es_activa' => false]);

        $this->assertSame(['/activa'], DB::table('cms.v_redirecciones_activas')->where('sitio_id', $this->sitio->id)->pluck('origen')->all());
    }

    public function test_queda_en_la_auditoria_con_su_modulo(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crear($gestor);
        $this->actingAs($gestor)->patchJson("/api/v1/panel/cms/redirecciones/{$uuid}", ['destino' => '/otro'])->assertOk();
        $this->actingAs($gestor)->deleteJson("/api/v1/panel/cms/redirecciones/{$uuid}")->assertOk();

        foreach (['redireccion_creada', 'redireccion_actualizada', 'redireccion_eliminada'] as $accion) {
            $this->assertTrue(AuditLog::query()->where('accion', $accion)->where('recurso', 'redirecciones')->exists(), $accion);
        }
    }

    public function test_el_rol_admin_recibe_todos_los_permisos_del_modulo(): void
    {
        $this->assertTrue(Role::findByName('admin', 'web')->hasAllPermissions(['redirecciones.ver', 'redirecciones.crear', 'redirecciones.editar', 'redirecciones.eliminar']));
    }
}
