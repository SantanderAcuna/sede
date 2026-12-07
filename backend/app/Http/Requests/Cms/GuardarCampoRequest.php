<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

/** Alta (POST) y edición (PATCH) de un campo de un formulario, con las opciones de una selección. */
final class GuardarCampoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $obligatorio = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'tipo' => [$obligatorio, 'string', 'max:40'],
            'nombre' => [$obligatorio, 'string', 'max:80', 'regex:/^[a-z][a-z0-9_]*$/'],
            'etiqueta' => [$obligatorio, 'string', 'max:200'],
            'ayuda' => ['sometimes', 'nullable', 'string', 'max:500'],
            'requerido' => ['sometimes', 'boolean'],
            'patron_validacion' => ['sometimes', 'nullable', 'string', 'max:200'],
            'mensaje_error' => ['sometimes', 'nullable', 'string', 'max:300'],
            'valor_defecto' => ['sometimes', 'nullable', 'string', 'max:500'],
            'opciones' => ['sometimes', 'array', 'max:100'],
            'opciones.*.valor' => ['required', 'string', 'max:200'],
            'opciones.*.etiqueta' => ['required', 'string', 'max:200'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nombre.regex' => 'El nombre técnico usa minúsculas, números y guion bajo, y empieza por una letra.',
            'patron_validacion.max' => 'El patrón no puede pasar de 200 caracteres.',
            'opciones.*.valor.required' => 'Cada opción necesita su valor.',
            'opciones.*.etiqueta.required' => 'Cada opción necesita su texto.',
        ];
    }
}
