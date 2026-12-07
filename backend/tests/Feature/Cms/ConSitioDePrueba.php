<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\Cms\Idioma;
use App\Models\Cms\Sitio;
use App\Models\Cms\TipoPagina;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\DB;

/**
 * Datos de contexto de las pruebas del CMS: un sitio principal con una entidad de prueba y usuarios con permisos.
 *
 * Los permisos del panel salen de `PermissionSeeder`; cada prueba pide el usuario con los que necesita.
 */
trait ConSitioDePrueba
{
    private Sitio $sitio;

    protected function prepararElCms(): void
    {
        $this->seed(PermissionSeeder::class);

        $entidad = (int) DB::selectOne(
            "INSERT INTO ent.entidad (uuid, nombre, mision, vision) VALUES (gen_random_uuid(), 'Entidad de prueba del CMS', 'Misión', 'Visión') RETURNING id",
        )->id;
        $this->sitio = Sitio::create([
            'entidad_id' => $entidad,
            'tipo_sitio_id' => (int) DB::table('cms.tipo_sitio')->where('codigo', 'principal')->value('id'),
            'nombre' => 'Sitio de prueba',
            'dominio_principal' => 'prueba.local',
            'idioma_principal_id' => $this->idiomaId('es-CO'),
            'url_base' => 'https://prueba.local',
        ]);
    }

    /**
     * @param  list<string>  $permisos  Permisos del panel que tendrá el usuario.
     */
    protected function usuarioCon(array $permisos): User
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo($permisos);

        return $usuario;
    }

    protected function editorDePaginas(): User
    {
        return $this->usuarioCon(['paginas.ver', 'paginas.crear', 'paginas.editar']);
    }

    protected function idiomaId(string $codigo): int
    {
        return (int) Idioma::query()->where('codigo', $codigo)->value('id');
    }

    protected function tipoId(string $codigo): int
    {
        return (int) TipoPagina::query()->where('codigo', $codigo)->value('id');
    }

    protected function rutaPaginas(): string
    {
        return "/api/v1/panel/cms/sitios/{$this->sitio->uuid}/paginas";
    }
}
