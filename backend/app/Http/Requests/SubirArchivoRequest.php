<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Rules\TipoDeArchivoPermitido;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validación para subir un archivo.
 *
 * El tamaño máximo es 20 MB y coincide con `upload_max_filesize` de PHP
 * (`docker/app/php.ini`); `post_max_size` y `client_max_body_size` de nginx son
 * de 25 MB para dejar sitio al resto del formulario. Con los tres alineados, un
 * archivo de 21 MB llega a esta validación y recibe un 422 con mensaje, en vez de
 * un 413 opaco del servidor (H-13).
 *
 * Los tipos aceptados salen de `TiposDeArchivo` y los juzga `TipoDeArchivoPermitido`; SVG queda fuera a propósito: puede llevar `<script>`.
 */
final class SubirArchivoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la autorización va por Policy
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'archivo' => ['required', 'file', 'max:20480', new TipoDeArchivoPermitido],
            'collection' => ['required', 'string', 'max:64'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'archivo.max' => 'El archivo supera el tamaño máximo permitido (20 MB).',
            'archivo.uploaded' => 'El archivo no se pudo subir: supera el tamaño máximo permitido (20 MB).',
        ];
    }
}
