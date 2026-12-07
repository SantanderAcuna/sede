<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServidorPublicoResource;
use App\Models\FileMedia;
use App\Support\Api\ApiResponse;
use App\Support\Api\RespuestaDeImagen;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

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
            'dependencia_uuid' => ['sometimes', 'uuid'],
            'tipo' => ['sometimes', 'string', 'max:120'],
        ]);
        $consulta = DB::table('per.v_servidor_publico')
            ->when(isset($datos['q']), fn ($q) => $q->where('nombres_apellidos', 'ilike', '%'.$datos['q'].'%'))
            ->when(isset($datos['dependencia_uuid']), fn ($q) => $q->where('dependencia_uuid', $datos['dependencia_uuid']))
            ->when(isset($datos['tipo']), fn ($q) => $q->where('tipo_vinculacion', $datos['tipo']))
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
        $lugar = DB::table('per.persona as p')
            ->leftJoin('ref.paises as pa', 'pa.id', '=', 'p.pais_nacimiento_id')
            ->leftJoin('ref.departamentos as d', 'd.id', '=', 'p.departamento_nacimiento_id')
            ->where('p.uuid', $uuid)
            ->select(['p.ciudad_nacimiento', 'd.nombre as departamento_nacimiento', 'pa.nombre as pais_nacimiento'])
            ->first();
        $fila->ciudad_nacimiento = $lugar?->ciudad_nacimiento;
        $fila->departamento_nacimiento = $lugar?->departamento_nacimiento;
        $fila->pais_nacimiento = $lugar?->pais_nacimiento;
        $fila->formaciones = DB::table('per.formacion_academica as f')
            ->join('per.persona as p', 'p.id', '=', 'f.persona_id')
            ->join('ref.niveles_educativos as n', 'n.id', '=', 'f.nivel_educativo_id')
            ->where('p.uuid', $uuid)
            ->whereNotNull('f.fecha_publicacion')
            ->whereNull('f.retirado_en')
            ->orderByDesc('f.anio')
            ->select(['n.nombre as nivel', 'f.titulo', 'f.institucion', 'f.anio'])
            ->get()->map(static fn (object $f): array => (array) $f)->all();
        $fila->experiencias = DB::table('per.experiencia_laboral as e')
            ->join('per.persona as p', 'p.id', '=', 'e.persona_id')
            ->where('p.uuid', $uuid)
            ->whereNotNull('e.fecha_publicacion')
            ->whereNull('e.retirado_en')
            ->orderByDesc('e.desde')
            ->select(['e.entidad', 'e.cargo', 'e.desde', 'e.hasta'])
            ->get()->map(static fn (object $e): array => (array) $e)->all();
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

    /**
     * Foto de un servidor publicado, con una dirección estable; 404 si no está publicado o no tiene.
     *
     * @param  string  $uuid  Servidor de la vista pública; uno retirado o sin publicar no aparece en ella.
     */
    public function foto(string $uuid): Response
    {
        $fotoUuid = DB::table('per.v_servidor_publico')->where('uuid', $uuid)->value('foto_uuid');
        $imagen = $fotoUuid === null ? null : FileMedia::query()->where('uuid', $fotoUuid)->first();
        abort_if($imagen === null, 404);

        return RespuestaDeImagen::desde($imagen, 'public, max-age=300');
    }
}
