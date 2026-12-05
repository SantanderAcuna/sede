<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\Cms;

use App\Contracts\Repositories\Cms\PermisoSeccionRepositoryInterface;
use App\Models\Cms\Pagina;
use App\Models\Cms\PermisoSeccion;
use App\Models\Cms\RolEditorial;
use Illuminate\Database\Eloquent\Collection;

/** Implementación Eloquent de los permisos por sección. */
final class PermisoSeccionRepository implements PermisoSeccionRepositoryInterface
{
    private const RELACIONES = ['pagina:id,uuid,clave', 'rol', 'otorgante:id,name'];

    /**
     * {@inheritDoc}
     */
    public function deUsuario(int $usuarioId): Collection
    {
        return PermisoSeccion::query()->with(self::RELACIONES)
            ->where('usuario_id', $usuarioId)
            ->orderBy('pagina_raiz_id')->orderBy('rol_editorial_id')
            ->get();
    }

    public function deUsuarioPorId(int $usuarioId, int $permisoId): ?PermisoSeccion
    {
        return PermisoSeccion::query()->with(self::RELACIONES)->where('usuario_id', $usuarioId)->whereKey($permisoId)->first();
    }

    /**
     * {@inheritDoc}
     */
    public function crear(array $campos): PermisoSeccion
    {
        return PermisoSeccion::create($campos)->refresh()->load(self::RELACIONES);
    }

    public function eliminar(PermisoSeccion $permiso): void
    {
        $permiso->delete();
    }

    public function paginaPorUuid(string $uuid): ?Pagina
    {
        return Pagina::query()->where('uuid', $uuid)->first();
    }

    public function rolActivoPorCodigo(string $codigo): ?RolEditorial
    {
        return RolEditorial::query()->where('codigo', $codigo)->where('esta_activo', true)->first();
    }

    /**
     * {@inheritDoc}
     */
    public function rolesActivos(): Collection
    {
        return RolEditorial::query()->where('esta_activo', true)->orderBy('orden')->orderBy('id')->get();
    }
}
