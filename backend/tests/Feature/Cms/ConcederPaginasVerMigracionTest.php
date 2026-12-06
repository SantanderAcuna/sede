<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * F7.5b · Quien podía abrir `/cms` (permiso `cms.ver`) conserva el acceso a las páginas (`paginas.ver`).
 *
 * `/cms` pasó a `/contenido/paginas`, que exige `paginas.ver`. Sin esta concesión, un rol que tenía `cms.ver` y no
 * `paginas.ver` perdería la pantalla al desplegar. La migración solo suma permisos: no quita ninguno ni toca a quien no
 * tenía `cms.ver`, y puede repetirse sin duplicar filas.
 */
final class ConcederPaginasVerMigracionTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRACION = 'database/migrations/2026_12_12_000001_cms_conceder_paginas_ver_a_quien_tenia_cms_ver.php';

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

    public function test_el_rol_con_cms_ver_recibe_paginas_ver_y_el_que_no_lo_tenia_sigue_igual(): void
    {
        $conCms = Role::findOrCreate('redactor', 'web');
        $conCms->givePermissionTo('cms.ver');
        $sinCms = Role::findOrCreate('lector', 'web');
        $sinCms->givePermissionTo('noticias.ver');

        $this->correrLaMigracion();

        $this->assertTrue(Role::findByName('redactor', 'web')->hasPermissionTo('paginas.ver'));
        $this->assertTrue(Role::findByName('redactor', 'web')->hasPermissionTo('cms.ver'), 'No se quita lo que ya tenía.');
        $this->assertFalse(Role::findByName('lector', 'web')->hasPermissionTo('paginas.ver'));
    }

    public function test_la_persona_con_cms_ver_directo_recibe_paginas_ver(): void
    {
        $persona = User::factory()->create();
        $persona->givePermissionTo('cms.ver');
        $otra = User::factory()->create();

        $this->correrLaMigracion();

        $this->assertTrue(User::query()->findOrFail($persona->id)->hasPermissionTo('paginas.ver'));
        $this->assertFalse(User::query()->findOrFail($otra->id)->hasPermissionTo('paginas.ver'));
    }

    public function test_repetirla_no_duplica_filas_ni_falla(): void
    {
        $rol = Role::findOrCreate('redactor', 'web');
        $rol->givePermissionTo(['cms.ver', 'paginas.ver']);

        $this->correrLaMigracion();
        $this->correrLaMigracion();

        $permiso = (int) DB::table('permissions')->where('name', 'paginas.ver')->value('id');
        $this->assertSame(1, DB::table('role_has_permissions')->where('role_id', $rol->id)->where('permission_id', $permiso)->count());
    }

    public function test_sin_el_permiso_cms_ver_en_el_catalogo_no_hace_nada(): void
    {
        DB::table('permissions')->where('name', 'cms.ver')->delete();
        $antes = DB::table('role_has_permissions')->count();

        $this->correrLaMigracion();

        $this->assertSame($antes, DB::table('role_has_permissions')->count());
    }
}
