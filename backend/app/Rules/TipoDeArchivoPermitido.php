<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\Archivos\FormatoAbierto;
use App\Support\Archivos\TiposDeArchivo;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * El archivo es de un tipo permitido, juzgado por su contenido y no solo por su nombre.
 *
 * Sustituye a `mimes:` de Laravel, que no reconoce un CSV (el detector lo ve como texto plano). Un archivo que declara ser
 * CSV, JSON o XML y no lo es se rechaza con el motivo concreto.
 */
final class TipoDeArchivoPermitido implements ValidationRule
{
    /**
     * {@inheritDoc}
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        if (TiposDeArchivo::nombreConExtensionPermitida($value) && TiposDeArchivo::extensionSegura($value) !== null) {
            return;
        }

        $abierto = FormatoAbierto::declarada($value);
        $problema = $abierto === null ? null : FormatoAbierto::problema($abierto, (string) $value->getContent());

        $fail($problema ?? TiposDeArchivo::mensajeDeTipoNoPermitido());
    }
}
