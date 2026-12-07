<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\User;
use App\Support\Acceso\CatalogoPermisos;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Editar la ficha de un medio tiene su propio permiso (`archivos.editar`); quien podía subir archivos
 * (`archivos.crear`) y editaba fichas conserva esa acción. La migración solo suma permisos y puede repetirse.
 */
final class ConcederArchivosEditarMigracionTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRACION = 'database/migrations/2026_12_12_000002_cms_conceder_archivos_editar_a_quien_tenia_archivos_crear.php';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    private function correrLaMigracion(): void
    {
        Artisan::call('migrate:rollback', ['--path' => self::MIGRACION, '--force' => true]);
        Artisan::call('migrate', ['--path' => self::MIGRACION, '--force' => true]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_el_permiso_esta_en_el_catalogo_que_siembra_el_seeder(): void
    {
        $this->assertContains('archivos.editar', CatalogoPermisos::nombres());
        $this->assertTrue(Role::findByName('admin', 'web')->hasPermissionTo('archivos.editar'));
    }

    public function test_el_rol_con_archivos_crear_recibe_archivos_editar_y_el_que_no_lo_tenia_sigue_igual(): void
    {
        Role::findOrCreate('redactor', 'web')->givePermissionTo('archivos.crear');
        Role::findOrCreate('lector', 'web')->givePermissionTo('archivos.ver');

        $this->correrLaMigracion();

        $this->assertTrue(Role::findByName('redactor', 'web')->hasPermissionTo('archivos.editar'));
        $this->assertTrue(Role::findByName('redactor', 'web')->hasPermissionTo('archivos.crear'), 'No se quita lo que ya tenía.');
        $this->assertFalse(Role::findByName('lector', 'web')->hasPermissionTo('archivos.editar'));
    }

    public function test_la_persona_con_archivos_crear_directo_lo_recibe_y_repetirla_no_falla(): void
    {
        $persona = User::factory()->create();
        $persona->givePermissionTo('archivos.crear');
        $otra = User::factory()->create();

        $this->correrLaMigracion();
        $this->correrLaMigracion();

        $this->assertTrue(User::query()->findOrFail($persona->id)->hasPermissionTo('archivos.editar'));
        $this->assertFalse(User::query()->findOrFail($otra->id)->hasPermissionTo('archivos.editar'));
    }
}
