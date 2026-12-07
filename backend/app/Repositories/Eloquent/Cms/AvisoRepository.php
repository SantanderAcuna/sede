<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\Cms;

use App\Contracts\Repositories\Cms\AvisoRepositoryInterface;
use App\Models\Cms\Aviso;
use App\Models\Cms\Sitio;
use App\Models\Cms\TipoAviso;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/** Implementación Eloquent de los avisos del CMS. */
final class AvisoRepository implements AvisoRepositoryInterface
{
    /**
     * {@inheritDoc}
     */
    public function deSitio(Sitio $sitio, ?string $estado, int $porPagina): LengthAwarePaginator
    {
        $consulta = Aviso::query()->with('tipo')->where('sitio_id', $sitio->id);
        $this->filtrarPorEstado($consulta, $estado);

        return $consulta->orderByDesc('created_at')->orderByDesc('id')->paginate($porPagina);
    }

    public function conRelaciones(Aviso $aviso): Aviso
    {
        return $aviso->load('tipo');
    }

    public function tipoPorCodigo(string $codigo): ?TipoAviso
    {
        return TipoAviso::query()->where('codigo', $codigo)->where('esta_activo', true)->first();
    }

    /**
     * {@inheritDoc}
     */
    public function crear(array $campos): Aviso
    {
        return $this->conRelaciones(Aviso::create($campos)->refresh());
    }

    /**
     * {@inheritDoc}
     */
    public function actualizar(Aviso $aviso, array $campos): Aviso
    {
        $aviso->update($campos);

        return $this->conRelaciones($aviso->refresh());
    }

    /**
     * Un aviso retirado nunca cuenta como vigente, programado, vencido ni oculto: el retiro manda sobre lo demás.
     *
     * @param  Builder<Aviso>  $consulta
     */
    private function filtrarPorEstado(Builder $consulta, ?string $estado): void
    {
        $ahora = now();
        match ($estado) {
            'retirado' => $consulta->whereNotNull('retirado_en'),
            'oculto' => $consulta->whereNull('retirado_en')->where('es_visible', false),
            'programado' => $this->activos($consulta)->where('vigente_desde', '>', $ahora),
            'vencido' => $this->activos($consulta)->where('vigente_hasta', '<', $ahora),
            'vigente' => $this->activos($consulta)
                ->where(fn (Builder $q) => $q->whereNull('vigente_desde')->orWhere('vigente_desde', '<=', $ahora))
                ->where(fn (Builder $q) => $q->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>=', $ahora)),
            default => null,
        };
    }

    /**
     * @param  Builder<Aviso>  $consulta
     * @return Builder<Aviso>
     */
    private function activos(Builder $consulta): Builder
    {
        return $consulta->whereNull('retirado_en')->where('es_visible', true);
    }
}
