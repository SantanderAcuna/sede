<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\MenuRepositoryInterface;
use App\Contracts\Repositories\TransparenciaRepositoryInterface;
use App\Models\Menu;
use Illuminate\Database\Eloquent\Collection;

/**
 * Implementación Eloquent de las subsecciones de transparencia.
 *
 * Reutiliza el repositorio de menú, que ya aplica las reglas de publicación (`sitio`, activo,
 * no retirado, visible) y carga los hijos. Aquí solo se selecciona la raíz de transparencia.
 */
final class TransparenciaRepository implements TransparenciaRepositoryInterface
{
    public function __construct(private readonly MenuRepositoryInterface $menus) {}

    /**
     * @return Collection<int, Menu>
     */
    public function subsecciones(): Collection
    {
        $raiz = $this->menus->getVisibleTree(null, 'lateral')
            ->firstWhere('slug', 'transparencia-indice');

        if ($raiz === null) {
            /** @var Collection<int, Menu> $vacia */
            $vacia = new Collection();

            return $vacia;
        }

        return $raiz->hijos;
    }
}
