<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Contracts\Repositories\Cms\RedireccionRepositoryInterface;
use App\Contracts\Services\Cms\RedireccionServiceInterface;
use App\Models\Cms\Redireccion;
use App\Models\Cms\Sitio;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/**
 * Redirecciones de un sitio: de una dirección anterior a la nueva, o la marca de contenido eliminado (410).
 *
 * Valida el resultado completo de cada cambio, no solo los campos que llegan: editar solo el tipo a 410 borra el destino y
 * editar solo el destino vuelve a comprobar los ciclos. Un ciclo se busca siguiendo las redirecciones activas desde el destino.
 */
final class RedireccionService implements RedireccionServiceInterface
{
    /** El tipo que marca un contenido eliminado: no tiene destino. */
    private const TIPO_ELIMINADO = '410';

    /** Tope de saltos al buscar ciclos; una cadena más larga se trata como ciclo para no recorrerla sin fin. */
    private const MAXIMO_DE_SALTOS = 10;

    public function __construct(private readonly RedireccionRepositoryInterface $repositorio) {}

    /**
     * {@inheritDoc}
     */
    public function listar(Sitio $sitio, ?string $texto, ?string $tipo, ?bool $activa, int $porPagina): LengthAwarePaginator
    {
        return $this->repositorio->deSitio($sitio, $texto, $tipo, $activa, $porPagina);
    }

    public function detalle(Redireccion $redireccion): Redireccion
    {
        return $this->repositorio->conRelaciones($redireccion);
    }

    /**
     * {@inheritDoc}
     */
    public function crear(Sitio $sitio, array $campos, User $usuario): Redireccion
    {
        $tipo = (string) ($campos['tipo'] ?? '');
        $origen = (string) ($campos['origen'] ?? '');
        $destino = $this->destinoDe($tipo, (string) ($campos['destino'] ?? ''));
        $this->validar($sitio->id, null, $tipo, $origen, $destino);

        return $this->repositorio->crear([
            'sitio_id' => $sitio->id,
            'tipo_redireccion_id' => $this->tipoId($tipo),
            'origen' => $origen,
            'destino' => $destino,
            'es_activa' => (bool) ($campos['es_activa'] ?? true),
            'creado_por' => $usuario->id,
            'created_by' => $usuario->id,
            'updated_by' => $usuario->id,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    public function actualizar(Redireccion $redireccion, array $campos, User $usuario): Redireccion
    {
        $tipo = (string) ($campos['tipo'] ?? $redireccion->tipo->codigo);
        $origen = (string) ($campos['origen'] ?? $redireccion->origen);
        $destino = $this->destinoDe($tipo, (string) ($campos['destino'] ?? $redireccion->destino));
        $this->validar($redireccion->sitio_id, $redireccion->id, $tipo, $origen, $destino);

        $cambios = ['tipo_redireccion_id' => $this->tipoId($tipo), 'origen' => $origen, 'destino' => $destino, 'updated_by' => $usuario->id];
        if (array_key_exists('es_activa', $campos)) {
            $cambios['es_activa'] = (bool) $campos['es_activa'];
        }

        return $this->repositorio->actualizar($redireccion, $cambios);
    }

    public function eliminar(Redireccion $redireccion): void
    {
        $this->repositorio->eliminar($redireccion);
    }

    /** Una 410 no lleva destino, aunque llegue uno. */
    private function destinoDe(string $tipo, string $destino): string
    {
        return $tipo === self::TIPO_ELIMINADO ? '' : $destino;
    }

    /**
     * @throws ValidationException Si el tipo no existe.
     */
    private function tipoId(string $codigo): int
    {
        $tipo = $this->repositorio->tipoPorCodigo($codigo);
        if ($tipo === null) {
            throw ValidationException::withMessages(['tipo' => ['El tipo de redirección no existe o no está activo.']]);
        }

        return $tipo->id;
    }

    /**
     * @param  int|null  $propiaId  La redirección que se edita, para que no choque consigo misma; `null` al crear.
     *
     * @throws ValidationException Si el tipo no existe, falta el destino, el origen ya existe o se forma un ciclo.
     */
    private function validar(int $sitioId, ?int $propiaId, string $tipo, string $origen, string $destino): void
    {
        $this->tipoId($tipo);

        $existente = $this->repositorio->deSitioPorOrigen($sitioId, $origen);
        if ($existente !== null && $existente->id !== $propiaId) {
            throw ValidationException::withMessages(['origen' => ['Ya hay una redirección desde esa dirección en este sitio.']]);
        }
        if ($tipo === self::TIPO_ELIMINADO) {
            return;
        }
        if ($destino === '') {
            throw ValidationException::withMessages(['destino' => ['Escriba a dónde se redirige.']]);
        }
        if ($destino === $origen) {
            throw ValidationException::withMessages(['destino' => ['El destino no puede ser igual al origen.']]);
        }
        if ($this->formaUnCiclo($sitioId, $propiaId, $origen, $destino)) {
            throw ValidationException::withMessages(['destino' => ['Ese destino lleva de vuelta al origen: la redirección formaría un ciclo.']]);
        }
    }

    /** Sigue las redirecciones activas desde el destino; si llega al origen (o la cadena es demasiado larga), hay ciclo. */
    private function formaUnCiclo(int $sitioId, ?int $propiaId, string $origen, string $destino): bool
    {
        $actual = $destino;
        for ($salto = 0; $salto < self::MAXIMO_DE_SALTOS; $salto++) {
            $siguiente = $this->repositorio->deSitioPorOrigen($sitioId, $actual);
            if ($siguiente === null || $siguiente->id === $propiaId || ! $siguiente->es_activa || $siguiente->destino === '') {
                return false;
            }
            if ($siguiente->destino === $origen) {
                return true;
            }
            $actual = $siguiente->destino;
        }

        return true;
    }
}
