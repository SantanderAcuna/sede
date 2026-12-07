<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Contracts\Repositories\Cms\RutaPaginaRepositoryInterface;
use App\Contracts\Services\Cms\RutaPaginaServiceInterface;
use App\DTOs\Cms\EntradaDeRuta;
use App\Models\Cms\Pagina;
use App\Models\Cms\PaginaRuta;
use App\Support\Cms\TraductorDeErroresDeBase;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Casos de uso de las rutas de página: el slug es único por sitio e idioma y hay una sola ruta canónica por página e idioma. */
final class RutaPaginaService implements RutaPaginaServiceInterface
{
    /** @var array<string, array{campo: string, mensaje: string}> */
    private const REGLAS = [
        'pagina_ruta_sitio_id_idioma_id_slug_key' => ['campo' => 'slug', 'mensaje' => 'Otra página del sitio ya usa ese slug en ese idioma.'],
        'uq_ruta_canonica' => ['campo' => 'es_canonica', 'mensaje' => 'La página ya tiene una ruta canónica en ese idioma.'],
    ];

    public function __construct(private readonly RutaPaginaRepositoryInterface $repositorio) {}

    public function crear(Pagina $pagina, EntradaDeRuta $entrada, ?int $usuarioId): PaginaRuta
    {
        $idioma = $this->repositorio->idiomaActivoPorCodigo($entrada->idiomaCodigo)
            ?? throw ValidationException::withMessages(['idioma' => ['El idioma no existe o no está activo.']]);
        $primera = $this->repositorio->contarDeLaPagina($pagina->id, $idioma->id) === 0;

        return $this->guardar(function () use ($pagina, $entrada, $idioma, $primera, $usuarioId): PaginaRuta {
            $canonica = $entrada->esCanonica || $primera;
            if ($canonica) {
                $this->repositorio->quitarCanonicas($pagina->id, $idioma->id);
            }

            return $this->repositorio->crear([
                'pagina_id' => $pagina->id,
                'sitio_id' => $pagina->sitio_id,
                'idioma_id' => $idioma->id,
                'slug' => $entrada->slug,
                'es_canonica' => $canonica,
                'created_by' => $usuarioId,
                'updated_by' => $usuarioId,
            ]);
        });
    }

    public function actualizar(PaginaRuta $ruta, EntradaDeRuta $entrada, ?int $usuarioId): PaginaRuta
    {
        return $this->guardar(function () use ($ruta, $entrada, $usuarioId): PaginaRuta {
            if ($entrada->esCanonica) {
                $this->repositorio->quitarCanonicas($ruta->pagina_id, $ruta->idioma_id, $ruta->id);
            }

            return $this->repositorio->actualizar($ruta, [
                'slug' => $entrada->slug,
                'es_canonica' => $entrada->esCanonica || $ruta->es_canonica,
                'updated_by' => $usuarioId,
            ]);
        });
    }

    public function eliminar(PaginaRuta $ruta): void
    {
        if ($ruta->es_canonica) {
            throw ValidationException::withMessages(['ruta' => ['La ruta canónica no se elimina: marque otra como canónica primero.']]);
        }

        $this->repositorio->eliminar($ruta);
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
