<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * F7.2d · Roles editoriales por sección, dentro de la gestión de usuarios.
 *
 * Los permisos de Spatie (`usuarios.*`) abren la pantalla; el rol editorial de cada sección lo otorga solo quien
 * administra el contenido de ella. Se prueba el alcance por sección, la escalada de privilegios, los duplicados y que
 * un rol otorgado cambie de verdad lo que la persona puede hacer en el flujo editorial.
 */
final class SeccionesEditorialesTest extends TestCase
{
    use ConSitioDePrueba;
    use ConVersionesDePrueba;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararElCms();
        $this->prepararLaPagina();
    }

    private function rutaSecciones(User $usuario): string
    {
        return "/api/v1/panel/usuarios/{$usuario->uuid}/secciones-editoriales";
    }

    /**
     * Quien administra usuarios y es administrador del sitio (el rol `admin` tiene todos los roles editoriales).
     */
    private function administrador(): User
    {
        $admin = $this->usuarioCon(['usuarios.ver', 'usuarios.editar']);
        $admin->assignRole(Role::findByName('admin', 'web'));

        return $admin;
    }

    /**
     * @return array{pagina_uuid: string, rol: string}
     */
    private function cuerpo(string $rol = 'editor', ?string $paginaUuid = null): array
    {
        return ['pagina_uuid' => $paginaUuid ?? $this->pagina->uuid, 'rol' => $rol];
    }

    public function test_sin_permisos_de_usuarios_no_se_ve_ni_se_cambia_nada(): void
    {
        $objetivo = User::factory()->create();
        $sinPermisos = $this->usuarioCon([]);

        $this->actingAs($sinPermisos)->getJson($this->rutaSecciones($objetivo))->assertForbidden();
        $this->actingAs($sinPermisos)->postJson($this->rutaSecciones($objetivo), $this->cuerpo())->assertForbidden();
        $this->actingAs($sinPermisos)->getJson('/api/v1/panel/roles-editoriales')->assertForbidden();
    }

    public function test_los_roles_editoriales_disponibles_son_los_cuatro(): void
    {
        $respuesta = $this->actingAs($this->administrador())->getJson('/api/v1/panel/roles-editoriales')->assertOk();

        $this->assertSame(['editor', 'revisor', 'aprobador', 'administrador_contenido'], array_column($respuesta->json('data'), 'codigo'));
    }

    public function test_el_administrador_otorga_y_lista_un_rol_editorial(): void
    {
        $admin = $this->administrador();
        $objetivo = User::factory()->create();

        $this->actingAs($admin)->postJson($this->rutaSecciones($objetivo), $this->cuerpo('revisor'))
            ->assertCreated()
            ->assertJsonPath('data.rol.codigo', 'revisor')
            ->assertJsonPath('data.pagina.uuid', $this->pagina->uuid)
            ->assertJsonPath('data.otorgado_por', $admin->name);

        $this->actingAs($admin)->getJson($this->rutaSecciones($objetivo))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.pagina.clave', 'transparencia');
        $this->assertSame($admin->id, (int) DB::table('cms.permiso_seccion')->where('usuario_id', $objetivo->id)->value('otorgado_por'));
    }

    public function test_un_rol_repetido_pagina_o_rol_inexistentes_son_422(): void
    {
        $admin = $this->administrador();
        $objetivo = User::factory()->create();
        $ruta = $this->rutaSecciones($objetivo);

        $this->actingAs($admin)->postJson($ruta, $this->cuerpo())->assertCreated();
        $this->actingAs($admin)->postJson($ruta, $this->cuerpo())->assertUnprocessable()->assertJsonValidationErrors(['rol']);
        $this->actingAs($admin)->postJson($ruta, $this->cuerpo('inventado'))->assertUnprocessable()->assertJsonValidationErrors(['rol']);
        $this->actingAs($admin)->postJson($ruta, $this->cuerpo('editor', '00000000-0000-7000-8000-000000000000'))
            ->assertUnprocessable()->assertJsonValidationErrors(['pagina_uuid']);
        $this->assertSame(1, DB::table('cms.permiso_seccion')->count());
    }

    public function test_abrir_la_pantalla_no_basta_para_otorgar_roles(): void
    {
        $gestorDeUsuarios = $this->usuarioCon(['usuarios.ver', 'usuarios.editar']);
        $objetivo = User::factory()->create();

        $this->actingAs($gestorDeUsuarios)->postJson($this->rutaSecciones($objetivo), $this->cuerpo())->assertForbidden();
        $this->assertSame(0, DB::table('cms.permiso_seccion')->count());
    }

    public function test_el_administrador_de_una_seccion_otorga_en_ella_y_en_sus_hijas_pero_no_fuera(): void
    {
        $hija = $this->crearPagina('presupuesto', $this->pagina);
        $ajena = $this->crearPagina('contratacion');
        $jefe = $this->personaCon(['administrador_contenido'], $this->pagina);
        $jefe->givePermissionTo(['usuarios.ver', 'usuarios.editar']);
        $objetivo = User::factory()->create();
        $ruta = $this->rutaSecciones($objetivo);

        $this->actingAs($jefe)->postJson($ruta, $this->cuerpo('editor'))->assertCreated();
        $this->actingAs($jefe)->postJson($ruta, $this->cuerpo('revisor', $hija->uuid))->assertCreated();
        $this->actingAs($jefe)->postJson($ruta, $this->cuerpo('editor', $ajena->uuid))->assertForbidden();
        $this->assertSame(2, DB::table('cms.permiso_seccion')->where('usuario_id', $objetivo->id)->count());
    }

    public function test_un_editor_no_puede_otorgarse_ni_otorgar_roles(): void
    {
        $editor = $this->personaCon(['editor']);
        $editor->givePermissionTo(['usuarios.ver', 'usuarios.editar']);

        $this->actingAs($editor)->postJson($this->rutaSecciones($editor), $this->cuerpo('administrador_contenido'))->assertForbidden();
        $this->assertSame(1, DB::table('cms.permiso_seccion')->count());
    }

    public function test_el_rol_otorgado_cambia_lo_que_la_persona_puede_hacer(): void
    {
        $objetivo = $this->editorDePaginas();
        $ruta = "/api/v1/panel/cms/paginas/{$this->pagina->uuid}/versiones";
        $this->actingAs($objetivo)->postJson($ruta, ['idioma' => 'es-CO', 'titulo' => 'Antes'])->assertForbidden();

        $this->actingAs($this->administrador())->postJson($this->rutaSecciones($objetivo), $this->cuerpo('editor'))->assertCreated();

        $this->actingAs($objetivo)->postJson($ruta, ['idioma' => 'es-CO', 'titulo' => 'Después'])->assertCreated();
    }

    public function test_revoca_un_rol_y_la_persona_lo_pierde(): void
    {
        $admin = $this->administrador();
        $objetivo = $this->editorDePaginas();
        $permiso = (int) $this->actingAs($admin)->postJson($this->rutaSecciones($objetivo), $this->cuerpo('editor'))->json('data.id');
        $ruta = "/api/v1/panel/cms/paginas/{$this->pagina->uuid}/versiones";
        $this->actingAs($objetivo)->postJson($ruta, ['idioma' => 'es-CO', 'titulo' => 'Con rol'])->assertCreated();

        $this->actingAs($admin)->deleteJson($this->rutaSecciones($objetivo)."/{$permiso}")->assertOk();

        $this->assertSame(0, DB::table('cms.permiso_seccion')->count());
        $this->actingAs($objetivo)->postJson($ruta, ['idioma' => 'es-CO', 'titulo' => 'Sin rol'])->assertForbidden();
    }

    public function test_no_se_revoca_el_permiso_de_otro_usuario_ni_sin_ser_administrador_de_la_seccion(): void
    {
        $admin = $this->administrador();
        $uno = User::factory()->create();
        $otro = User::factory()->create();
        $permiso = (int) $this->actingAs($admin)->postJson($this->rutaSecciones($uno), $this->cuerpo('editor'))->json('data.id');

        $this->actingAs($admin)->deleteJson($this->rutaSecciones($otro)."/{$permiso}")->assertUnprocessable();

        $gestor = $this->usuarioCon(['usuarios.ver', 'usuarios.editar']);
        $this->actingAs($gestor)->deleteJson($this->rutaSecciones($uno)."/{$permiso}")->assertForbidden();
        $this->assertSame(1, DB::table('cms.permiso_seccion')->count());
    }

    public function test_un_usuario_que_no_existe_es_404(): void
    {
        $this->actingAs($this->administrador())
            ->getJson('/api/v1/panel/usuarios/00000000-0000-7000-8000-000000000000/secciones-editoriales')->assertNotFound();
    }

    public function test_otorgar_y_revocar_quedan_en_la_auditoria_del_sistema(): void
    {
        $admin = $this->administrador();
        $objetivo = User::factory()->create();

        $permiso = (int) $this->actingAs($admin)->postJson($this->rutaSecciones($objetivo), $this->cuerpo('aprobador'))->json('data.id');
        $this->actingAs($admin)->deleteJson($this->rutaSecciones($objetivo)."/{$permiso}")->assertOk();

        $otorgada = AuditLog::query()->where('accion', 'seccion_editorial_otorgada')->first();
        $this->assertNotNull($otorgada);
        $this->assertSame($admin->id, $otorgada->causer_id);
        $this->assertSame($objetivo->id, $otorgada->recurso_id);
        $this->assertEqualsCanonicalizing(['pagina' => 'transparencia', 'rol' => 'aprobador'], $otorgada->cambios);
        $this->assertSame(1, AuditLog::query()->where('accion', 'seccion_editorial_revocada')->count());
    }
}
