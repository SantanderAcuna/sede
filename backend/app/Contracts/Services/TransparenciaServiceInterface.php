<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\DTOs\Busqueda\ResultadoBusqueda;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Los casos de uso de transparencia.
 *
 * `subsecciones` traduce el menú al contrato; `buscar` reutiliza el servicio de búsqueda y decide
 * qué secciones tienen contenido indexado. La capa HTTP no conoce esas reglas.
 */
interface TransparenciaServiceInterface
{
    /**
     * Las diez subsecciones del contrato, en orden.
     *
     * @return list<array<string, mixed>>
     */
    public function subsecciones(): array;

    /**
     * Una página de documentos de transparencia.
     *
     * @return LengthAwarePaginator<int, ResultadoBusqueda>
     */
    public function buscar(string $texto, ?string $subseccion, int $pagina, int $porPagina): LengthAwarePaginator;
}
