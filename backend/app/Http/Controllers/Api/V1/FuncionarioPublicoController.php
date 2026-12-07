<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListarFuncionariosRequest;
use App\Http\Resources\FuncionarioPublicoResource;
use App\Services\DirectorioDeFuncionarios;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Directorio público de funcionarios: el Alcalde, los secretarios, los directivos y los servidores
 * publicados, con filtros por perfil, dependencia, cargo o nombre y por si dirigen su dependencia.
 */
final class FuncionarioPublicoController extends Controller
{
    private const POR_PAGINA = 50;

    public function __construct(private readonly DirectorioDeFuncionarios $directorio) {}

    /**
     * Lista los funcionarios que cumplen los filtros, paginados.
     */
    public function index(ListarFuncionariosRequest $peticion): JsonResponse
    {
        $filas = $this->directorio->listar($peticion->filtros());
        $porPagina = (int) $peticion->query('per_page', self::POR_PAGINA);
        $pagina = new LengthAwarePaginator(
            $filas->forPage((int) $peticion->query('page', 1), $porPagina)->values(),
            $filas->count(),
            $porPagina,
            (int) $peticion->query('page', 1),
            ['path' => $peticion->url(), 'query' => $peticion->query()],
        );

        return ApiResponse::coleccion(FuncionarioPublicoResource::collection($pagina->getCollection()), $pagina);
    }
}
