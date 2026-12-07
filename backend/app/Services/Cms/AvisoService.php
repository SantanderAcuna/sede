<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Contracts\Repositories\Cms\AvisoRepositoryInterface;
use App\Contracts\Services\Cms\AvisoServiceInterface;
use App\Models\Cms\Aviso;
use App\Models\Cms\Sitio;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/**
 * Avisos de un sitio: un mensaje corto con su tipo, su ubicación y su vigencia.
 *
 * Los avisos no se borran. Retirar uno guarda cuándo y por qué, y reactivarlo lo devuelve tal como estaba, así la historia
 * de lo que el sitio llegó a decir no se pierde.
 */
final class AvisoService implements AvisoServiceInterface
{
    private const CAMPOS_EDITABLES = ['mensaje', 'url_destino', 'ubicacion', 'vigente_desde', 'vigente_hasta', 'es_visible'];

    public function __construct(private readonly AvisoRepositoryInterface $repositorio) {}

    /**
     * {@inheritDoc}
     */
    public function listar(Sitio $sitio, ?string $estado, int $porPagina): LengthAwarePaginator
    {
        return $this->repositorio->deSitio($sitio, $estado, $porPagina);
    }

    public function detalle(Aviso $aviso): Aviso
    {
        return $this->repositorio->conRelaciones($aviso);
    }

    /**
     * {@inheritDoc}
     */
    public function crear(Sitio $sitio, array $campos, User $usuario): Aviso
    {
        $esVisible = (bool) ($campos['es_visible'] ?? true);

        return $this->repositorio->crear([
            'sitio_id' => $sitio->id,
            'tipo_aviso_id' => $this->tipoId((string) ($campos['tipo'] ?? '')),
            'fecha_publicacion' => $esVisible ? now() : null,
            'created_by' => $usuario->id,
            'updated_by' => $usuario->id,
        ] + array_intersect_key($campos, array_flip(self::CAMPOS_EDITABLES)));
    }

    /**
     * {@inheritDoc}
     */
    public function actualizar(Aviso $aviso, array $campos, User $usuario): Aviso
    {
        if ($aviso->retirado_en !== null) {
            throw ValidationException::withMessages(['aviso' => ['Un aviso retirado no se edita: reactívelo primero.']]);
        }

        $cambios = array_intersect_key($campos, array_flip(self::CAMPOS_EDITABLES)) + ['updated_by' => $usuario->id];
        if (array_key_exists('tipo', $campos)) {
            $cambios['tipo_aviso_id'] = $this->tipoId((string) $campos['tipo']);
        }
        if (($cambios['es_visible'] ?? false) === true && $aviso->fecha_publicacion === null) {
            $cambios['fecha_publicacion'] = now();
        }
        $this->validarVigencia($aviso, $cambios);

        return $this->repositorio->actualizar($aviso, $cambios);
    }

    public function retirar(Aviso $aviso, string $motivo, User $usuario): Aviso
    {
        if ($aviso->retirado_en !== null) {
            throw ValidationException::withMessages(['aviso' => ['El aviso ya estaba retirado.']]);
        }

        return $this->repositorio->actualizar($aviso, ['retirado_en' => now(), 'motivo_retiro' => $motivo, 'updated_by' => $usuario->id]);
    }

    public function reactivar(Aviso $aviso, User $usuario): Aviso
    {
        if ($aviso->retirado_en === null) {
            throw ValidationException::withMessages(['aviso' => ['El aviso no estaba retirado.']]);
        }

        return $this->repositorio->actualizar($aviso, ['retirado_en' => null, 'motivo_retiro' => null, 'updated_by' => $usuario->id]);
    }

    /**
     * @throws ValidationException Si el código no es de un tipo de aviso activo.
     */
    private function tipoId(string $codigo): int
    {
        $tipo = $this->repositorio->tipoPorCodigo($codigo);
        if ($tipo === null) {
            throw ValidationException::withMessages(['tipo' => ['El tipo de aviso no existe o no está activo.']]);
        }

        return $tipo->id;
    }

    /**
     * La vigencia final no puede quedar antes de la inicial, mezclando lo que llega con lo que el aviso ya tenía.
     *
     * @param  array<string, mixed>  $cambios
     *
     * @throws ValidationException Si la vigencia queda al revés.
     */
    private function validarVigencia(Aviso $aviso, array $cambios): void
    {
        $desde = array_key_exists('vigente_desde', $cambios) ? $cambios['vigente_desde'] : $aviso->vigente_desde;
        $hasta = array_key_exists('vigente_hasta', $cambios) ? $cambios['vigente_hasta'] : $aviso->vigente_hasta;
        if ($desde === null || $hasta === null) {
            return;
        }

        if (strtotime((string) $hasta) < strtotime((string) $desde)) {
            throw ValidationException::withMessages(['vigente_hasta' => ['La vigencia final no puede ser anterior a la inicial.']]);
        }
    }
}
