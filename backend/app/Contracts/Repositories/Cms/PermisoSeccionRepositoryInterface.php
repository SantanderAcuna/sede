<?php

declare(strict_types=1);

namespace App\Contracts\Repositories\Cms;

use App\Models\Cms\Pagina;
use App\Models\Cms\PermisoSeccion;
use App\Models\Cms\RolEditorial;
use Illuminate\Database\Eloquent\Collection;

/** Acceso a los roles editoriales que cada usuario tiene sobre las secciones del sitio. */
interface PermisoSeccionRepositoryInterface
{
    /**
     * Los roles editoriales de un usuario, con su página, su rol y quien los otorgó.
     *
     * @return Collection<int, PermisoSeccion>
     */
    public function deUsuario(int $usuarioId): Collection;

    /** El permiso con ese id si es de ese usuario, o `null`. */
    public function deUsuarioPorId(int $usuarioId, int $permisoId): ?PermisoSeccion;

    /**
     * @param  array{usuario_id: int, pagina_raiz_id: int, rol_editorial_id: int, otorgado_por: int}  $campos
     */
    public function crear(array $campos): PermisoSeccion;

    public function eliminar(PermisoSeccion $permiso): void;

    /** La página con ese uuid, de cualquier sitio, o `null`. */
    public function paginaPorUuid(string $uuid): ?Pagina;

    /** El rol editorial activo con ese código, o `null`. */
    public function rolActivoPorCodigo(string $codigo): ?RolEditorial;

    /**
     * Los roles editoriales activos, para el formulario.
     *
     * @return Collection<int, RolEditorial>
     */
    public function rolesActivos(): Collection;
}
