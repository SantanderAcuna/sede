<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use App\Rules\TipoDeArchivoPermitido;
use Illuminate\Foundation\Http\FormRequest;

/** Alta (POST, con el archivo) y edición (PATCH, solo la ficha) de un medio de la mediateca. */
final class GuardarMedioRequest extends FormRequest
{
    private const MAXIMO_KB = 20480;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $alta = $this->isMethod('POST');

        return [
            'archivo' => $alta ? ['required', 'file', 'max:'.self::MAXIMO_KB, new TipoDeArchivoPermitido] : ['prohibited'],
            'nombre' => ['sometimes', 'nullable', 'string', 'max:250'],
            'alt_defecto' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'es_decorativo' => ['sometimes', 'boolean'],
            'credito' => ['sometimes', 'nullable', 'string', 'max:300'],
            'licencia' => ['sometimes', 'nullable', 'string', 'max:120'],
            'idioma' => ['sometimes', 'nullable', 'string', 'max:40'],
            'es_publico' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'archivo.max' => 'El archivo supera el tamaño máximo permitido (20 MB).',
            'archivo.prohibited' => 'El archivo de un medio no se reemplaza: sube uno nuevo y elimina el anterior.',
        ];
    }
}
