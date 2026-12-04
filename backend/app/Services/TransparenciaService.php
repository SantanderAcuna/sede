<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\TransparenciaRepositoryInterface;
use App\Contracts\Services\BusquedaServiceInterface;
use App\Contracts\Services\TransparenciaServiceInterface;
use App\DTOs\Busqueda\ResultadoBusqueda;
use App\Models\Menu;
use App\Support\Transparencia\Subsecciones;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Casos de uso de transparencia.
 *
 * La lista de subsecciones sale del menú administrado; la búsqueda reutiliza el índice de
 * trámites y políticas. Solo `tramites` tiene contenido indexado dentro de una sección: las demás
 * devuelven una página vacía, no resultados inventados.
 */
final class TransparenciaService implements TransparenciaServiceInterface
{
    public function __construct(
        private readonly TransparenciaRepositoryInterface $repositorio,
        private readonly BusquedaServiceInterface $busqueda,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function subsecciones(): array
    {
        /** @var list<array<string, mixed>> $items */
        $items = $this->repositorio->subsecciones()
            ->map(static fn (Menu $menu): ?array => Subsecciones::desdeMenu($menu))
            ->filter()
            ->values()
            ->all();

        return $items;
    }

    /**
     * @return LengthAwarePaginator<int, ResultadoBusqueda>
     */
    public function buscar(string $texto, ?string $subseccion, int $pagina, int $porPagina): LengthAwarePaginator
    {
        if ($subseccion !== null && $subseccion !== 'tramites') {
            /** @var LengthAwarePaginator<int, ResultadoBusqueda> $vacia */
            $vacia = new LengthAwarePaginator(
                [],
                0,
                $porPagina,
                $pagina,
                ['path' => LengthAwarePaginator::resolveCurrentPath()],
            );

            return $vacia;
        }

        return $this->busqueda->buscar(
            $texto,
            $subseccion === 'tramites' ? 'tramite' : null,
            $pagina,
            $porPagina,
        );
    }
}
