<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Cms;

use App\Contracts\Services\Cms\PaginaServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\GuardarPaginaRequest;
use App\Http\Resources\Cms\PaginaResource;
use App\Models\Cms\Pagina;
use App\Models\Cms\Sitio;
use App\Support\Acceso\Huella;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Árbol de páginas de un sitio.
 *
 * @tags Panel · CMS
 */
final class CmsPaginaController extends Controller
{
    private const CAMPOS_AUDITADOS = ['clave', 'tipo', 'padre_uuid', 'orden'];

    public function __construct(private readonly PaginaServiceInterface $paginas) {}

    public function index(Sitio $sitio): JsonResponse
    {
        Gate::authorize('viewAny', Pagina::class);

        return ApiResponse::ok(PaginaResource::collection($this->paginas->listar($sitio)));
    }

    public function show(Pagina $pagina): JsonResponse
    {
        Gate::authorize('view', $pagina);

        return ApiResponse::ok(new PaginaResource($this->paginas->detalle($pagina)));
    }

    public function store(GuardarPaginaRequest $peticion, Sitio $sitio): JsonResponse
    {
        Gate::authorize('create', Pagina::class);
        /** @var array{tipo: string, clave: string, padre_uuid?: string|null} $campos */
        $campos = $peticion->validated();
        $pagina = $this->paginas->crear($sitio, $campos, $peticion->user()?->id);
        Huella::deSesion('pagina_creada', 'paginas', $pagina->id, ['campos' => self::CAMPOS_AUDITADOS]);

        return ApiResponse::created(new PaginaResource($pagina), 'Página creada.');
    }

    public function update(GuardarPaginaRequest $peticion, Pagina $pagina): JsonResponse
    {
        Gate::authorize('update', $pagina);
        $pagina = $this->paginas->actualizar($pagina, $peticion->validated(), $peticion->user()?->id);
        Huella::deSesion('pagina_actualizada', 'paginas', $pagina->id, ['campos' => array_keys($peticion->validated())]);

        return ApiResponse::ok(new PaginaResource($pagina), 'Página actualizada.');
    }
}
