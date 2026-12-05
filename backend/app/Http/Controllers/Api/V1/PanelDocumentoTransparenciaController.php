<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarDocumentoTransparenciaRequest;
use App\Http\Requests\ListarCatalogoPublicoRequest;
use App\Http\Resources\DocumentoTransparenciaPanelResource;
use App\Models\DocumentoTransparencia;
use App\Services\PanelDocumentoTransparenciaService;
use App\Support\Acceso\Huella;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Documentos de transparencia desde el panel.
 *
 * @tags Panel · Documentos de transparencia
 */
final class PanelDocumentoTransparenciaController extends Controller
{
    public function __construct(private readonly PanelDocumentoTransparenciaService $servicio) {}

    public function index(ListarCatalogoPublicoRequest $peticion): JsonResponse
    {
        Gate::authorize('viewAny', DocumentoTransparencia::class);
        $texto = (string) $peticion->query('q', '');
        $subseccion = $peticion->query('subseccion');

        $pagina = DocumentoTransparencia::query()->with(['tipo', 'archivo'])
            ->when($texto !== '', fn ($q) => $q->where('titulo', 'ilike', '%'.addcslashes($texto, '%_\\').'%'))
            ->when(is_numeric($subseccion), fn ($q) => $q->where('subseccion', (int) $subseccion))
            ->orderByDesc('created_at')
            ->paginate((int) $peticion->query('per_page', 50));

        return ApiResponse::coleccion(DocumentoTransparenciaPanelResource::collection($pagina), $pagina);
    }

    public function show(DocumentoTransparencia $documento): JsonResponse
    {
        Gate::authorize('view', $documento);

        return ApiResponse::ok(new DocumentoTransparenciaPanelResource($documento->load(['tipo', 'archivo'])));
    }

    public function store(GuardarDocumentoTransparenciaRequest $peticion): JsonResponse
    {
        Gate::authorize('create', DocumentoTransparencia::class);
        $documento = $this->servicio->crear(
            $peticion->validated(),
            $peticion->file('archivo'),
            $peticion->boolean('publicar'),
            $peticion->user()?->id,
        );
        Huella::deSesion('creado', 'documentos', $documento->id, ['campos' => ['titulo', 'subseccion', 'tipo_id']]);

        return ApiResponse::created(new DocumentoTransparenciaPanelResource($documento->load(['tipo', 'archivo'])), 'Documento creado.');
    }

    public function update(GuardarDocumentoTransparenciaRequest $peticion, DocumentoTransparencia $documento): JsonResponse
    {
        Gate::authorize('update', $documento);
        $documento = $this->servicio->actualizar(
            $documento,
            $peticion->validated(),
            $peticion->file('archivo'),
            $peticion->boolean('publicar'),
            $peticion->user()?->id,
        );
        Huella::deSesion('actualizado', 'documentos', $documento->id, ['campos' => ['titulo', 'subseccion', 'tipo_id']]);

        return ApiResponse::ok(new DocumentoTransparenciaPanelResource($documento->load(['tipo', 'archivo'])), 'Documento actualizado.');
    }

    public function destroy(Request $peticion, DocumentoTransparencia $documento): JsonResponse
    {
        Gate::authorize('delete', $documento);
        $datos = $peticion->validate(['motivo' => ['required', 'string', 'max:500']]);
        $documento = $this->servicio->retirar($documento, $datos['motivo'], $peticion->user()?->id);
        Huella::deSesion('retirado', 'documentos', $documento->id, ['campos' => ['retirado_en', 'motivo_retiro']]);

        return ApiResponse::ok(new DocumentoTransparenciaPanelResource($documento->load(['tipo', 'archivo'])), 'Documento retirado.');
    }
}
