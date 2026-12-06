<?php

declare(strict_types=1);

namespace App\Support\Cms;

use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

/**
 * Convierte una regla que la base de datos rechazó en un error de validación (422) con un mensaje claro.
 *
 * Las reglas del CMS (árbol sin ciclos, portada única, rutas únicas, transiciones del flujo) viven en la base de datos
 * y se prueban allí. Aquí solo se traduce el rechazo para quien edita: sin esto llegaría un error 500 con el texto
 * crudo de PostgreSQL. Lo que no se reconoce se vuelve a lanzar, para no ocultar un fallo real.
 */
final class TraductorDeErroresDeBase
{
    private const VIOLACION_DE_UNICIDAD = '23505';

    private const VIOLACION_DE_REGLA = '23514';

    /**
     * @param  array<string, array{campo: string, mensaje: string}>  $reglas  Texto que identifica la regla en el error de la base → campo y mensaje.
     *
     * @throws ValidationException Si el error corresponde a una de las reglas dadas.
     * @throws QueryException Si no corresponde a ninguna.
     */
    public static function aValidacion(QueryException $error, array $reglas): never
    {
        $codigo = (string) ($error->errorInfo[0] ?? '');

        if ($codigo === self::VIOLACION_DE_UNICIDAD || $codigo === self::VIOLACION_DE_REGLA) {
            foreach ($reglas as $huella => $detalle) {
                if (str_contains($error->getMessage(), $huella)) {
                    throw ValidationException::withMessages([$detalle['campo'] => [$detalle['mensaje']]]);
                }
            }
        }

        throw $error;
    }
}
