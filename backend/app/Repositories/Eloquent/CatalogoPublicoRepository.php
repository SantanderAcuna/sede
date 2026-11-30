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
            ->whereNull('retirado_en')
            ->orderBy('orden')
            ->orderBy('nombre')
            ->paginate($porPagina);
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
