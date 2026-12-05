<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Contracts\Repositories\Cms\VersionPaginaRepositoryInterface;
use App\Contracts\Services\Cms\BloqueServiceInterface;
use App\Contracts\Services\Cms\VersionPaginaServiceInterface;
use App\DTOs\Cms\EntradaDeTransicion;
use App\Exceptions\Cms\VersionNoEditable;
use App\Models\Cms\Pagina;
use App\Models\Cms\PaginaVersion;
use App\Models\User;
use App\Support\Cms\AutorizadorEditorial;
use App\Support\Cms\TraductorDeErroresDeBase;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Flujo editorial de las páginas: crear versiones, editarlas, moverlas de estado y publicarlas.
 *
 * La base de datos garantiza que solo se den los pasos del flujo, una versión publicada por página e idioma y el motivo
 * donde se exige. Este servicio añade lo que la base no sabe: quién es el usuario y qué rol editorial tiene en la
 * sección de la página. El rol `admin` hace de administrador de contenido y tiene los cuatro roles (D-35).
 */
final class VersionPaginaService implements VersionPaginaServiceInterface
{
    private const ROL_EDITOR = 'editor';

    private const ESTADO_BORRADOR = 'borrador';

    private const ESTADO_EN_REVISION = 'en_revision';

    private const ESTADO_APROBADO = 'aprobado';

    private const ESTADO_PROGRAMADO = 'programado';

    private const ESTADO_PUBLICADO = 'publicado';

    private const ESTADO_RETIRADO = 'retirado';

    private const CAMPOS_EDITABLES = [
        'titulo', 'resumen', 'seo_titulo', 'seo_descripcion', 'seo_canonical', 'seo_robots', 'motivo_cambio',
    ];

    /** @var array<string, array{campo: string, mensaje: string}> Texto del error de la base → campo y mensaje para quien edita. */
    private const REGLAS = [
        'ya tiene una versión publicada' => ['campo' => 'estado', 'mensaje' => 'La página ya tiene una versión publicada en ese idioma; vuelve a intentarlo.'],
        'Transición editorial no permitida' => ['campo' => 'estado', 'mensaje' => 'Ese cambio de estado no está permitido.'],
        'exige motivo de cambio' => ['campo' => 'motivo', 'mensaje' => 'Ese cambio de estado exige un motivo.'],
        'pagina_version_pagina_id_idioma_id_numero_version_key' => ['campo' => 'idioma', 'mensaje' => 'Otra persona abrió una versión al mismo tiempo; vuelve a intentarlo.'],
    ];

