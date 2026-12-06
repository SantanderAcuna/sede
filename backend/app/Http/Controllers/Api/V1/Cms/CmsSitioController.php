<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Cms;

use App\Contracts\Services\Cms\SitioServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Resources\Cms\SitioResource;
use App\Models\Cms\Pagina;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Sitios del CMS: el principal y los micrositios de las dependencias.
 *
 * @tags Panel · CMS
 */
final class CmsSitioController extends Controller
{
    public function __construct(private readonly SitioServiceInterface $sitios) {}

    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Pagina::class);

        return ApiResponse::ok(SitioResource::collection($this->sitios->listar()));
    }
}
