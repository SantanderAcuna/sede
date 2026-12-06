<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Contracts\Repositories\Cms\BloqueRepositoryInterface;
use App\Contracts\Repositories\Cms\ReferenciasDeBloqueRepositoryInterface;
use App\Contracts\Services\Cms\BloqueServiceInterface;
use App\DTOs\Cms\EntradaDeBloque;
use App\Exceptions\Cms\VersionNoEditable;
use App\Models\Cms\Bloque;
use App\Models\Cms\PaginaVersion;
use App\Models\User;
use App\Services\Cms\Bloques\CatalogoDeSubtipos;
use App\Services\Cms\Bloques\ResolvedorDeReferencias;
use App\Support\Cms\AutorizadorEditorial;
use App\Support\Cms\TraductorDeErroresDeBase;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Bloques de una versión de página: alta, edición, orden, copia y lectura.
 *
 * Cada tipo de bloque delega en su subtipo ({@see CatalogoDeSubtipos}) lo que le es propio: validar su contenido,
 * guardarlo en su tabla y devolverlo. Aquí vive lo común: el rol de editor en la sección, que la versión esté en
 * borrador, el orden por región y la transacción que mantiene juntos al bloque, su subtipo y sus hijos.
 */
final class BloqueService implements BloqueServiceInterface
{
    private const ROL_EDITOR = 'editor';

    private const ESTADO_BORRADOR = 'borrador';

    private const CAMPOS_DE_APARIENCIA = ['visible', 'clase_css', 'ancla'];

    /** @var array<string, array{campo: string, mensaje: string}> Texto del error de la base → campo y mensaje para quien edita. */
    private const REGLAS = [
        'bloque_pagina_version_id_region_id_orden_key' => ['campo' => 'orden', 'mensaje' => 'Ya hay un bloque en esa posición de la región.'],
        'bloque_ancla_check' => ['campo' => 'ancla', 'mensaje' => 'El ancla solo admite minúsculas, números y guiones.'],
        'ck_alt_decorativo' => ['campo' => 'contenido.alt', 'mensaje' => 'Describe la imagen o márcala como decorativa.'],
        'ck_video_fuente' => ['campo' => 'contenido.medio_uuid', 'mensaje' => 'Indica el video: un medio de la mediateca o una dirección externa.'],
    ];

