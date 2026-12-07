<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Cms;

use App\Contracts\Services\Cms\PaginaServiceInterface;
use App\Http\Controllers\Controller;
use App\Models\Cms\Idioma;
use App\Models\Cms\Pagina;
use App\Models\Cms\TipoPagina;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Catálogos del CMS que alimentan los formularios del panel.
 *
 * @tags Panel · CMS
 */
final class CmsCatalogoController extends Controller
{
    public function __construct(private readonly PaginaServiceInterface $paginas) {}

    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Pagina::class);
        $catalogos = $this->paginas->catalogos();

        return ApiResponse::ok([
            'tipos_pagina' => $catalogos['tipos_pagina']->map(static fn (TipoPagina $t): array => ['codigo' => $t->codigo, 'nombre' => $t->nombre])->values(),
            'idiomas' => $catalogos['idiomas']->map(static fn (Idioma $i): array => ['codigo' => $i->codigo, 'nombre' => $i->nombre])->values(),
        ]);
    }
}
