<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\Cms;

use App\Contracts\Repositories\Cms\BloqueRepositoryInterface;
use App\Models\Cms\Bloque;
use App\Models\Cms\PaginaVersion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Implementación Eloquent de los bloques; las tablas de los subtipos se tocan con el constructor de consultas. */
final class BloqueRepository implements BloqueRepositoryInterface
{
    private const RELACIONES = ['tipo', 'region', 'version.pagina'];

    /** Desplazamiento temporal al reordenar: libera las posiciones sin chocar con la clave única. */
    private const DESPLAZAMIENTO = 10000;

    /**
     * {@inheritDoc}
     */
    public function deLaVersion(PaginaVersion $version): Collection
    {
        return Bloque::query()->with(self::RELACIONES)
            ->where('pagina_version_id', $version->id)
            ->orderBy('region_id')->orderBy('orden')->orderBy('id')
            ->get();
    }

    public function conRelaciones(Bloque $bloque): Bloque
    {
        return $bloque->load(self::RELACIONES);
    }

    /**
     * {@inheritDoc}
     */
    public function crear(array $campos): Bloque
    {
        return $this->conRelaciones(Bloque::create($campos)->refresh());
    }

    /**
     * {@inheritDoc}
     */
    public function actualizar(Bloque $bloque, array $campos): Bloque
    {
        $bloque->update($campos);

        return $this->conRelaciones($bloque->refresh());
    }

    public function eliminar(Bloque $bloque): void
    {
        $bloque->delete();
    }

    public function siguienteOrden(int $versionId, int $regionId): int
    {
        $maximo = Bloque::query()->where('pagina_version_id', $versionId)->where('region_id', $regionId)->max('orden');

        return $maximo === null ? 0 : ((int) $maximo) + 1;
    }

    /**
     * {@inheritDoc}
     */
    public function reordenar(int $versionId, int $regionId, array $idsEnOrden): void
    {
        $region = Bloque::query()->where('pagina_version_id', $versionId)->where('region_id', $regionId);
        (clone $region)->update(['orden' => DB::raw('orden + '.self::DESPLAZAMIENTO)]);

        foreach ($idsEnOrden as $posicion => $id) {
            Bloque::query()->whereKey($id)->update(['orden' => $posicion]);
        }
    }

    /**
     * {@inheritDoc}
     */
    public function guardarSubtipo(string $tabla, int $bloqueId, array $fila): int
    {
        DB::table($tabla)->where('bloque_id', $bloqueId)->delete();

        return (int) DB::table($tabla)->insertGetId($fila + ['bloque_id' => $bloqueId]);
    }

    public function subtipoDe(string $tabla, int $bloqueId): ?stdClass
    {
        return DB::table($tabla)->where('bloque_id', $bloqueId)->first();
    }

    /**
     * {@inheritDoc}
     */
    public function guardarHijos(string $tabla, string $columna, int $padreId, array $filas): void
    {
        DB::table($tabla)->where($columna, $padreId)->delete();
        foreach ($filas as $fila) {
            DB::table($tabla)->insert($fila + [$columna => $padreId]);
        }
    }

    /**
     * {@inheritDoc}
     */
    public function hijosDe(string $tabla, string $columna, int $padreId): array
    {
        $hijos = [];
        foreach (DB::table($tabla)->where($columna, $padreId)->orderBy('orden')->orderBy('id')->get() as $hijo) {
            $hijos[] = $hijo;
        }

        return $hijos;
    }
}
