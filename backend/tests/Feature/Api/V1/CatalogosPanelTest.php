<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\AuditLog;
use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\Sede;
use App\Models\TipoContacto;
use App\Models\User;
use App\Support\Acceso\CatalogoPermisos;
use Database\Seeders\EntidadSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 1: gestión de dependencias, contactos y sedes desde el panel.
 *
 * Lo que se protege: sin sesión no se entra (401); con sesión pero sin permiso
 * tampoco (403); y con el permiso del módulo se puede listar, crear y actualizar.
 */
final class CatalogosPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermissionSeeder::class, EntidadSeeder::class]);
    }

    private function gestor(string $modulo): User
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(CatalogoPermisos::de($modulo));

        return $usuario;
    }

    private function entidadId(): int
    {
        return (int) Entidad::query()->value('id');
    }

    public function test_sin_sesion_es_401(): void
    {
        $this->getJson('/api/v1/panel/catalogos/dependencias')->assertUnauthorized();
        $this->getJson('/api/v1/panel/catalogos/contactos')->assertUnauthorized();
        $this->getJson('/api/v1/panel/catalogos/sedes')->assertUnauthorized();
    }

    public function test_sin_permiso_es_403(): void
    {
        $sinPermiso = User::factory()->create();

        $this->actingAs($sinPermiso)->getJson('/api/v1/panel/catalogos/dependencias')->assertForbidden();
        $this->actingAs($sinPermiso)->getJson('/api/v1/panel/catalogos/contactos')->assertForbidden();
        $this->actingAs($sinPermiso)->getJson('/api/v1/panel/catalogos/sedes')->assertForbidden();
    }

    public function test_dependencias_se_listan_crean_y_actualizan(): void
    {
        $gestor = $this->gestor('dependencias');

        $listado = $this->actingAs($gestor)->getJson('/api/v1/panel/catalogos/dependencias');
        $listado->assertOk()->assertJsonPath('success', true)->assertJsonPath('meta.total', 13);

        $alta = $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/dependencias', [
            'nombre' => 'Dirección de Pruebas',
            'entidad_id' => $this->entidadId(),
            'nivel_jerarquia' => 2,
            'orden' => 300,
            'correo' => 'pruebas@santamarta.gov.co',
        ]);
        $alta->assertCreated()->assertJsonPath('data.nombre', 'Dirección de Pruebas');

        $id = (int) $alta->json('data.id');
        $this->actingAs($gestor)->patchJson("/api/v1/panel/catalogos/dependencias/{$id}", [
            'nombre' => 'Dirección de Pruebas (editada)',
            'entidad_id' => $this->entidadId(),
            'nivel_jerarquia' => 2,
            'orden' => 301,
        ])->assertOk()->assertJsonPath('data.nombre', 'Dirección de Pruebas (editada)');
    }

    public function test_el_panel_guarda_y_devuelve_la_ficha_completa_de_la_dependencia(): void
    {
        $gestor = $this->gestor('dependencias');

        $alta = $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/dependencias', [
            'nombre' => 'Secretaría de Pruebas', 'entidad_id' => $this->entidadId(), 'nivel_jerarquia' => 1, 'orden' => 400,
            'tipo' => 'secretaria', 'mision' => 'Misión de prueba.', 'fuente_url' => 'https://www.santamarta.gov.co/prueba',
            'secciones' => [['titulo' => 'Marco normativo', 'parrafos' => ['Decreto 1.']]],
            'responsable_perfil' => ['formacion' => ['Abogada.']],
        ]);

        $alta->assertCreated()
            ->assertJsonPath('data.tipo', 'secretaria')
            ->assertJsonPath('data.mision', 'Misión de prueba.')
            ->assertJsonPath('data.secciones.0.titulo', 'Marco normativo')
            ->assertJsonPath('data.responsable_perfil.formacion.0', 'Abogada.');
    }

    public function test_el_panel_guarda_y_valida_la_descripcion_del_organigrama(): void
    {
        $gestor = $this->gestor('dependencias');
        $base = ['nombre' => 'Secretaría Descrita', 'entidad_id' => $this->entidadId(), 'nivel_jerarquia' => 1, 'orden' => 410];

        $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/dependencias', $base + [
            'organigrama_descripcion' => 'La Secretaría agrupa tres procesos bajo el despacho.',
        ])->assertCreated()
            ->assertJsonPath('data.organigrama_descripcion', 'La Secretaría agrupa tres procesos bajo el despacho.');

        $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/dependencias', ['nombre' => 'Otra'] + $base + [
            'organigrama_descripcion' => str_repeat('a', 5001),
        ])->assertUnprocessable()->assertJsonValidationErrors(['organigrama_descripcion']);
    }

    public function test_el_panel_rechaza_un_tipo_fuera_del_vocabulario(): void
    {
        $this->actingAs($this->gestor('dependencias'))->postJson('/api/v1/panel/catalogos/dependencias', [
            'nombre' => 'X', 'entidad_id' => $this->entidadId(), 'nivel_jerarquia' => 1, 'orden' => 1, 'tipo' => 'inventado',
        ])->assertUnprocessable()->assertJsonValidationErrors(['tipo']);
    }

    public function test_el_nombre_repetido_bajo_el_mismo_padre_es_422_y_no_500(): void
    {
        // La base ya lo impide con su índice único; sin regla de validación la respuesta sería un 500.
        $gestor = $this->gestor('dependencias');
        $datos = ['nombre' => 'Oficina de Apoyo a la Gestión', 'entidad_id' => $this->entidadId(), 'nivel_jerarquia' => 1, 'orden' => 1];
        $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/dependencias', $datos)->assertCreated();

        $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/dependencias', $datos)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre']);
    }

    public function test_editar_una_dependencia_sin_cambiar_su_nombre_no_choca_consigo_misma(): void
    {
        $gestor = $this->gestor('dependencias');
        $datos = ['nombre' => 'Dirección de Pruebas', 'entidad_id' => $this->entidadId(), 'nivel_jerarquia' => 1, 'orden' => 1];
        $id = (int) $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/dependencias', $datos)->json('data.id');

        $this->actingAs($gestor)->patchJson("/api/v1/panel/catalogos/dependencias/{$id}", [...$datos, 'orden' => 2])
            ->assertOk()
            ->assertJsonPath('data.orden', 2);
    }

    public function test_el_perfil_del_responsable_rechaza_claves_fuera_de_su_forma(): void
    {
        // Una clave libre se guardaría y se publicaría: por ejemplo, un número de documento.
        $this->actingAs($this->gestor('dependencias'))->postJson('/api/v1/panel/catalogos/dependencias', [
            'nombre' => 'Secretaría de Pruebas', 'entidad_id' => $this->entidadId(), 'nivel_jerarquia' => 1, 'orden' => 1,
            'responsable_perfil' => ['formacion' => ['Abogada.'], 'documento' => ['1082000000']],
        ])->assertUnprocessable()->assertJsonValidationErrors(['responsable_perfil']);
    }

    public function test_el_nivel_se_calcula_del_padre_y_arrastra_a_las_que_cuelgan(): void
    {
        $gestor = $this->gestor('dependencias');
        $crear = fn (string $nombre, ?int $padre): int => (int) $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/dependencias', [
            'nombre' => $nombre, 'entidad_id' => $this->entidadId(), 'orden' => 1, 'dependencia_padre_id' => $padre,
            'nivel_jerarquia' => 5,
        ])->assertCreated()->json('data.id');

        $a = $crear('Nivel A', null);
        $b = $crear('Nivel B', null);
        $hija = $crear('Nivel Hija', $b);
        $this->assertSame(1, Dependencia::query()->findOrFail($b)->nivel_jerarquia, 'Lo que escriba el cliente no cuenta.');
        $this->assertSame(2, Dependencia::query()->findOrFail($hija)->nivel_jerarquia);

        // Mover B bajo A baja un nivel a B y también a la que cuelga de B.
        $this->actingAs($gestor)->patchJson("/api/v1/panel/catalogos/dependencias/{$b}", [
            'nombre' => 'Nivel B', 'entidad_id' => $this->entidadId(), 'orden' => 1, 'dependencia_padre_id' => $a,
        ])->assertOk()->assertJsonPath('data.nivel_jerarquia', 2);
        $this->assertSame(3, Dependencia::query()->findOrFail($hija)->nivel_jerarquia);

        // Un ciclo es un error de validación, no un 500 del disparador.
        $this->actingAs($gestor)->patchJson("/api/v1/panel/catalogos/dependencias/{$a}", [
            'nombre' => 'Nivel A', 'entidad_id' => $this->entidadId(), 'orden' => 1, 'dependencia_padre_id' => $hija,
        ])->assertUnprocessable()->assertJsonValidationErrors(['dependencia_padre_id']);
    }

    public function test_las_referencias_entregan_los_tipos_de_dependencia(): void
    {
        $this->actingAs($this->gestor('dependencias'))->getJson('/api/v1/panel/catalogos/referencias')
            ->assertOk()
            ->assertJsonPath('data.tipos_dependencia.0.codigo', 'despacho')
            ->assertJsonPath('data.tipos_dependencia.0.nombre', 'Despacho');
    }

    public function test_el_panel_abre_una_dependencia_con_lo_guardado_sin_filtrar(): void
    {
        // El filtrado de apartados vacíos es del sitio: si el panel lo recibiera, al guardar perdería datos.
        $secciones = [['titulo' => 'Marco normativo', 'parrafos' => []]];
        $dependencia = Dependencia::create([
            'nombre' => 'Dependencia con apartado vacío', 'entidad_id' => $this->entidadId(), 'orden' => 900,
            'secciones' => $secciones, 'responsable_perfil' => ['formacion' => ['Abogada.']],
        ]);

        $this->actingAs($this->gestor('dependencias'))->getJson("/api/v1/panel/catalogos/dependencias/{$dependencia->id}")
            ->assertOk()
            ->assertJsonPath('data.secciones', $secciones)
            ->assertJsonPath('data.responsable_perfil', ['formacion' => ['Abogada.']]);
    }

    public function test_no_se_puede_publicar_un_movil_ni_un_valor_que_no_corresponde_al_tipo(): void
    {
        $gestor = $this->gestor('contactos');
        $tipo = fn (string $codigo): int => (int) TipoContacto::query()->where('codigo', $codigo)->value('id');
        $crear = fn (string $codigo, string $valor) => $this->actingAs($gestor)
            ->postJson('/api/v1/panel/catalogos/contactos', ['tipo_contacto_id' => $tipo($codigo), 'valor' => $valor]);

        $crear('telefono', '3007659666')->assertUnprocessable()->assertJsonValidationErrors(['valor']);
        $crear('celular', '605 420 9600')->assertUnprocessable()->assertJsonValidationErrors(['tipo_contacto_id']);
        $crear('correo', 'sin-arroba')->assertUnprocessable()->assertJsonValidationErrors(['valor']);
        $crear('telefono', '605 420 9600')->assertCreated();
    }

    public function test_guarda_una_seccion_que_aun_no_tiene_parrafos(): void
    {
        // El panel permite dejar el título y completar el texto después; el sitio no la muestra vacía.
        $this->actingAs($this->gestor('dependencias'))->postJson('/api/v1/panel/catalogos/dependencias', [
            'nombre' => 'Con sección vacía', 'entidad_id' => $this->entidadId(), 'orden' => 1,
            'secciones' => [['titulo' => 'Deberes', 'parrafos' => []]],
        ])->assertCreated()->assertJsonPath('data.secciones.0.titulo', 'Deberes');
    }

    public function test_contactos_se_listan_y_crean(): void
    {
        $gestor = $this->gestor('contactos');

        $this->actingAs($gestor)->getJson('/api/v1/panel/catalogos/contactos')
            ->assertOk()->assertJsonPath('success', true);

        $tipo = TipoContacto::query()->where('codigo', 'correo')->value('id');

        $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/contactos', [
            'tipo_contacto_id' => $tipo,
            'valor' => 'nuevo@santamarta.gov.co',
            'canal' => 'atencion',
        ])->assertCreated()->assertJsonPath('data.valor', 'nuevo@santamarta.gov.co');
    }

    public function test_sedes_se_listan_y_actualizan(): void
    {
        $gestor = $this->gestor('sedes');

        $listado = $this->actingAs($gestor)->getJson('/api/v1/panel/catalogos/sedes');
        $listado->assertOk()->assertJsonPath('success', true);

        $sede = Sede::query()->firstOrFail();

        $this->actingAs($gestor)->patchJson("/api/v1/panel/catalogos/sedes/{$sede->id}", [
            'entidad_id' => $this->entidadId(),
            'direccion' => 'Calle 15 No. 3-50',
            'telefono' => '(+57) 605 000 0000',
        ])->assertOk()->assertJsonPath('data.direccion', 'Calle 15 No. 3-50');
    }

    public function test_retiro_logico_de_un_catalogo(): void
    {
        $gestor = $this->gestor('dependencias');

        $dependencia = Dependencia::query()->firstOrFail();

        $this->actingAs($gestor)
            ->deleteJson("/api/v1/panel/catalogos/dependencias/{$dependencia->id}", ['motivo_retiro' => 'Duplicada'])
            ->assertOk()
            ->assertJsonPath('data.nombre', $dependencia->nombre);

        $retirada = $dependencia->fresh();
        $this->assertNotNull($retirada);
        $this->assertNotNull($retirada->retirado_en);
        $this->assertSame('Duplicada', $retirada->motivo_retiro);

        $listado = $this->actingAs($gestor)->getJson('/api/v1/panel/catalogos/dependencias');
        $listado->assertOk()->assertJsonPath('meta.total', 12);
    }

    public function test_el_retiro_exige_permiso_de_eliminar(): void
    {
        $soloVer = User::factory()->create();
        $soloVer->givePermissionTo('dependencias.ver');

        $dependencia = Dependencia::query()->firstOrFail();

        $this->actingAs($soloVer)
            ->deleteJson("/api/v1/panel/catalogos/dependencias/{$dependencia->id}")
            ->assertForbidden();
    }

    public function test_la_entidad_puede_retirarse_sin_borrarse(): void
    {
        $gestor = $this->gestor('entidad');

        $this->actingAs($gestor)
            ->deleteJson('/api/v1/panel/entidad', ['motivo_retiro' => 'Fusión de entidades'])
            ->assertOk();

        $entidad = Entidad::query()->firstOrFail();
        $this->assertNotNull($entidad->retirado_en);
        $this->assertSame('Fusión de entidades', $entidad->motivo_retiro);
    }

    public function test_las_escrituras_de_catalogos_quedan_auditadas(): void
    {
        $gestor = $this->gestor('dependencias');

        $alta = $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/dependencias', [
            'nombre' => 'Dependencia auditada',
            'entidad_id' => $this->entidadId(),
            'nivel_jerarquia' => 1,
            'orden' => 400,
        ])->assertCreated();

        $this->assertDatabaseHas('audit_log', [
            'accion' => 'creado',
            'recurso' => 'dependencias',
            'recurso_id' => (int) $alta->json('data.id'),
            'causer_id' => $gestor->id,
        ]);

        $id = (int) $alta->json('data.id');
        $this->actingAs($gestor)->patchJson("/api/v1/panel/catalogos/dependencias/{$id}", [
            'nombre' => 'Dependencia auditada (editada)',
            'entidad_id' => $this->entidadId(),
            'nivel_jerarquia' => 1,
            'orden' => 401,
        ])->assertOk();

        $this->assertSame(2, AuditLog::query()->where('recurso', 'dependencias')->count());
    }

    public function test_la_dependencia_exige_entidad(): void
    {
        $gestor = $this->gestor('dependencias');

        $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/dependencias', [
            'nombre' => 'Sin entidad',
            'nivel_jerarquia' => 1,
            'orden' => 1,
        ])->assertStatus(422);

        // El NOT NULL de la base queda diferido a la migración de datos de staging (T12);
        // la API ya rechaza la creación sin entidad.
    }

    public function test_validacion_422(): void
    {
        $gestor = $this->gestor('dependencias');

        $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/dependencias', [
            'nombre' => '',
            'nivel_jerarquia' => 9,
        ])->assertStatus(422)->assertJsonPath('success', false);
    }

    public function test_sede_con_horarios_se_crea_y_actualiza(): void
    {
        $gestor = $this->gestor('sedes');

        $alta = $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/sedes', [
            'entidad_id' => $this->entidadId(),
            'nombre' => 'Sede de prueba',
            'direccion' => 'Calle de prueba 1',
            'horarios' => [
                ['dia_semana' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '12:00'],
                ['dia_semana' => 3, 'hora_inicio' => '14:00', 'hora_fin' => '18:00'],
            ],
        ]);

        $alta->assertCreated()
            ->assertJsonPath('data.nombre', 'Sede de prueba')
            ->assertJsonCount(2, 'data.horarios');

        $id = (int) $alta->json('data.id');

        $this->actingAs($gestor)->patchJson("/api/v1/panel/catalogos/sedes/{$id}", [
            'entidad_id' => $this->entidadId(),
            'direccion' => 'Calle de prueba 2',
            'horarios' => [['dia_semana' => 5, 'hora_inicio' => '09:00', 'hora_fin' => '11:00']],
        ])->assertOk()->assertJsonCount(1, 'data.horarios');
    }
}
