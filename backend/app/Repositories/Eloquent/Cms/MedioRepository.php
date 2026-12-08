<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\Cms;

use App\Contracts\Repositories\Cms\MedioRepositoryInterface;
use App\Enums\OrdenDeMedios;
use App\Models\Cms\Idioma;
use App\Models\Cms\Medio;
use App\Models\Cms\Sitio;
use App\Models\Cms\TipoMedio;
use App\Support\Cms\FiltrosDeMedios;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/** Implementación Eloquent de la mediateca del CMS. */
final class MedioRepository implements MedioRepositoryInterface
{
    private const RELACIONES = ['tipo', 'idioma', 'archivo', 'variantes'];

    /** Claves foráneas que apuntan a `cms.medio` y no cuentan como uso: la tabla de variantes es parte del medio mismo. */
    private const TABLAS_PROPIAS = ['medio_variante'];

    /**
     * {@inheritDoc}
     */
    public function deSitio(Sitio $sitio, FiltrosDeMedios $filtros, int $porPagina): LengthAwarePaginator
    {
        $consulta = Medio::query()->with(self::RELACIONES)->where('sitio_id', $sitio->id);

        if ($filtros->texto !== null && $filtros->texto !== '') {
            $patron = '%'.addcslashes($filtros->texto, '\\%_').'%';
            $consulta->where(fn ($q) => $q->where('nombre', 'ilike', $patron)->orWhere('alt_defecto', 'ilike', $patron));
        }
        if ($filtros->tipo !== null && $filtros->tipo !== '') {
            $consulta->whereHas('tipo', fn ($q) => $q->where('codigo', $filtros->tipo));
        }

        $filtros->retirados ? $consulta->whereNotNull('retirado_en') : $consulta->whereNull('retirado_en');

        return $this->ordenar($consulta, $filtros->orden)->paginate($porPagina);
    }

    /**
     * Aplica el orden elegido; todos desempatan por `id` para que la paginación sea estable.
     *
     * @param  Builder<Medio>  $consulta
     * @return Builder<Medio>
     */
    private function ordenar(Builder $consulta, OrdenDeMedios $orden): Builder
    {
        return match ($orden) {
            OrdenDeMedios::RECIENTES => $consulta->orderByDesc('created_at')->orderByDesc('id'),
            OrdenDeMedios::ANTIGUOS => $consulta->orderBy('created_at')->orderBy('id'),
            OrdenDeMedios::NOMBRE => $consulta->orderByRaw('lower(nombre) asc')->orderBy('id'),
            OrdenDeMedios::NOMBRE_DESCENDENTE => $consulta->orderByRaw('lower(nombre) desc')->orderByDesc('id'),
        };
    }

    public function conRelaciones(Medio $medio): Medio
    {
        return $medio->load(self::RELACIONES);
    }

    public function deSitioPorHash(Sitio $sitio, string $hash): ?Medio
    {
        return Medio::query()->where('sitio_id', $sitio->id)
            ->whereHas('archivo', fn ($q) => $q->where('hash_sha256', $hash))
            ->first();
    }

    /**
     * {@inheritDoc}
     */
    public function crear(array $campos): Medio
    {
        return $this->conRelaciones(Medio::create($campos)->refresh());
    }

    /**
     * {@inheritDoc}
     */
    public function agregarVariante(Medio $medio, array $campos): void
    {
        $medio->variantes()->updateOrCreate(['sufijo' => $campos['sufijo']], $campos);
    }

    /**
     * {@inheritDoc}
     */
    public function imagenesSinVariantes(int $limite): array
    {
        $medios = Medio::query()->with(self::RELACIONES)
            ->whereHas('tipo', fn ($q) => $q->where('codigo', 'imagen'))
            ->whereDoesntHave('variantes')
            ->whereNull('retirado_en')
            ->orderBy('id')->limit($limite)->get()->all();

        return array_values($medios);
    }

    /**
     * {@inheritDoc}
     */
    public function actualizar(Medio $medio, array $campos): Medio
    {
        $medio->update($campos);

        return $this->conRelaciones($medio->refresh());
    }

    /**
     * {@inheritDoc}
     */
    public function usosDe(Medio $medio): array
    {
        $referencias = DB::select(
            <<<'SQL'
            SELECT cl.relname AS tabla, a.attname AS columna
              FROM pg_constraint c
              JOIN pg_class cl ON cl.oid = c.conrelid
              JOIN pg_namespace n ON n.oid = cl.relnamespace
              JOIN pg_attribute a ON a.attrelid = c.conrelid AND a.attnum = c.conkey[1]
             WHERE c.contype = 'f' AND c.confrelid = 'cms.medio'::regclass AND n.nspname = 'cms'
             ORDER BY cl.relname, a.attname
            SQL,
        );

        $usos = [];
        foreach ($referencias as $referencia) {
            /** @var object{tabla: string, columna: string} $referencia */
            if (in_array($referencia->tabla, self::TABLAS_PROPIAS, true)) {
                continue;
            }
            $cantidad = DB::table("cms.{$referencia->tabla}")->where($referencia->columna, $medio->id)->count();
            if ($cantidad > 0) {
                $usos[] = ['tabla' => $referencia->tabla, 'columna' => $referencia->columna, 'cantidad' => $cantidad];
            }
        }

        return $usos;
    }

    public function tipoPorCodigo(string $codigo): ?TipoMedio
    {
        return TipoMedio::query()->where('codigo', $codigo)->where('esta_activo', true)->first();
    }

    public function idiomaActivoPorCodigo(string $codigo): ?Idioma
    {
        return Idioma::query()->where('codigo', $codigo)->where('esta_activo', true)->first();
    }
}
