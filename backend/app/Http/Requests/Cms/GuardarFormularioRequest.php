<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

/** Alta (POST) y edición (PATCH) de un formulario del sitio. El método siempre es `POST` y la clave no cambia. */
final class GuardarFormularioRequest extends FormRequest
{
    /** Una ruta propia del sitio: empieza por una sola «/», sin otro dominio, `//host`, `/\host` ni espacios. */
    private const PATRON_DE_ACCION = '#^/(?![/\\\\])\S*$#';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $alta = $this->isMethod('POST');
        $obligatorio = $alta ? 'required' : 'sometimes';

        return [
            'clave' => $alta ? ['required', 'string', 'max:80', 'regex:/^[a-z][a-z0-9_-]*$/'] : ['prohibited'],
            'nombre' => [$obligatorio, 'string', 'max:200'],
            'accion' => [$obligatorio, 'string', 'max:500', 'regex:'.self::PATRON_DE_ACCION],
            'mensaje_exito' => [$obligatorio, 'string', 'max:500'],
            'mensaje_error' => [$obligatorio, 'string', 'max:500'],
            'activo' => ['sometimes', 'boolean'],
            'metodo' => ['prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'clave.regex' => 'La clave usa minúsculas, números, guion y guion bajo, y empieza por una letra.',
            'clave.prohibited' => 'La clave no se cambia una vez creado el formulario.',
            'accion.regex' => 'La acción debe ser una ruta propia del sitio que empiece por «/»; no se admiten otros dominios, «//» ni espacios.',
            'metodo.prohibited' => 'Los formularios se envían siempre por POST.',
        ];
    }
}
