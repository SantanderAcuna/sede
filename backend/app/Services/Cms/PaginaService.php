<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Contracts\Repositories\Cms\PaginaRepositoryInterface;
use App\Contracts\Services\Cms\PaginaServiceInterface;
use App\Models\Cms\Pagina;
use App\Models\Cms\Sitio;
use App\Support\Cms\TraductorDeErroresDeBase;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Casos de uso del árbol de páginas.
 *
 * Resuelve lo que llega por uuid y por código (tipo y padre), y deja que la base de datos imponga el árbol; cuando lo
 * rechaza, traduce el error. Cada escritura va en un punto de guardado para que el rechazo no aborte una transacción mayor.
 */
final class PaginaService implements PaginaServiceInterface
{
    /** @var array<string, array{campo: string, mensaje: string}> Texto del error de la base → campo y mensaje para quien edita. */
    private const REGLAS = [
        'pagina_sitio_id_clave_key' => ['campo' => 'clave', 'mensaje' => 'Ya existe una página con esa clave en el sitio.'],
        'uq_pagina_inicio' => ['campo' => 'es_inicio', 'mensaje' => 'El sitio ya tiene una portada.'],
        'ck_pagina_raiz_no_padre' => ['campo' => 'padre_uuid', 'mensaje' => 'Una página no puede ser su propio padre.'],
        'tendría un ciclo' => ['campo' => 'padre_uuid', 'mensaje' => 'No se puede mover una página dentro de sí misma ni de sus descendientes.'],
        'supera 8 niveles' => ['campo' => 'padre_uuid', 'mensaje' => 'El árbol de páginas admite como máximo 8 niveles.'],
    ];

    public function __construct(private readonly PaginaRepositoryInterface $repositorio) {}

    /**
     * {@inheritDoc}
     */
    public function catalogos(): array
    {
        return [
            'tipos_pagina' => $this->repositorio->tiposActivos(),
            'idiomas' => $this->repositorio->idiomasActivos(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function listar(Sitio $sitio): Collection
    {
        return $this->repositorio->deSitio($sitio);
    }

    public function detalle(Pagina $pagina): Pagina
    {
        return $this->repositorio->conRelaciones($pagina);
    }

    /**
     * {@inheritDoc}
     */
    public function crear(Sitio $sitio, array $campos, ?int $usuarioId): Pagina
    {
        $datos = [
            'sitio_id' => $sitio->id,
            'tipo_pagina_id' => $this->idDelTipo($campos['tipo']),
            'pagina_padre_id' => $this->idDelPadre($sitio, $campos['padre_uuid'] ?? null),
            'clave' => $campos['clave'],
            'es_inicio' => $campos['es_inicio'] ?? false,
            'orden' => $campos['orden'] ?? 0,
            'requiere_autenticacion' => $campos['requiere_autenticacion'] ?? false,
            'visible_mapa_sitio' => $campos['visible_mapa_sitio'] ?? true,
            'activa' => $campos['activa'] ?? true,
            'created_by' => $usuarioId,
            'updated_by' => $usuarioId,
        ];

        return $this->guardar(fn (): Pagina => $this->repositorio->crear($datos));
    }

    /**
     * {@inheritDoc}
     */
    public function actualizar(Pagina $pagina, array $campos, ?int $usuarioId): Pagina
    {
        $datos = array_intersect_key($campos, array_flip(['clave', 'es_inicio', 'orden', 'requiere_autenticacion', 'visible_mapa_sitio', 'activa']));
        if (array_key_exists('tipo', $campos)) {
            $datos['tipo_pagina_id'] = $this->idDelTipo((string) $campos['tipo']);
        }
        if (array_key_exists('padre_uuid', $campos)) {
            $datos['pagina_padre_id'] = $this->idDelPadre($pagina->sitio, $campos['padre_uuid']);
        }
        $datos['updated_by'] = $usuarioId;

        return $this->guardar(fn (): Pagina => $this->repositorio->actualizar($pagina, $datos));
    }

    private function idDelTipo(string $codigo): int
    {
        $tipo = $this->repositorio->tipoActivoPorCodigo($codigo);
        if ($tipo === null) {
            throw ValidationException::withMessages(['tipo' => ['El tipo de página no existe o no está activo.']]);
        }

        return $tipo->id;
    }

    private function idDelPadre(Sitio $sitio, mixed $uuid): ?int
    {
        if ($uuid === null) {
            return null;
        }

        $padre = $this->repositorio->delSitioPorUuid($sitio, (string) $uuid);
        if ($padre === null) {
            throw ValidationException::withMessages(['padre_uuid' => ['La página padre no existe en este sitio.']]);
        }

        return $padre->id;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $accion
     * @return T
     */
    private function guardar(Closure $accion): mixed
    {
        try {
            return DB::transaction($accion);
        } catch (QueryException $error) {
            TraductorDeErroresDeBase::aValidacion($error, self::REGLAS);
        }
    }
}
