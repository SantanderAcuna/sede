<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\Cms;

use App\Contracts\Repositories\Cms\RedireccionRepositoryInterface;
use App\Models\Cms\Redireccion;
use App\Models\Cms\Sitio;
use App\Models\Cms\TipoRedireccion;
use Illuminate\Pagination\LengthAwarePaginator;

/** Implementación Eloquent de las redirecciones del CMS. */
final class RedireccionRepository implements RedireccionRepositoryInterface
{
    /**
     * {@inheritDoc}
     */
    public function deSitio(Sitio $sitio, ?string $texto, ?string $tipo, ?bool $activa, int $porPagina): LengthAwarePaginator
    {
        $consulta = Redireccion::query()->with('tipo')->where('sitio_id', $sitio->id);

        if ($texto !== null && $texto !== '') {
            $patron = '%'.addcslashes($texto, '\\%_').'%';
            $consulta->where(fn ($q) => $q->where('origen', 'ilike', $patron)->orWhere('destino', 'ilike', $patron));
        }
        if ($tipo !== null && $tipo !== '') {
            $consulta->whereHas('tipo', fn ($q) => $q->where('codigo', $tipo));
        }
        if ($activa !== null) {
            $consulta->where('es_activa', $activa);
        }

        return $consulta->orderBy('origen')->orderBy('id')->paginate($porPagina);
    }

    public function conRelaciones(Redireccion $redireccion): Redireccion
    {
        return $redireccion->load('tipo');
    }

    public function tipoPorCodigo(string $codigo): ?TipoRedireccion
    {
        return TipoRedireccion::query()->where('codigo', $codigo)->where('esta_activo', true)->first();
    }

    public function deSitioPorOrigen(int $sitioId, string $origen): ?Redireccion
    {
        return Redireccion::query()->where('sitio_id', $sitioId)->where('origen', $origen)->first();
    }

    /**
     * {@inheritDoc}
     */
    public function crear(array $campos): Redireccion
    {
        return $this->conRelaciones(Redireccion::create($campos)->refresh());
    }

    /**
     * {@inheritDoc}
     */
    public function actualizar(Redireccion $redireccion, array $campos): Redireccion
    {
        $redireccion->update($campos);

        return $this->conRelaciones($redireccion->refresh());
    }

    public function eliminar(Redireccion $redireccion): void
    {
        $redireccion->delete();
    }
}
