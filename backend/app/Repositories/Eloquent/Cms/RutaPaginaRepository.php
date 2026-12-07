<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\Cms;

use App\Contracts\Repositories\Cms\RutaPaginaRepositoryInterface;
use App\Models\Cms\Idioma;
use App\Models\Cms\PaginaRuta;

/** Implementación Eloquent de las rutas de página. */
final class RutaPaginaRepository implements RutaPaginaRepositoryInterface
{
    public function idiomaActivoPorCodigo(string $codigo): ?Idioma
    {
        return Idioma::query()->where('codigo', $codigo)->where('esta_activo', true)->first();
    }

    public function contarDeLaPagina(int $paginaId, int $idiomaId): int
    {
        return PaginaRuta::query()->where('pagina_id', $paginaId)->where('idioma_id', $idiomaId)->count();
    }

    public function quitarCanonicas(int $paginaId, int $idiomaId, ?int $exceptoId = null): void
    {
        PaginaRuta::query()
            ->where('pagina_id', $paginaId)->where('idioma_id', $idiomaId)
            ->when($exceptoId !== null, fn ($q) => $q->where('id', '<>', $exceptoId))
            ->update(['es_canonica' => false]);
    }

    /**
     * {@inheritDoc}
     */
    public function crear(array $campos): PaginaRuta
    {
        return PaginaRuta::create($campos)->load('idioma');
    }

    /**
     * {@inheritDoc}
     */
    public function actualizar(PaginaRuta $ruta, array $campos): PaginaRuta
    {
        $ruta->update($campos);

        return $ruta->refresh()->load('idioma');
    }

    public function eliminar(PaginaRuta $ruta): void
    {
        $ruta->delete();
    }
}
