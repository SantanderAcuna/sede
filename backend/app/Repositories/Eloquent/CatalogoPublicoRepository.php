<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\CatalogoPublicoRepositoryInterface;
use App\Models\Contacto;
use App\Models\Dependencia;
use App\Models\Sede;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Implementación Eloquent de los catálogos públicos.
 */
final class CatalogoPublicoRepository implements CatalogoPublicoRepositoryInterface
{
    /** @return LengthAwarePaginator<int, Dependencia> */
    public function dependencias(int $porPagina): LengthAwarePaginator
    {
        return Dependencia::query()
            ->activas()
            ->with(['contactos' => fn ($consulta) => $consulta->with('tipo')->whereNull('retirado_en')->orderBy('id')])
            ->orderBy('orden')
            ->orderBy('nombre')
            ->paginate($porPagina);
    }

    public function buscarDependencia(string $uuid): ?Dependencia
    {
        return Dependencia::query()
            ->activas()
            ->with([
                'entidad',
                // La jerarquía admite cinco niveles: cuatro enlaces hacia arriba bastan para la ruta.
                'padre.padre.padre.padre',
                'hijas' => fn ($consulta) => $consulta->activas()->orderBy('orden')->orderBy('nombre'),
                'contactos' => fn ($consulta) => $consulta->with('tipo')->whereNull('retirado_en')->orderBy('id'),
            ])
            ->where('uuid', $uuid)
            ->first();
    }

    public function conmutadorDeLaEntidad(): string
    {
        return (string) Contacto::query()
            ->whereNull('dependencia_id')
            ->whereNull('retirado_en')
            ->where('canal', 'conmutador')
            ->value('valor');
    }

    /** @return LengthAwarePaginator<int, Sede> */
    public function sedes(int $porPagina): LengthAwarePaginator
    {
        return Sede::query()
            ->with(['horarios', 'departamento', 'municipio'])
            ->whereNull('retirado_en')
            ->orderByDesc('es_principal')
            ->orderBy('nombre')
            ->paginate($porPagina);
    }

    /** @return LengthAwarePaginator<int, Contacto> */
    public function contactos(int $porPagina): LengthAwarePaginator
    {
        return Contacto::query()
            ->with('tipo')
            ->whereNull('retirado_en')
            ->orderBy('id')
            ->paginate($porPagina);
    }
}
