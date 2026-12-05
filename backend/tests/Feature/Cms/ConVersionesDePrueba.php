<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\Cms\Pagina;
use App\Models\Cms\PaginaVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Páginas, versiones y roles editoriales de prueba para los tests del flujo editorial y de los bloques.
 *
 * Se usa junto a {@see ConSitioDePrueba}; `prepararLaPagina()` crea la página «transparencia» del sitio de prueba.
 */
trait ConVersionesDePrueba
{
    private Pagina $pagina;

    protected function prepararLaPagina(): void
    {
        $this->pagina = $this->crearPagina('transparencia');
    }

    protected function crearPagina(string $clave, ?Pagina $padre = null): Pagina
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
    protected function personaCon(array $roles, ?Pagina $seccion = null): User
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

    protected function versionEn(string $estado, ?Pagina $pagina = null, string $titulo = 'Transparencia'): PaginaVersion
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

    protected function estadoDe(PaginaVersion $version): string
    {
        return (string) DB::table('cms.estado_contenido')->where('id', $version->refresh()->estado_id)->value('codigo');
    }
}
