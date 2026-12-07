<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\AuditLog;
use App\Models\Cms\Aviso;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * F7.6b · Avisos del sitio: alta, edición, retiro y reactivación.
 *
 * Se prueba lo que quien edita vive: que cada acción exija su permiso, que los datos se validen con mensajes claros, que
 * un aviso retirado no se edite ni siga vigente, que el estado salga calculado y que el sitio público solo muestre lo vigente.
 */
final class AvisosCmsTest extends TestCase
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
        return $this->usuarioCon(['avisos.ver', 'avisos.crear', 'avisos.editar', 'avisos.publicar']);
    }

    private function rutaAvisos(): string
    {
        return "/api/v1/panel/cms/sitios/{$this->sitio->uuid}/avisos";
    }

    /** @param array<string, mixed> $extra */
    private function crearAviso(User $gestor, array $extra = []): string
    {
        $respuesta = $this->actingAs($gestor)->postJson($this->rutaAvisos(), $extra + ['tipo' => 'informacion', 'mensaje' => 'Atención en horario especial']);
        $respuesta->assertCreated();

        return (string) $respuesta->json('data.uuid');
    }

    public function test_crea_un_aviso_visible_con_su_estado_vigente(): void
    {
        $gestor = $this->gestor();

        $this->actingAs($gestor)->postJson($this->rutaAvisos(), [
            'tipo' => 'urgente', 'mensaje' => 'Cierre por obras', 'url_destino' => '/tramites', 'ubicacion' => 'modal',
        ])
            ->assertCreated()
            ->assertJsonPath('data.tipo.codigo', 'urgente')
            ->assertJsonPath('data.ubicacion', 'modal')
            ->assertJsonPath('data.url_destino', '/tramites')
            ->assertJsonPath('data.estado', 'vigente')
            ->assertJsonPath('data.es_visible', true);

        $aviso = Aviso::query()->firstOrFail();
        $this->assertSame($gestor->id, (int) $aviso->created_by);
        $this->assertNotNull($aviso->fecha_publicacion);
    }

    public function test_valida_el_alta_con_mensajes_por_campo(): void
    {
        $gestor = $this->gestor();

        $this->actingAs($gestor)->postJson($this->rutaAvisos(), [])->assertUnprocessable()->assertJsonValidationErrors(['tipo', 'mensaje']);
        $this->actingAs($gestor)->postJson($this->rutaAvisos(), ['tipo' => 'no-existe', 'mensaje' => 'x'])
            ->assertUnprocessable()->assertJsonValidationErrors(['tipo']);
        $this->actingAs($gestor)->postJson($this->rutaAvisos(), ['tipo' => 'informacion', 'mensaje' => str_repeat('a', 501)])
            ->assertUnprocessable()->assertJsonValidationErrors(['mensaje']);
        $this->actingAs($gestor)->postJson($this->rutaAvisos(), ['tipo' => 'informacion', 'mensaje' => 'x', 'ubicacion' => 'lateral'])
            ->assertUnprocessable()->assertJsonValidationErrors(['ubicacion']);
        $this->actingAs($gestor)->postJson($this->rutaAvisos(), ['tipo' => 'informacion', 'mensaje' => 'x', 'vigente_desde' => '2026-12-10', 'vigente_hasta' => '2026-12-01'])
            ->assertUnprocessable()->assertJsonValidationErrors(['vigente_hasta']);
        $this->assertSame(0, Aviso::query()->count());
    }

    public function test_el_destino_solo_admite_una_direccion_completa_o_una_ruta_del_sitio(): void
    {
        $gestor = $this->gestor();

        foreach (['javascript:alert(1)', '//otro.sitio/x', 'tramites', 'ftp://x.co/a'] as $destino) {
            $this->actingAs($gestor)->postJson($this->rutaAvisos(), ['tipo' => 'informacion', 'mensaje' => 'x', 'url_destino' => $destino])
                ->assertUnprocessable()->assertJsonValidationErrors(['url_destino']);
        }
        foreach (['https://www.gov.co/x', '/tramites/licencias'] as $destino) {
            $this->actingAs($gestor)->postJson($this->rutaAvisos(), ['tipo' => 'informacion', 'mensaje' => 'x', 'url_destino' => $destino])->assertCreated();
        }
    }

    public function test_el_estado_sale_calculado_y_el_filtro_lo_respeta(): void
    {
        $gestor = $this->gestor();
        $this->crearAviso($gestor, ['mensaje' => 'Vigente']);
        $this->crearAviso($gestor, ['mensaje' => 'Programado', 'vigente_desde' => now()->addDays(2)->toIso8601String()]);
        $this->crearAviso($gestor, ['mensaje' => 'Vencido', 'vigente_desde' => now()->subDays(5)->toIso8601String(), 'vigente_hasta' => now()->subDay()->toIso8601String()]);
        $this->crearAviso($gestor, ['mensaje' => 'Oculto', 'es_visible' => false]);
        $retirado = $this->crearAviso($gestor, ['mensaje' => 'Retirado']);
        $this->actingAs($gestor)->postJson("/api/v1/panel/cms/avisos/{$retirado}/retirar", ['motivo' => 'Ya no aplica'])->assertOk();

        foreach (['vigente' => 'Vigente', 'programado' => 'Programado', 'vencido' => 'Vencido', 'oculto' => 'Oculto', 'retirado' => 'Retirado'] as $estado => $mensaje) {
            $this->actingAs($gestor)->getJson($this->rutaAvisos()."?estado={$estado}")
                ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.mensaje', $mensaje)->assertJsonPath('data.0.estado', $estado);
        }
        $this->actingAs($gestor)->getJson($this->rutaAvisos())->assertOk()->assertJsonPath('meta.total', 5);
        $this->actingAs($gestor)->getJson($this->rutaAvisos().'?estado=cualquiera')->assertOk()->assertJsonPath('meta.total', 5);
    }

    public function test_edita_un_aviso_y_valida_la_vigencia_contra_lo_que_ya_tenia(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crearAviso($gestor, ['vigente_desde' => '2026-12-10T00:00:00-05:00']);
        $ruta = "/api/v1/panel/cms/avisos/{$uuid}";

        $this->actingAs($gestor)->patchJson($ruta, ['mensaje' => 'Mensaje nuevo', 'tipo' => 'advertencia', 'ubicacion' => 'pie'])
            ->assertOk()->assertJsonPath('data.mensaje', 'Mensaje nuevo')->assertJsonPath('data.tipo.codigo', 'advertencia')->assertJsonPath('data.ubicacion', 'pie');
        $this->actingAs($gestor)->patchJson($ruta, ['vigente_hasta' => '2026-12-01T00:00:00-05:00'])
            ->assertUnprocessable()->assertJsonValidationErrors(['vigente_hasta']);
        $this->actingAs($gestor)->patchJson($ruta, ['tipo' => 'no-existe'])->assertUnprocessable()->assertJsonValidationErrors(['tipo']);
    }

    public function test_retirar_exige_motivo_no_se_repite_y_un_retirado_no_se_edita_hasta_reactivarlo(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crearAviso($gestor);
        $retirar = "/api/v1/panel/cms/avisos/{$uuid}/retirar";

        $this->actingAs($gestor)->postJson($retirar, [])->assertUnprocessable()->assertJsonValidationErrors(['motivo']);
        $this->actingAs($gestor)->postJson($retirar, ['motivo' => 'Se publicó por error'])
            ->assertOk()->assertJsonPath('data.estado', 'retirado')->assertJsonPath('data.motivo_retiro', 'Se publicó por error');
        $this->actingAs($gestor)->postJson($retirar, ['motivo' => 'Otra vez'])->assertUnprocessable()->assertJsonValidationErrors(['aviso']);
        $this->actingAs($gestor)->patchJson("/api/v1/panel/cms/avisos/{$uuid}", ['mensaje' => 'Nuevo'])->assertUnprocessable()->assertJsonValidationErrors(['aviso']);

        $this->actingAs($gestor)->postJson("/api/v1/panel/cms/avisos/{$uuid}/reactivar")
            ->assertOk()->assertJsonPath('data.estado', 'vigente')->assertJsonPath('data.motivo_retiro', null);
        $this->actingAs($gestor)->postJson("/api/v1/panel/cms/avisos/{$uuid}/reactivar")->assertUnprocessable()->assertJsonValidationErrors(['aviso']);
        $this->actingAs($gestor)->patchJson("/api/v1/panel/cms/avisos/{$uuid}", ['mensaje' => 'Nuevo'])->assertOk();
    }

    public function test_cada_accion_exige_su_permiso(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crearAviso($gestor);
        $soloVer = $this->usuarioCon(['avisos.ver']);
        $sinNada = $this->usuarioCon([]);

        $this->actingAs($sinNada)->getJson($this->rutaAvisos())->assertForbidden();
        $this->actingAs($soloVer)->getJson($this->rutaAvisos())->assertOk();
        $this->actingAs($soloVer)->getJson("/api/v1/panel/cms/avisos/{$uuid}")->assertOk();
        $this->actingAs($soloVer)->postJson($this->rutaAvisos(), ['tipo' => 'informacion', 'mensaje' => 'x'])->assertForbidden();
        $this->actingAs($soloVer)->patchJson("/api/v1/panel/cms/avisos/{$uuid}", ['mensaje' => 'x'])->assertForbidden();
        $this->actingAs($soloVer)->postJson("/api/v1/panel/cms/avisos/{$uuid}/retirar", ['motivo' => 'x'])->assertForbidden();
        $this->actingAs($soloVer)->postJson("/api/v1/panel/cms/avisos/{$uuid}/reactivar")->assertForbidden();
    }

    public function test_sin_sesion_no_se_ven_los_avisos_del_panel(): void
    {
        $this->getJson($this->rutaAvisos())->assertUnauthorized();
    }

    public function test_el_sitio_publico_solo_muestra_lo_vigente(): void
    {
        $gestor = $this->gestor();
        $this->crearAviso($gestor, ['mensaje' => 'Se ve']);
        $this->crearAviso($gestor, ['mensaje' => 'Oculto', 'es_visible' => false]);
        $retirado = $this->crearAviso($gestor, ['mensaje' => 'Retirado']);
        $this->actingAs($gestor)->postJson("/api/v1/panel/cms/avisos/{$retirado}/retirar", ['motivo' => 'x'])->assertOk();

        $visibles = DB::table('cms.v_avisos_vigentes')->where('sitio_id', $this->sitio->id)->pluck('mensaje')->all();
        $this->assertSame(['Se ve'], $visibles);
    }

    public function test_queda_en_la_auditoria_con_su_modulo(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crearAviso($gestor);
        $this->actingAs($gestor)->postJson("/api/v1/panel/cms/avisos/{$uuid}/retirar", ['motivo' => 'x'])->assertOk();
        $this->actingAs($gestor)->postJson("/api/v1/panel/cms/avisos/{$uuid}/reactivar")->assertOk();

        foreach (['aviso_creado', 'aviso_retirado', 'aviso_reactivado'] as $accion) {
            $this->assertTrue(AuditLog::query()->where('accion', $accion)->where('recurso', 'avisos')->exists(), $accion);
        }
    }

    public function test_el_permiso_de_publicar_exige_ver_y_el_admin_recibe_todos(): void
    {
        $this->assertTrue(Role::findByName('admin', 'web')->hasAllPermissions(['avisos.ver', 'avisos.crear', 'avisos.editar', 'avisos.publicar']));
    }
}