    public function __construct(
        private readonly VersionPaginaRepositoryInterface $repositorio,
        private readonly AutorizadorEditorial $autorizador,
        private readonly BloqueServiceInterface $bloques,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function listar(Pagina $pagina): Collection
    {
        return $this->repositorio->deLaPagina($pagina);
    }

    public function detalle(PaginaVersion $version, User $usuario): PaginaVersion
    {
        return $this->conTransiciones($this->repositorio->conRelaciones($version), $usuario);
    }

    /**
     * {@inheritDoc}
     */
    public function crear(Pagina $pagina, array $campos, User $usuario): PaginaVersion
    {
        $this->autorizador->exigir($usuario, $pagina, [self::ROL_EDITOR]);

        $idioma = $this->repositorio->idiomaActivoPorCodigo((string) $campos['idioma']);
        if ($idioma === null) {
            throw ValidationException::withMessages(['idioma' => ['El idioma no existe o no está activo.']]);
        }

        $origen = $this->versionACopiar($pagina, $campos['copiar_de'] ?? null);
        $borrador = $this->repositorio->estadoPorCodigo(self::ESTADO_BORRADOR);
        $datos = array_intersect_key($campos, array_flip(self::CAMPOS_EDITABLES)) + [
            'pagina_id' => $pagina->id,
            'idioma_id' => $idioma->id,
            'estado_id' => $borrador?->id,
            'autor_id' => $usuario->id,
            'created_by' => $usuario->id,
            'updated_by' => $usuario->id,
        ];

        return $this->guardar(function () use ($pagina, $idioma, $datos, $usuario, $origen): PaginaVersion {
            $datos['numero_version'] = $this->repositorio->siguienteNumero($pagina->id, $idioma->id);
            $version = $this->repositorio->crear($datos);
            if ($origen !== null) {
                $this->bloques->copiar($origen, $version, $usuario->id);
            }

            return $this->conTransiciones($version, $usuario);
        });
    }

    /**
     * {@inheritDoc}
     */
    public function actualizar(PaginaVersion $version, array $campos, User $usuario): PaginaVersion
    {
        $version = $this->repositorio->conRelaciones($version);
        $this->autorizador->exigir($usuario, $version->pagina, [self::ROL_EDITOR]);

        if ($version->estado->codigo !== self::ESTADO_BORRADOR) {
            throw new VersionNoEditable($version->estado->codigo);
        }

        $datos = array_intersect_key($campos, array_flip(self::CAMPOS_EDITABLES)) + ['updated_by' => $usuario->id];

        return $this->conTransiciones($this->guardar(fn (): PaginaVersion => $this->repositorio->actualizar($version, $datos)), $usuario);
    }

    /**
     * {@inheritDoc}
     */
    public function transicionar(PaginaVersion $version, EntradaDeTransicion $entrada, User $usuario): PaginaVersion
    {
        $version = $this->repositorio->conRelaciones($version);

        $destino = $this->repositorio->estadoPorCodigo($entrada->destino);
        $reglas = $destino === null ? [] : $this->repositorio->reglasDeTransicion($version->estado_id, $destino->id);
        if ($destino === null || $reglas === []) {
            throw ValidationException::withMessages([
                'estado' => ["No se puede pasar de «{$version->estado->codigo}» a «{$entrada->destino}»."],
            ]);
        }

        $this->autorizador->exigir($usuario, $version->pagina, array_column($reglas, 'rol'));
        $this->validarEntrada($entrada, $reglas[0]['requiere_motivo']);

        $resultado = $this->guardar(fn (): PaginaVersion => $this->aplicar($version, $entrada, $usuario->id));

        return $this->conTransiciones($resultado, $usuario);
    }

    /**
     * {@inheritDoc}
     */
    public function transicionesDisponibles(PaginaVersion $version, User $usuario): array
    {
        $roles = $this->autorizador->rolesDe($usuario, $version->pagina);
        $destinos = [];
        foreach ($this->repositorio->transicionesDesde($version->estado_id) as $paso) {
            if (in_array($paso['rol'], $roles, true)) {
                $destinos[$paso['destino']] = true;
            }
        }

        return array_keys($destinos);
    }

    /**
     * {@inheritDoc}
     */
    public function publicarProgramadas(): int
    {
        $publicadas = 0;
        foreach ($this->repositorio->programadasVencidas() as $version) {
            try {
                if ($this->publicarSiSigueProgramada($version)) {
                    $publicadas++;
                }
            } catch (Throwable $error) {
                report($error);
            }
        }

        return $publicadas;
    }

    /**
     * Publica la versión si, al releerla, sigue programada: otra corrida o una persona pudo moverla antes.
     *
     * @return bool `true` si la publicó.
     */
    private function publicarSiSigueProgramada(PaginaVersion $version): bool
    {
        return $this->guardar(function () use ($version): bool {
            $actual = $this->repositorio->conRelaciones($version->refresh());
            if ($actual->estado->codigo !== self::ESTADO_PROGRAMADO) {
                return false;
            }

            $this->aplicar($actual, new EntradaDeTransicion(self::ESTADO_PUBLICADO, null, null), null);

            return true;
        });
    }

    /**
     * La versión de la que se copian los bloques al abrir una nueva, o `null` si se abre vacía.
     *
     * @throws ValidationException Si no es una versión de esta página.
     */
    private function versionACopiar(Pagina $pagina, mixed $uuid): ?PaginaVersion
    {
        if ($uuid === null) {
            return null;
        }

        $origen = is_string($uuid) ? $this->repositorio->deLaPaginaPorUuid($pagina, $uuid) : null;
        if ($origen === null) {
            throw ValidationException::withMessages(['copiar_de' => ['La versión de origen no existe en esta página.']]);
        }

        return $origen;
    }

    private function aplicar(PaginaVersion $version, EntradaDeTransicion $entrada, ?int $usuarioId): PaginaVersion
    {
        $destino = $this->repositorio->estadoPorCodigo($entrada->destino);
        $origen = $version->estado->codigo;
        $cambios = ['estado_id' => $destino?->id, 'updated_by' => $usuarioId];

        if ($entrada->motivo !== null) {
            $cambios['motivo_cambio'] = $entrada->motivo;
        }

        if ($entrada->destino === self::ESTADO_PUBLICADO) {
            $this->retirarLaPublicada($version, $usuarioId);
        }

        $cambios += match ($entrada->destino) {
            self::ESTADO_APROBADO => $origen === self::ESTADO_EN_REVISION ? ['revisor_id' => $usuarioId] : ['programada_para' => null],
            self::ESTADO_PROGRAMADO => ['aprobador_id' => $usuarioId, 'programada_para' => $entrada->programadaPara],
            self::ESTADO_PUBLICADO => $usuarioId === null ? [] : ['aprobador_id' => $usuarioId],
            self::ESTADO_RETIRADO => ['retirado_en' => now(), 'motivo_retiro' => $entrada->motivo],
            default => [],
        };

        return $this->repositorio->actualizar($version, $cambios);
    }

    /**
     * Retira la versión que estaba publicada en el mismo idioma: la base no admite dos a la vez.
     */
    private function retirarLaPublicada(PaginaVersion $nueva, ?int $usuarioId): void
    {
        $anterior = $this->repositorio->publicadaDe($nueva->pagina_id, $nueva->idioma_id);
        if ($anterior === null || $anterior->id === $nueva->id) {
            return;
        }

        $retirado = $this->repositorio->estadoPorCodigo(self::ESTADO_RETIRADO);
        $motivo = "Sustituida por la versión {$nueva->numero_version}.";
        $this->repositorio->actualizar($anterior, [
            'estado_id' => $retirado?->id,
            'motivo_cambio' => $motivo,
            'motivo_retiro' => $motivo,
            'retirado_en' => now(),
            'updated_by' => $usuarioId,
        ]);
    }

    private function validarEntrada(EntradaDeTransicion $entrada, bool $exigeMotivo): void
    {
        if ($exigeMotivo && ($entrada->motivo === null || trim($entrada->motivo) === '')) {
            throw ValidationException::withMessages(['motivo' => ['Ese cambio de estado exige un motivo.']]);
        }

        if ($entrada->destino === self::ESTADO_PROGRAMADO && ($entrada->programadaPara === null || $entrada->programadaPara->isPast())) {
            throw ValidationException::withMessages(['programada_para' => ['Indica una fecha y hora futuras para programar la publicación.']]);
        }
    }

    private function conTransiciones(PaginaVersion $version, User $usuario): PaginaVersion
    {
        $version->transiciones_disponibles = $this->transicionesDisponibles($version, $usuario);

        return $version;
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
