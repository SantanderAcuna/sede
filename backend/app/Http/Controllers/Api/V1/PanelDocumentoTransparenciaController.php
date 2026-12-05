<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Services\PanelDocumentoTransparenciaServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarDocumentoTransparenciaRequest;
use App\Http\Requests\ListarCatalogoPublicoRequest;
use App\Http\Resources\DocumentoTransparenciaPanelResource;
use App\Models\DocumentoTransparencia;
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
    private const CAMPOS_AUDITADOS = ['titulo', 'subseccion', 'tipo_id'];

    public function __construct(private readonly PanelDocumentoTransparenciaServiceInterface $servicio) {}

    public function index(ListarCatalogoPublicoRequest $peticion): JsonResponse
    {
        Gate::authorize('viewAny', DocumentoTransparencia::class);
        $subseccion = $peticion->query('subseccion');

        $pagina = $this->servicio->paginar(
            (string) $peticion->query('q', ''),
            is_numeric($subseccion) ? (int) $subseccion : null,
            (int) $peticion->query('per_page', 50),
        );

        return ApiResponse::coleccion(DocumentoTransparenciaPanelResource::collection($pagina), $pagina);
    }

    public function show(DocumentoTransparencia $documento): JsonResponse
    {
        Gate::authorize('view', $documento);

        return ApiResponse::ok(new DocumentoTransparenciaPanelResource($this->servicio->detalle($documento)));
    }

    public function store(GuardarDocumentoTransparenciaRequest $peticion): JsonResponse
    {
        Gate::authorize('create', DocumentoTransparencia::class);
        $documento = $this->servicio->crear($peticion->entrada());
        Huella::deSesion('creado', 'documentos', $documento->id, ['campos' => self::CAMPOS_AUDITADOS]);

        return ApiResponse::created(new DocumentoTransparenciaPanelResource($documento), 'Documento creado.');
    }

    public function update(GuardarDocumentoTransparenciaRequest $peticion, DocumentoTransparencia $documento): JsonResponse
    {
        Gate::authorize('update', $documento);
        $documento = $this->servicio->actualizar($documento, $peticion->entrada());
        Huella::deSesion('actualizado', 'documentos', $documento->id, ['campos' => self::CAMPOS_AUDITADOS]);

        return ApiResponse::ok(new DocumentoTransparenciaPanelResource($documento), 'Documento actualizado.');
    }

    public function destroy(Request $peticion, DocumentoTransparencia $documento): JsonResponse
    {
        Gate::authorize('delete', $documento);
        $datos = $peticion->validate(['motivo' => ['required', 'string', 'max:500']]);
        $documento = $this->servicio->retirar($documento, $datos['motivo'], $peticion->user()?->id);
        Huella::deSesion('retirado', 'documentos', $documento->id, ['campos' => ['retirado_en', 'motivo_retiro']]);

        return ApiResponse::ok(new DocumentoTransparenciaPanelResource($documento), 'Documento retirado.');
    }
}
