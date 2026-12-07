<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Contracts\Repositories\Cms\PermisoSeccionRepositoryInterface;
use App\Contracts\Services\Cms\SeccionEditorialServiceInterface;
use App\Models\Cms\PermisoSeccion;
use App\Models\User;
use App\Support\Cms\AutorizadorEditorial;
use App\Support\Cms\TraductorDeErroresDeBase;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Otorga y revoca roles editoriales por sección.
 *
 * Solo quien administra el contenido de una sección puede dar o quitar roles en ella; así nadie se otorga a sí mismo, ni
 * a otro, más poder del que tiene sobre esa parte del sitio.
 */
final class SeccionEditorialService implements SeccionEditorialServiceInterface
{
    private const ROL_QUE_OTORGA = 'administrador_contenido';

    /** @var array<string, array{campo: string, mensaje: string}> Texto del error de la base → campo y mensaje para quien edita. */
    private const REGLAS = [
        'permiso_seccion_usuario_id_pagina_raiz_id_rol_editorial_id_key' => ['campo' => 'rol', 'mensaje' => 'El usuario ya tiene ese rol en esa sección.'],
    ];

    public function __construct(
        private readonly PermisoSeccionRepositoryInterface $repositorio,
        private readonly AutorizadorEditorial $autorizador,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function listar(User $usuario): Collection
    {
        return $this->repositorio->deUsuario($usuario->id);
    }

    /**
     * {@inheritDoc}
     */
    public function roles(): Collection
    {
        return $this->repositorio->rolesActivos();
    }

    /**
     * {@inheritDoc}
     */
    public function otorgar(User $actor, User $usuario, string $paginaUuid, string $rolCodigo): PermisoSeccion
    {
        $pagina = $this->repositorio->paginaPorUuid($paginaUuid);
        if ($pagina === null) {
            throw ValidationException::withMessages(['pagina_uuid' => ['La página no existe.']]);
        }
        $rol = $this->repositorio->rolActivoPorCodigo($rolCodigo);
        if ($rol === null) {
            throw ValidationException::withMessages(['rol' => ['El rol editorial no existe o no está activo.']]);
        }

        $this->autorizador->exigir($actor, $pagina, [self::ROL_QUE_OTORGA]);

        try {
            return DB::transaction(fn (): PermisoSeccion => $this->repositorio->crear([
                'usuario_id' => $usuario->id,
                'pagina_raiz_id' => $pagina->id,
                'rol_editorial_id' => $rol->id,
                'otorgado_por' => $actor->id,
            ]));
        } catch (QueryException $error) {
            TraductorDeErroresDeBase::aValidacion($error, self::REGLAS);
        }
    }

    /**
     * {@inheritDoc}
     */
    public function revocar(User $actor, User $usuario, int $permisoId): PermisoSeccion
    {
        $permiso = $this->repositorio->deUsuarioPorId($usuario->id, $permisoId);
        if ($permiso === null) {
            throw ValidationException::withMessages(['permiso' => ['Ese permiso no es de este usuario.']]);
        }

        $this->autorizador->exigir($actor, $permiso->pagina, [self::ROL_QUE_OTORGA]);
        $this->repositorio->eliminar($permiso);

        return $permiso;
    }
}
