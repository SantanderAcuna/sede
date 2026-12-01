<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\HojaVidaPublicaResource;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Hojas de vida de aspirantes publicadas (1.14).
 *
 * @tags Servidores públicos
 */
final class HojaVidaPublicaController extends Controller
{
    public function index(Request $peticion): JsonResponse
    {
        $datos = $peticion->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);
        $pagina = DB::table('per.v_hoja_vida_publica')->orderByDesc('fecha_publicacion')->paginate((int) ($datos['per_page'] ?? 25));

        return ApiResponse::coleccion(HojaVidaPublicaResource::collection($pagina->getCollection()), $pagina);
    }
}
