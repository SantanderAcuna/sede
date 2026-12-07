<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\Cms;

use App\Contracts\Repositories\Cms\PaginaRepositoryInterface;
use App\Models\Cms\Idioma;
use App\Models\Cms\Pagina;
use App\Models\Cms\Sitio;
use App\Models\Cms\TipoPagina;
use Illuminate\Database\Eloquent\Collection;

/** Implementación Eloquent de las páginas del CMS y sus catálogos. */
final class PaginaRepository implements PaginaRepositoryInterface
{
    private const RELACIONES = ['tipo', 'padre:id,uuid', 'sitio:id,uuid', 'rutas.idioma'];

    /** Lo que además trae la lista: la versión más reciente con su estado, para ver el título y el estado sin abrir la página. */
    private const RELACIONES_DE_LISTA = [...self::RELACIONES, 'versionActual.estado'];

    /**
     * {@inheritDoc}
     */
    public function deSitio(Sitio $sitio): Collection
    {
        return Pagina::query()->with(self::RELACIONES_DE_LISTA)
            ->where('sitio_id', $sitio->id)
            ->orderBy('orden')->orderBy('id')
            ->get();
    }

    public function delSitioPorUuid(Sitio $sitio, string $uuid): ?Pagina
    {
        return Pagina::query()->where('sitio_id', $sitio->id)->where('uuid', $uuid)->first();
    }

    public function conRelaciones(Pagina $pagina): Pagina
    {
        return $pagina->load(self::RELACIONES);
    }

    /**
     * {@inheritDoc}
     */
    public function crear(array $campos): Pagina
    {
        return $this->conRelaciones(Pagina::create($campos));
    }

    /**
     * {@inheritDoc}
     */
    public function actualizar(Pagina $pagina, array $campos): Pagina
    {
        $pagina->update($campos);

        return $this->conRelaciones($pagina->refresh());
    }

    public function tipoActivoPorCodigo(string $codigo): ?TipoPagina
    {
        return TipoPagina::query()->where('codigo', $codigo)->where('esta_activo', true)->first();
    }

    /**
     * {@inheritDoc}
     */
    public function tiposActivos(): Collection
    {
        return TipoPagina::query()->where('esta_activo', true)->orderBy('orden')->orderBy('id')->get();
    }

    /**
     * {@inheritDoc}
     */
    public function idiomasActivos(): Collection
    {
        return Idioma::query()->where('esta_activo', true)->orderBy('orden')->orderBy('id')->get();
    }
}
