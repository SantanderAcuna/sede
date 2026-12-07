<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * F7.2 · El super-admin actúa como administrador de contenido en todo el sitio.
 *
 * El super-admin no pasa por las comprobaciones de permisos (`Gate::before`), pero el rol editorial por sección es otra
 * comprobación: sin tratarlo como el rol `admin` (D-35), nadie podía arrancar el flujo editorial, porque otorgar un rol
 * editorial exige tener ya uno. Se vio en staging: crear una versión daba 403 a quien administra el sistema.
 */
final class SuperAdminEditorialTest extends TestCase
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

    private function superAdmin(): User
    {
        $usuario = User::factory()->create();
        $usuario->assignRole(Role::findOrCreate('super-admin', 'web'));

        return $usuario;
    }

    public function test_el_super_admin_recorre_el_flujo_editorial_sin_ningun_rol_otorgado(): void
    {
        $persona = $this->superAdmin();

        $version = (string) $this->actingAs($persona)
            ->postJson("/api/v1/panel/cms/paginas/{$this->pagina->uuid}/versiones", ['idioma' => 'es-CO', 'titulo' => 'Primera versión'])
            ->assertCreated()
            ->json('data.uuid');

        foreach (['en_revision', 'aprobado', 'publicado'] as $estado) {
            $this->actingAs($persona)
                ->postJson("/api/v1/panel/cms/versiones/{$version}/transiciones", ['estado' => $estado])
                ->assertOk()
                ->assertJsonPath('data.estado.codigo', $estado);
        }
    }

    public function test_el_super_admin_otorga_un_rol_editorial_a_otra_persona(): void
    {
        $objetivo = User::factory()->create();

        $this->actingAs($this->superAdmin())
            ->postJson("/api/v1/panel/usuarios/{$objetivo->uuid}/secciones-editoriales", ['pagina_uuid' => $this->pagina->uuid, 'rol' => 'editor'])
            ->assertCreated()
            ->assertJsonPath('data.rol.codigo', 'editor');
    }

    public function test_quien_solo_tiene_permisos_de_pantalla_sigue_sin_rol_editorial(): void
    {
        $this->actingAs($this->editorDePaginas())
            ->postJson("/api/v1/panel/cms/paginas/{$this->pagina->uuid}/versiones", ['idioma' => 'es-CO', 'titulo' => 'No debería'])
            ->assertForbidden();
    }
}
