<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Services\TramitePanelServiceInterface;
use App\Exceptions\TramiteIncompleto;
use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarTramiteRequest;
use App\Http\Requests\ListarTramitesPanelRequest;
use App\Http\Resources\TramiteFichaResource;
use App\Http\Resources\TramitePanelFilaResource;
use App\Http\Resources\TramitePanelResource;
use App\Models\Dependencia;
use App\Models\Tramite;
use App\Support\Acceso\Huella;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Gestión de los trámites desde el panel. Cada acción exige su permiso (ver `CatalogoPermisos`).
 *
 * Un trámite puede existir incompleto (borrador); solo se publica con la ficha de GOV.CO y los
 * seis atributos que el sitio exige. Al editar uno del catálogo oficial queda marcado como
 * del panel, para que la carga automática no pise el cambio.
 *
 * @tags Panel — Trámites
 */
final class PanelTramiteController extends Controller
{
    public function __construct(private readonly TramitePanelServiceInterface $tramites) {}

    /**
     * Trámites —borradores incluidos— para la tabla del panel. Se busca por nombre o código
     * (`q`), se filtra por `estado` (`publicado` | `borrador`) y se ordena.
     *
     * @operationId listarTramitesPanel
     */
    public function index(ListarTramitesPanelRequest $peticion): JsonResponse
    {
        Gate::authorize('viewAny', Tramite::class);

        $pagina = $this->tramites->listar($peticion->porPagina(), $peticion->filtros());

        return ApiResponse::coleccion(TramitePanelFilaResource::collection($pagina), $pagina);
    }

    /**
     * Un trámite completo con su estado y lo que le falta para publicarse.
     *
     * @operationId obtenerTramitePanel
     */
    public function show(string $uuid): JsonResponse
    {
        $tramite = $this->tramites->porUuid($uuid);
        if ($tramite === null) {
            return ApiResponse::notFound('El trámite no existe.');
        }
        Gate::authorize('view', $tramite);

        return ApiResponse::ok((new TramitePanelResource($tramite))->resolve());
    }

    /**
     * Crea un trámite (basta el nombre). El código y la dirección los asigna el sistema.
     *
     * @operationId crearTramite
     */
    public function store(GuardarTramiteRequest $peticion): JsonResponse
    {
        Gate::authorize('create', Tramite::class);
        // Publicar es un permiso aparte: crear no basta para dejar un trámite a la vista del público.
        if ($peticion->boolean('publicado')) {
            Gate::authorize('publish', Tramite::class);
        }

        try {
            $tramite = DB::transaction(function () use ($peticion) {
                $creado = $this->tramites->crear($peticion->datos());
                Huella::deSesion('tramite_creado', 'tramites', $creado->id, ['nombre' => $creado->nombre, 'publicado' => $creado->publicado_en !== null]);

                return $creado;
            });
        } catch (TramiteIncompleto $e) {
            return ApiResponse::validationError(['tramite' => $e->problemas]);
        }

        return ApiResponse::created((new TramitePanelResource($tramite))->resolve(), 'Trámite creado correctamente.');
    }

    /**
     * Edita un trámite. El código y la dirección no cambian.
     *
     * @operationId actualizarTramite
     */
    public function update(GuardarTramiteRequest $peticion, string $uuid): JsonResponse
    {
        $tramite = $this->tramites->porUuid($uuid);
        if ($tramite === null) {
            return ApiResponse::notFound('El trámite no existe.');
        }
        Gate::authorize('update', $tramite);
        // Publicar o retirar exige el permiso de publicar; guardar igual que está, no.
        if ($peticion->has('publicado') && $peticion->boolean('publicado') !== ($tramite->publicado_en !== null)) {
            Gate::authorize('publish', $tramite);
        }

        try {
            $antes = $this->instantanea($tramite);
            $tramite = DB::transaction(function () use ($tramite, $peticion, $antes) {
                $guardado = $this->tramites->actualizar($tramite, $peticion->datos());
                Huella::deSesion('tramite_actualizado', 'tramites', $guardado->id, [
                    'nombre' => $guardado->nombre,
                    'campos' => Huella::diferencias($antes, $this->instantanea($guardado)),
                    'publicado' => $guardado->publicado_en !== null,
                ]);

                return $guardado;
            });
        } catch (TramiteIncompleto $e) {
            return ApiResponse::validationError(['tramite' => $e->problemas]);
        }

        return ApiResponse::ok((new TramitePanelResource($tramite))->resolve(), 'Trámite actualizado correctamente.');
    }

    /**
     * La ficha del trámite como está ahora, para saber qué cambió al guardar.
     *
     * @return array<string, mixed>
     */
    private function instantanea(Tramite $tramite): array
    {
        $tramite->loadMissing(['categoria', 'dependencia', ...Tramite::RELACIONES_FICHA]);

        $ficha = (new TramiteFichaResource($tramite))->resolve();
        // Las marcas de tiempo las pone el sistema al guardar: no son algo que la persona editó.
        unset($ficha['actualizado_en'], $ficha['publicado_en']);

        return [...$ficha, 'publicado' => $tramite->publicado_en !== null];
    }

    /**
     * Envía un elemento del catálogo a la papelera. Todo elemento es borrable (soft delete).
     *
     * @operationId eliminarTramite
     */
    public function destroy(string $uuid): Response|JsonResponse
    {
        $tramite = $this->tramites->porUuid($uuid);
        if ($tramite === null) {
            return ApiResponse::notFound('El trámite no existe.');
        }
        Gate::authorize('delete', $tramite);

        $nombre = $tramite->nombre;
        $id = $tramite->id;
        DB::transaction(function () use ($tramite, $id, $nombre): void {
            $this->tramites->eliminar($tramite);
            Huella::deSesion('tramite_eliminado', 'tramites', $id, ['nombre' => $nombre]);
        });

        return response()->noContent();
    }

    /**
     * Las dependencias responsables, para poblar el selector del formulario.
     *
     * @operationId listarDependencias
     */
    public function dependencias(): JsonResponse
    {
        Gate::authorize('viewAny', Tramite::class);

        $activas = Dependencia::query()->activas()->with('padre')->orderBy('orden')->get();
        $veces = $activas->countBy('nombre');
        // Un nombre repetido lleva el de su superior: en un selector, dos iguales no se distinguen.
        $dependencias = $activas
            ->map(static fn (Dependencia $d): array => [
                'id' => $d->id,
                'nombre' => $veces[$d->nombre] > 1 && $d->padre !== null ? "{$d->nombre} — {$d->padre->nombre}" : $d->nombre,
            ])
            ->all();

        return ApiResponse::ok($dependencias);
    }
}
