<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * La imagen de una ficha (logo o foto de dependencia, organigrama de procedimientos, foto de servidor).
 *
 * Solo PNG, JPG y WebP, hasta 5 MB y sin SVG, que puede llevar scripts. El archivo se guarda tal cual
 * en la mediateca: no se decodifica en el servidor.
 */
final class SubirImagenFichaRequest extends FormRequest
{
    /** Tamaño máximo en kilobytes. */
    public const MAXIMO_KB = 5120;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'imagen' => ['required', 'file', 'max:'.self::MAXIMO_KB, 'mimes:png,jpg,jpeg,webp'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'imagen.required' => 'Seleccione una imagen.',
            'imagen.mimes' => 'La imagen debe ser PNG, JPG o WebP.',
            'imagen.max' => 'La imagen no puede pesar más de 5 MB.',
        ];
    }
}