    public function __construct(
        private readonly BloqueRepositoryInterface $repositorio,
        private readonly ReferenciasDeBloqueRepositoryInterface $catalogos,
        private readonly ResolvedorDeReferencias $resolvedor,
        private readonly CatalogoDeSubtipos $subtipos,
        private readonly AutorizadorEditorial $autorizador,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function listar(PaginaVersion $version): array
    {
        $version->loadMissing('pagina');
        $referencias = $this->resolvedor->paraSitio($version->pagina->sitio_id);

        return array_values($this->repositorio->deLaVersion($version)->map(
            fn (Bloque $bloque): array => $this->presentar($bloque, $referencias),
        )->all());
    }

    /**
     * {@inheritDoc}
     */
    public function crear(PaginaVersion $version, EntradaDeBloque $entrada, User $usuario): array
    {
        $this->exigirEditable($version, $usuario);
        $subtipo = $this->subtipos->para($entrada->tipo);
        $tipoId = $this->catalogos->idPorCodigo('cms.tipo_bloque', $entrada->tipo);
        $regionId = $this->catalogos->idPorCodigo('cms.region', $entrada->region);
        if ($subtipo === null || $tipoId === null) {
            throw ValidationException::withMessages(['tipo' => ['El tipo de bloque no existe o no está activo.']]);
        }
        if ($regionId === null) {
            throw ValidationException::withMessages(['region' => ['La región no existe o no está activa.']]);
        }

        return $this->guardar(function () use ($version, $entrada, $usuario, $tipoId, $regionId): array {
            $bloque = $this->repositorio->crear([
                'pagina_version_id' => $version->id,
                'tipo_bloque_id' => $tipoId,
                'region_id' => $regionId,
                'orden' => $entrada->orden ?? $this->repositorio->siguienteOrden($version->id, $regionId),
                'visible' => $entrada->visible,
                'clase_css' => $entrada->claseCss,
                'ancla' => $entrada->ancla,
                'created_by' => $usuario->id,
                'updated_by' => $usuario->id,
            ]);
            $referencias = $this->resolvedor->paraSitio($version->pagina->sitio_id);
            $this->guardarContenido($bloque, $entrada->contenido, $referencias);

            return $this->presentar($bloque, $referencias);
        });
    }

    /**
     * {@inheritDoc}
     */
    public function actualizar(Bloque $bloque, array $campos, User $usuario): array
    {
        $bloque = $this->repositorio->conRelaciones($bloque);
        $this->exigirEditable($bloque->version, $usuario);

        return $this->guardar(function () use ($bloque, $campos, $usuario): array {
            $cambios = array_intersect_key($campos, array_flip(self::CAMPOS_DE_APARIENCIA)) + ['updated_by' => $usuario->id];
            if (array_key_exists('region', $campos)) {
                $cambios += $this->cambioDeRegion($bloque, (string) $campos['region'], $campos['orden'] ?? null);
            } elseif (array_key_exists('orden', $campos)) {
                $cambios['orden'] = $campos['orden'];
            }

            $actualizado = $this->repositorio->actualizar($bloque, $cambios);
            $referencias = $this->resolvedor->paraSitio($bloque->version->pagina->sitio_id);
            if (array_key_exists('contenido', $campos) && is_array($campos['contenido'])) {
                /** @var array<string, mixed> $contenido */
                $contenido = $campos['contenido'];
                $this->guardarContenido($actualizado, $contenido, $referencias);
            }

            return $this->presentar($actualizado, $referencias);
        });
    }

    public function eliminar(Bloque $bloque, User $usuario): void
    {
        $bloque = $this->repositorio->conRelaciones($bloque);
        $this->exigirEditable($bloque->version, $usuario);

        $this->repositorio->eliminar($bloque);
    }

    /**
     * {@inheritDoc}
     */
    public function ordenar(PaginaVersion $version, string $region, array $uuids, User $usuario): array
    {
        $this->exigirEditable($version, $usuario);
        $regionId = $this->catalogos->idPorCodigo('cms.region', $region);
        if ($regionId === null) {
            throw ValidationException::withMessages(['region' => ['La región no existe o no está activa.']]);
        }

        $idsPorUuid = [];
        foreach ($this->repositorio->deLaVersion($version) as $bloque) {
            if ($bloque->region_id === $regionId) {
                $idsPorUuid[$bloque->uuid] = $bloque->id;
            }
        }
        if (count(array_unique($uuids)) !== count($uuids) || count($uuids) !== count($idsPorUuid) || array_diff(array_keys($idsPorUuid), $uuids) !== []) {
            throw ValidationException::withMessages(['bloques' => ['La lista debe tener exactamente los bloques de la región, cada uno una vez.']]);
        }

        $this->guardar(fn () => $this->repositorio->reordenar($version->id, $regionId, array_map(
            static fn (string $uuid): int => $idsPorUuid[$uuid],
            $uuids,
        )));

        return $this->listar($version);
    }

    /**
     * {@inheritDoc}
     */
    public function copiar(PaginaVersion $origen, PaginaVersion $destino, ?int $usuarioId): void
    {
        $destino->loadMissing(['pagina', 'estado']);
        if ($destino->estado->codigo !== self::ESTADO_BORRADOR) {
            throw new VersionNoEditable($destino->estado->codigo);
        }

        $referencias = $this->resolvedor->paraSitio($destino->pagina->sitio_id);
        foreach ($this->repositorio->deLaVersion($origen) as $bloque) {
            $contenido = $this->leerContenido($bloque, $referencias);
            $copia = $this->repositorio->crear([
                'pagina_version_id' => $destino->id,
                'tipo_bloque_id' => $bloque->tipo_bloque_id,
                'region_id' => $bloque->region_id,
                'orden' => $bloque->orden,
                'visible' => $bloque->visible,
                'clase_css' => $bloque->clase_css,
                'ancla' => $bloque->ancla,
                'created_by' => $usuarioId,
                'updated_by' => $usuarioId,
            ]);
            $this->guardarContenido($copia, $contenido, $referencias);
        }
    }

    /**
     * {@inheritDoc}
     */
    public function catalogos(): array
    {
        return [
            'tipos_bloque' => $this->catalogos->catalogo('cms.tipo_bloque'),
            'regiones' => $this->catalogos->catalogo('cms.region'),
            'tipos_aviso' => $this->catalogos->catalogo('cms.tipo_aviso'),
            'tipos_enlace' => $this->catalogos->catalogo('cms.tipo_enlace'),
            'categorias_noticia' => $this->catalogos->catalogo('cms.categoria_noticia'),
            'tipos_pagina' => $this->catalogos->catalogo('cms.tipo_pagina'),
        ];
    }

    /**
     * Pasar un bloque a otra región: lo deja al final de ella salvo que se pida una posición.
     *
     * @return array<string, int>
     */
    private function cambioDeRegion(Bloque $bloque, string $region, mixed $orden): array
    {
        $regionId = $this->catalogos->idPorCodigo('cms.region', $region);
        if ($regionId === null) {
            throw ValidationException::withMessages(['region' => ['La región no existe o no está activa.']]);
        }

        return [
            'region_id' => $regionId,
            'orden' => is_int($orden) ? $orden : $this->repositorio->siguienteOrden($bloque->pagina_version_id, $regionId),
        ];
    }

    /**
     * @throws AuthorizationException
     * @throws VersionNoEditable
     */
    private function exigirEditable(PaginaVersion $version, User $usuario): void
    {
        $version->loadMissing(['pagina', 'estado']);
        $this->autorizador->exigir($usuario, $version->pagina, [self::ROL_EDITOR]);

        if ($version->estado->codigo !== self::ESTADO_BORRADOR) {
            throw new VersionNoEditable($version->estado->codigo);
        }
    }

    /**
     * Guarda el subtipo del bloque y sus hijos, sustituyendo lo anterior.
     *
     * @param  array<string, mixed>  $contenido
     */
    private function guardarContenido(Bloque $bloque, array $contenido, ResolvedorDeReferencias $referencias): void
    {
        $subtipo = $this->subtipos->para($bloque->tipo->codigo);
        $tabla = $subtipo?->tabla();
        if ($subtipo === null || $tabla === null) {
            return;
        }

        $filaId = $this->repositorio->guardarSubtipo($tabla, $bloque->id, $subtipo->fila($contenido, $referencias));
        $tablaDeHijos = $subtipo->tablaDeHijos();
        $columna = $subtipo->columnaDeHijos();
        if ($tablaDeHijos !== null && $columna !== null) {
            $this->repositorio->guardarHijos($tablaDeHijos, $columna, $filaId, $subtipo->hijos($contenido, $referencias));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function leerContenido(Bloque $bloque, ResolvedorDeReferencias $referencias): array
    {
        $subtipo = $this->subtipos->para($bloque->tipo->codigo);
        $tabla = $subtipo?->tabla();
        if ($subtipo === null || $tabla === null) {
            return [];
        }

        $fila = $this->repositorio->subtipoDe($tabla, $bloque->id);
        if ($fila === null) {
            return [];
        }

        $tablaDeHijos = $subtipo->tablaDeHijos();
        $columna = $subtipo->columnaDeHijos();
        $hijos = $tablaDeHijos !== null && $columna !== null ? $this->repositorio->hijosDe($tablaDeHijos, $columna, (int) $fila->id) : [];

        return $subtipo->contenido($fila, $hijos, $referencias);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentar(Bloque $bloque, ResolvedorDeReferencias $referencias): array
    {
        return [
            'uuid' => $bloque->uuid,
            'type' => 'bloque',
            'tipo' => $bloque->tipo->codigo,
            'region' => $bloque->region->codigo,
            'orden' => $bloque->orden,
            'visible' => $bloque->visible,
            'clase_css' => $bloque->clase_css,
            'ancla' => $bloque->ancla,
            'contenido' => $this->leerContenido($bloque, $referencias),
        ];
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
