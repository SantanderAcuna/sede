<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

/** Alta (POST) y edición (PATCH) de un menú del sitio. La ubicación solo se elige al crearlo. */
final class GuardarMenuCmsRequest extends FormRequest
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
            'clave' => [$obligatorio, 'string', 'max:80', 'regex:/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/'],
            'nombre' => [$obligatorio, 'string', 'max:150'],
            'ubicacion' => [$this->isMethod('POST') ? 'required' : 'prohibited', 'string', 'max:40'],
            'descripcion' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'maxima_profundidad' => ['sometimes', 'integer', 'between:1,5'],
            'es_visible' => ['sometimes', 'boolean'],
            'orden' => ['sometimes', 'integer', 'between:0,32000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'clave.regex' => 'Use minúsculas, números y guiones, por ejemplo «menu-principal».',
            'ubicacion.prohibited' => 'La ubicación de un menú no se cambia: cree otro menú.',
            'maxima_profundidad.between' => 'La profundidad va de 1 a 5 niveles.',
        ];
    }
}
