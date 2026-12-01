<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Repositories\MenuRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Entradas publicadas para el sitemap XML y el mapa del sitio.
 *
 * La fuente es el menú del sitio (`public.menus`): un ítem activo, no retirado y
 * con `en_sitemap`/`en_mapa_sitio` produce una entrada. El sitio conserva su
 * respaldo estático si esta API no responde.
 *
 * @tags Identidad
 */
final class SitemapController extends Controller
{
    public function __construct(private readonly MenuRepositoryInterface $menus) {}

    /**
     * @operationId obtenerSitemap
     */
    public function index(): JsonResponse
    {
        $entradas = $this->menus->getSitemap()
            ->filter(static fn ($item): bool => $item->ruta !== null && $item->ruta !== '')
            ->map(static fn ($item): array => [
                'ruta' => (string) $item->ruta,
                'etiqueta' => (string) $item->etiqueta,
                'en_sitemap' => (bool) $item->en_sitemap,
                'en_mapa_sitio' => (bool) $item->en_mapa_sitio,
                'actualizado_en' => $item->updated_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return ApiResponse::ok($entradas);
    }
}
