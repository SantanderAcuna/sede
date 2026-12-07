<?php

declare(strict_types=1);

namespace App\Contracts\Services\Cms;

use App\DTOs\Cms\EntradaDeRuta;
use App\Models\Cms\Pagina;
use App\Models\Cms\PaginaRuta;
use Illuminate\Validation\ValidationException;

/** Casos de uso de las rutas (slugs por idioma) de una página. */
interface RutaPaginaServiceInterface
{
    /**
     * Agrega una ruta a la página. La primera de un idioma es siempre canónica.
     *
     * @param  int|null  $usuarioId  Quien la crea.
     *
     * @throws ValidationException Si el idioma no está activo o el slug ya lo usa otra página.
     */
    public function crear(Pagina $pagina, EntradaDeRuta $entrada, ?int $usuarioId): PaginaRuta;

    /**
     * Cambia el slug o la condición de canónica; al marcarla canónica deja de serlo la anterior.
     *
     * @param  int|null  $usuarioId  Quien edita.
     *
     * @throws ValidationException Si el slug ya lo usa otra página.
     */
    public function actualizar(PaginaRuta $ruta, EntradaDeRuta $entrada, ?int $usuarioId): PaginaRuta;

    /**
     * Elimina una ruta que no sea la canónica.
     *
     * @throws ValidationException Si la ruta es la canónica de su página e idioma.
     */
    public function eliminar(PaginaRuta $ruta): void;
}
