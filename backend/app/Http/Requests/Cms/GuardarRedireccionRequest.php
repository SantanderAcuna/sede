<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

/** Alta (POST) y edición (PATCH) de una redirección del sitio. */
final class GuardarRedireccionRequest extends FormRequest
{
    /** Una ruta del propio sitio: empieza por una sola «/», sin espacios, sin consulta ni ancla. */
    private const PATRON_DE_ORIGEN = '#^/(?!/)[^\s?\#]*$#';

    /** Una ruta del sitio (una sola «/» al inicio) o una dirección completa https/http. */
    private const PATRON_DE_DESTINO = '#^(https?://\S+|/(?!/)\S*)$#i';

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
            'origen' => [$obligatorio, 'string', 'max:1000', 'regex:'.self::PATRON_DE_ORIGEN],
            'destino' => ['sometimes', 'nullable', 'string', 'max:1000', 'regex:'.self::PATRON_DE_DESTINO],
            'es_activa' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'origen.regex' => 'El origen debe ser una ruta del sitio que empiece por «/», sin espacios, «?» ni «#».',
            'destino.regex' => 'Escriba una ruta del sitio que empiece por «/» o una dirección completa (https://…).',
        ];
    }
}
