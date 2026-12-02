<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServidorPublicoResource;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Directorio público 1.5: solo la vista de lista blanca.
 *
 * @tags Servidores públicos
 */
final class ServidorPublicoController extends Controller
{
    public function index(Request $peticion): JsonResponse
    {
        $datos = $peticion->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'q' => ['sometimes', 'string', 'max:120'],
            'dependencia' => ['sometimes', 'string', 'max:200'],
        ]);
        $consulta = DB::table('per.v_servidor_publico')
            ->when(isset($datos['q']), fn ($q) => $q->where('nombres_apellidos', 'ilike', '%'.$datos['q'].'%'))
            ->when(isset($datos['dependencia']), fn ($q) => $q->where('dependencia', $datos['dependencia']))
            ->orderBy('nombres_apellidos');
        $pagina = $consulta->paginate((int) ($datos['per_page'] ?? 25));

        return ApiResponse::coleccion(ServidorPublicoResource::collection($pagina->getCollection()), $pagina);
    }

    public function show(string $uuid): JsonResponse
    {
        $fila = DB::table('per.v_servidor_publico')->where('uuid', $uuid)->first();
        if ($fila === null) {
            return ApiResponse::notFound('Servidor público no encontrado.');
        }
        $fila->contrato = DB::table('per.vinculacion_contrato as c')
            ->join('per.vinculacion as v', 'v.id', '=', 'c.vinculacion_id')
            ->join('per.persona as p', 'p.id', '=', 'v.persona_id')
            ->where('p.uuid', $uuid)
            ->whereNotNull('c.fecha_publicacion')
            ->whereNull('c.retirado_en')
            ->whereNull('v.retirado_en')
            ->orderByDesc('c.fecha_inicio')
            ->select(['c.objeto', 'c.valor_total', 'c.fecha_inicio', 'c.fecha_fin'])
            ->first();

        return ApiResponse::objeto(new ServidorPublicoResource($fila));
    }
}
