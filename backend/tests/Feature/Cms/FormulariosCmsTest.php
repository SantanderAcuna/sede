<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\AuditLog;
use App\Models\Cms\Formulario;
use App\Models\Cms\FormularioCampo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * F7.6d · Formularios del sitio y sus campos.
 *
 * Se prueba que cada acción exija su permiso, que se apliquen al guardar las mismas defensas del sitio público (acción
 * propia, solo POST, nombres de campo válidos y únicos, patrones seguros), que las selecciones lleven opciones, que el
 * orden se pueda cambiar y que lo que se guarda llegue completo en el detalle.
 */
final class FormulariosCmsTest extends TestCase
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
        return $this->usuarioCon(['formularios.ver', 'formularios.crear', 'formularios.editar']);
    }

    private function ruta(): string
    {
        return "/api/v1/panel/cms/sitios/{$this->sitio->uuid}/formularios";
    }

    /** @param array<string, mixed> $extra */
    private function crearFormulario(User $gestor, array $extra = []): string
    {
        $respuesta = $this->actingAs($gestor)->postJson($this->ruta(), $extra + [
            'clave' => 'contacto', 'nombre' => 'Contacto', 'accion' => '/api/v1/contacto',
            'mensaje_exito' => 'Gracias, recibimos su mensaje.', 'mensaje_error' => 'No se pudo enviar. Intente de nuevo.',
        ]);
        $respuesta->assertCreated();

        return (string) $respuesta->json('data.uuid');
    }

    /** @param array<string, mixed> $extra */
    private function agregarCampo(User $gestor, string $formulario, array $extra = []): int
    {
        $respuesta = $this->actingAs($gestor)->postJson("/api/v1/panel/cms/formularios/{$formulario}/campos", $extra + ['tipo' => 'texto', 'nombre' => 'nombre', 'etiqueta' => 'Nombre']);
        $respuesta->assertCreated();

        return (int) $respuesta->json('data.id');
    }

    public function test_crea_un_formulario_que_siempre_envia_por_post(): void
    {
        $gestor = $this->gestor();

        $this->actingAs($gestor)->postJson($this->ruta(), [
            'clave' => 'contacto', 'nombre' => 'Contacto', 'accion' => '/api/v1/contacto', 'mensaje_exito' => 'Gracias.', 'mensaje_error' => 'Falló.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.metodo', 'POST')
            ->assertJsonPath('data.activo', true)
            ->assertJsonPath('data.total_campos', 0)
            ->assertJsonPath('data.campos', []);

        $this->assertSame($gestor->id, (int) Formulario::query()->firstOrFail()->created_by);
    }

    public function test_valida_el_alta_con_mensajes_por_campo(): void
    {
        $gestor = $this->gestor();

        $this->actingAs($gestor)->postJson($this->ruta(), [])->assertUnprocessable()
            ->assertJsonValidationErrors(['clave', 'nombre', 'accion', 'mensaje_exito', 'mensaje_error']);
        $this->actingAs($gestor)->postJson($this->ruta(), ['clave' => 'Mala Clave', 'nombre' => 'x', 'accion' => '/x', 'mensaje_exito' => 'a', 'mensaje_error' => 'b'])
            ->assertUnprocessable()->assertJsonValidationErrors(['clave']);
        $this->actingAs($gestor)->postJson($this->ruta(), ['clave' => 'a', 'nombre' => 'x', 'accion' => '/x', 'mensaje_exito' => 'a', 'mensaje_error' => 'b', 'metodo' => 'GET'])
            ->assertUnprocessable()->assertJsonValidationErrors(['metodo']);
        $this->assertSame(0, Formulario::query()->count());
    }

    public function test_la_accion_solo_admite_una_ruta_propia_del_sitio(): void
    {
        $gestor = $this->gestor();
        $base = ['clave' => 'f', 'nombre' => 'F', 'mensaje_exito' => 'a', 'mensaje_error' => 'b'];

        foreach (['https://otro.sitio/enviar', '//otro.sitio/x', '/\\otro.sitio', 'enviar', 'javascript:alert(1)', '/con espacio'] as $accion) {
            $this->actingAs($gestor)->postJson($this->ruta(), $base + ['accion' => $accion])->assertUnprocessable()->assertJsonValidationErrors(['accion']);
        }
        $this->actingAs($gestor)->postJson($this->ruta(), $base + ['accion' => '/api/v1/pqrsd'])->assertCreated();
    }

    public function test_la_clave_no_se_repite_en_el_sitio_ni_cambia_despues(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crearFormulario($gestor);

        $this->actingAs($gestor)->postJson($this->ruta(), ['clave' => 'contacto', 'nombre' => 'Otro', 'accion' => '/x', 'mensaje_exito' => 'a', 'mensaje_error' => 'b'])
            ->assertUnprocessable()->assertJsonValidationErrors(['clave']);
        $this->actingAs($gestor)->patchJson("/api/v1/panel/cms/formularios/{$uuid}", ['clave' => 'otra'])->assertUnprocessable()->assertJsonValidationErrors(['clave']);
    }

    public function test_edita_los_datos_y_lo_desactiva_sin_borrarlo(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crearFormulario($gestor);

        $this->actingAs($gestor)->patchJson("/api/v1/panel/cms/formularios/{$uuid}", ['nombre' => 'Contáctenos', 'accion' => '/api/v1/otra', 'activo' => false])
            ->assertOk()->assertJsonPath('data.nombre', 'Contáctenos')->assertJsonPath('data.accion', '/api/v1/otra')->assertJsonPath('data.activo', false);
        $this->actingAs($gestor)->patchJson("/api/v1/panel/cms/formularios/{$uuid}", ['accion' => 'https://otro.sitio/x'])->assertUnprocessable()->assertJsonValidationErrors(['accion']);
        $this->actingAs($gestor)->patchJson("/api/v1/panel/cms/formularios/{$uuid}", ['metodo' => 'GET'])->assertUnprocessable()->assertJsonValidationErrors(['metodo']);
    }

    public function test_agrega_campos_en_orden_y_el_detalle_los_trae_completos(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crearFormulario($gestor);
        $this->agregarCampo($gestor, $uuid);
        $this->agregarCampo($gestor, $uuid, ['tipo' => 'correo', 'nombre' => 'correo', 'etiqueta' => 'Correo', 'requerido' => true, 'ayuda' => 'Para responderle']);

        $this->actingAs($gestor)->getJson("/api/v1/panel/cms/formularios/{$uuid}")
            ->assertOk()
            ->assertJsonPath('data.total_campos', 2)
            ->assertJsonPath('data.campos.0.nombre', 'nombre')
            ->assertJsonPath('data.campos.0.orden', 1)
            ->assertJsonPath('data.campos.1.tipo.codigo', 'correo')
            ->assertJsonPath('data.campos.1.requerido', true)
            ->assertJsonPath('data.campos.1.orden', 2);
    }

    public function test_valida_el_nombre_el_tipo_y_que_el_nombre_no_se_repita(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crearFormulario($gestor);
        $ruta = "/api/v1/panel/cms/formularios/{$uuid}/campos";
        $this->agregarCampo($gestor, $uuid);

        foreach (['Nombre', '1nombre', 'con espacio', 'con-guion'] as $nombre) {
            $this->actingAs($gestor)->postJson($ruta, ['tipo' => 'texto', 'nombre' => $nombre, 'etiqueta' => 'X'])->assertUnprocessable()->assertJsonValidationErrors(['nombre']);
        }
        $this->actingAs($gestor)->postJson($ruta, ['tipo' => 'texto', 'nombre' => 'nombre', 'etiqueta' => 'Otro'])->assertUnprocessable()->assertJsonValidationErrors(['nombre']);
        $this->actingAs($gestor)->postJson($ruta, ['tipo' => 'inventado', 'nombre' => 'otro', 'etiqueta' => 'X'])->assertUnprocessable()->assertJsonValidationErrors(['tipo']);
        $this->actingAs($gestor)->postJson($ruta, [])->assertUnprocessable()->assertJsonValidationErrors(['tipo', 'nombre', 'etiqueta']);
    }

    public function test_una_seleccion_lleva_opciones_y_los_demas_tipos_no(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crearFormulario($gestor);
        $ruta = "/api/v1/panel/cms/formularios/{$uuid}/campos";

        $this->actingAs($gestor)->postJson($ruta, ['tipo' => 'seleccion', 'nombre' => 'asunto', 'etiqueta' => 'Asunto'])->assertUnprocessable()->assertJsonValidationErrors(['opciones']);
        $this->actingAs($gestor)->postJson($ruta, ['tipo' => 'seleccion', 'nombre' => 'asunto', 'etiqueta' => 'Asunto', 'opciones' => [['valor' => 'a', 'etiqueta' => 'A'], ['valor' => 'a', 'etiqueta' => 'Otra A']]])
            ->assertUnprocessable()->assertJsonValidationErrors(['opciones']);
        $this->actingAs($gestor)->postJson($ruta, ['tipo' => 'texto', 'nombre' => 'libre', 'etiqueta' => 'Libre', 'opciones' => [['valor' => 'a', 'etiqueta' => 'A']]])
            ->assertUnprocessable()->assertJsonValidationErrors(['opciones']);

        $this->actingAs($gestor)->postJson($ruta, ['tipo' => 'seleccion', 'nombre' => 'asunto', 'etiqueta' => 'Asunto', 'opciones' => [['valor' => 'queja', 'etiqueta' => 'Queja'], ['valor' => 'sugerencia', 'etiqueta' => 'Sugerencia']]])
            ->assertCreated()->assertJsonPath('data.opciones.0.valor', 'queja')->assertJsonPath('data.opciones.1.etiqueta', 'Sugerencia');
    }

    public function test_los_patrones_de_validacion_son_seguros(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crearFormulario($gestor);
        $ruta = "/api/v1/panel/cms/formularios/{$uuid}/campos";
        $campo = ['tipo' => 'texto', 'etiqueta' => 'X'];

        foreach (['(a+)+$', '(a*)*b', '([a-z]+)*', '(.+){2,}', str_repeat('a', 201), '[abc', '(sin cerrar'] as $i => $patron) {
            $this->actingAs($gestor)->postJson($ruta, $campo + ['nombre' => "campo{$i}", 'patron_validacion' => $patron])
                ->assertUnprocessable()->assertJsonValidationErrors(['patron_validacion']);
        }
        $this->actingAs($gestor)->postJson($ruta, $campo + ['nombre' => 'documento', 'patron_validacion' => '^[0-9]{6,12}$'])->assertCreated();
    }

    public function test_edita_un_campo_comprobando_el_resultado_completo(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crearFormulario($gestor);
        $primero = $this->agregarCampo($gestor, $uuid);
        $this->agregarCampo($gestor, $uuid, ['nombre' => 'segundo', 'etiqueta' => 'Segundo']);
        $ruta = "/api/v1/panel/cms/formularios/{$uuid}/campos/{$primero}";

        $this->actingAs($gestor)->patchJson($ruta, ['etiqueta' => 'Su nombre completo', 'requerido' => true])->assertOk()
            ->assertJsonPath('data.etiqueta', 'Su nombre completo')->assertJsonPath('data.requerido', true)->assertJsonPath('data.nombre', 'nombre');
        $this->actingAs($gestor)->patchJson($ruta, ['nombre' => 'segundo'])->assertUnprocessable()->assertJsonValidationErrors(['nombre']);
        $this->actingAs($gestor)->patchJson($ruta, ['tipo' => 'seleccion'])->assertUnprocessable()->assertJsonValidationErrors(['opciones']);
        $this->actingAs($gestor)->patchJson($ruta, ['tipo' => 'seleccion', 'opciones' => [['valor' => 'a', 'etiqueta' => 'A']]])->assertOk()->assertJsonPath('data.opciones.0.valor', 'a');
        $this->actingAs($gestor)->patchJson($ruta, ['tipo' => 'texto'])->assertOk()->assertJsonPath('data.opciones', []);
        $this->actingAs($gestor)->patchJson($ruta, ['nombre' => 'nombre'])->assertOk();
    }

    public function test_reemplaza_las_opciones_de_una_seleccion(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crearFormulario($gestor);
        $campo = $this->agregarCampo($gestor, $uuid, ['tipo' => 'seleccion', 'nombre' => 'asunto', 'etiqueta' => 'Asunto', 'opciones' => [['valor' => 'a', 'etiqueta' => 'A'], ['valor' => 'b', 'etiqueta' => 'B']]]);

        $this->actingAs($gestor)->patchJson("/api/v1/panel/cms/formularios/{$uuid}/campos/{$campo}", ['opciones' => [['valor' => 'c', 'etiqueta' => 'C']]])
            ->assertOk()->assertJsonCount(1, 'data.opciones')->assertJsonPath('data.opciones.0.valor', 'c');
        $this->assertSame(1, DB::table('cms.campo_opcion')->where('campo_id', $campo)->count());
    }

    public function test_cambia_el_orden_de_los_campos_y_exige_la_lista_completa(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crearFormulario($gestor);
        $a = $this->agregarCampo($gestor, $uuid);
        $b = $this->agregarCampo($gestor, $uuid, ['nombre' => 'segundo', 'etiqueta' => 'Segundo']);
        $ruta = "/api/v1/panel/cms/formularios/{$uuid}/campos/orden";

        $this->actingAs($gestor)->putJson($ruta, ['campos' => [$b, $a]])->assertOk();
        $this->actingAs($gestor)->getJson("/api/v1/panel/cms/formularios/{$uuid}")->assertJsonPath('data.campos.0.nombre', 'segundo')->assertJsonPath('data.campos.1.nombre', 'nombre');
        $this->actingAs($gestor)->putJson($ruta, ['campos' => [$a]])->assertUnprocessable()->assertJsonValidationErrors(['campos']);
        $this->actingAs($gestor)->putJson($ruta, ['campos' => [$a, $a]])->assertUnprocessable()->assertJsonValidationErrors(['campos']);
        $this->actingAs($gestor)->putJson($ruta, ['campos' => [$a, $b, 999999]])->assertUnprocessable()->assertJsonValidationErrors(['campos']);
    }

    public function test_quita_un_campo_con_sus_opciones_y_no_toca_los_de_otro_formulario(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crearFormulario($gestor);
        $otro = $this->crearFormulario($gestor, ['clave' => 'otro', 'nombre' => 'Otro']);
        $campo = $this->agregarCampo($gestor, $uuid, ['tipo' => 'seleccion', 'nombre' => 'asunto', 'etiqueta' => 'Asunto', 'opciones' => [['valor' => 'a', 'etiqueta' => 'A']]]);
        $ajeno = $this->agregarCampo($gestor, $otro);

        $this->actingAs($gestor)->deleteJson("/api/v1/panel/cms/formularios/{$uuid}/campos/{$ajeno}")->assertNotFound();
        $this->assertSame(1, FormularioCampo::query()->where('id', $ajeno)->count());
        $this->actingAs($gestor)->deleteJson("/api/v1/panel/cms/formularios/{$uuid}/campos/{$campo}")->assertOk();
        $this->assertSame(0, DB::table('cms.campo_opcion')->where('campo_id', $campo)->count());
    }

    public function test_lista_con_busqueda_y_estado(): void
    {
        $gestor = $this->gestor();
        $this->crearFormulario($gestor, ['clave' => 'contacto', 'nombre' => 'Contacto']);
        $this->crearFormulario($gestor, ['clave' => 'pqrsd', 'nombre' => 'Peticiones', 'activo' => false]);

        $this->actingAs($gestor)->getJson($this->ruta())->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('data.0.nombre', 'Contacto');
        $this->actingAs($gestor)->getJson($this->ruta().'?activo=0')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.clave', 'pqrsd');
        $this->actingAs($gestor)->getJson($this->ruta().'?q=petic')->assertOk()->assertJsonPath('meta.total', 1);
        $this->actingAs($gestor)->getJson($this->ruta().'?q=100%25')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_cada_accion_exige_su_permiso(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crearFormulario($gestor);
        $campo = $this->agregarCampo($gestor, $uuid);
        $soloVer = $this->usuarioCon(['formularios.ver']);
        $base = "/api/v1/panel/cms/formularios/{$uuid}";

        $this->actingAs($this->usuarioCon([]))->getJson($this->ruta())->assertForbidden();
        $this->actingAs($soloVer)->getJson($this->ruta())->assertOk();
        $this->actingAs($soloVer)->getJson($base)->assertOk();
        $this->actingAs($soloVer)->postJson($this->ruta(), ['clave' => 'z', 'nombre' => 'Z', 'accion' => '/z', 'mensaje_exito' => 'a', 'mensaje_error' => 'b'])->assertForbidden();
        $this->actingAs($soloVer)->patchJson($base, ['nombre' => 'X'])->assertForbidden();
        $this->actingAs($soloVer)->postJson("{$base}/campos", ['tipo' => 'texto', 'nombre' => 'z', 'etiqueta' => 'Z'])->assertForbidden();
        $this->actingAs($soloVer)->patchJson("{$base}/campos/{$campo}", ['etiqueta' => 'X'])->assertForbidden();
        $this->actingAs($soloVer)->putJson("{$base}/campos/orden", ['campos' => [$campo]])->assertForbidden();
        $this->actingAs($soloVer)->deleteJson("{$base}/campos/{$campo}")->assertForbidden();
    }

    public function test_sin_sesion_no_se_ven_los_formularios_del_panel(): void
    {
        $this->getJson($this->ruta())->assertUnauthorized();
    }

    public function test_el_sitio_publico_recibe_el_formulario_con_sus_campos(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crearFormulario($gestor);
        $this->agregarCampo($gestor, $uuid, ['tipo' => 'seleccion', 'nombre' => 'asunto', 'etiqueta' => 'Asunto', 'opciones' => [['valor' => 'a', 'etiqueta' => 'A']]]);

        $fila = DB::table('cms.formulario')->where('uuid', $uuid)->first();
        $this->assertNotNull($fila);
        $this->assertSame('POST', $fila->metodo);
        $this->assertSame(1, DB::table('cms.formulario_campo')->where('formulario_id', $fila->id)->count());
    }

    public function test_queda_en_la_auditoria_con_su_modulo(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crearFormulario($gestor);
        $campo = $this->agregarCampo($gestor, $uuid);
        $base = "/api/v1/panel/cms/formularios/{$uuid}";
        $this->actingAs($gestor)->patchJson($base, ['nombre' => 'Otro'])->assertOk();
        $this->actingAs($gestor)->patchJson("{$base}/campos/{$campo}", ['etiqueta' => 'X'])->assertOk();
        $this->actingAs($gestor)->putJson("{$base}/campos/orden", ['campos' => [$campo]])->assertOk();
        $this->actingAs($gestor)->deleteJson("{$base}/campos/{$campo}")->assertOk();

        foreach (['formulario_creado', 'formulario_actualizado', 'formulario_campo_creado', 'formulario_campo_actualizado', 'formulario_campos_ordenados', 'formulario_campo_eliminado'] as $accion) {
            $this->assertTrue(AuditLog::query()->where('accion', $accion)->where('recurso', 'formularios')->exists(), $accion);
        }
    }

    public function test_el_rol_admin_recibe_los_permisos_del_modulo(): void
    {
        $this->assertTrue(Role::findByName('admin', 'web')->hasAllPermissions(['formularios.ver', 'formularios.crear', 'formularios.editar']));
    }
}
