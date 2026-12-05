<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use App\DTOs\Cms\EntradaDeRuta;
use Illuminate\Foundation\Http\FormRequest;

/** Alta y edición de la ruta (slug por idioma) de una página. */
final class GuardarRutaPaginaRequest extends FormRequest
{
    private const PATRON_SLUG = '/^[a-z0-9]+(-[a-z0-9]+)*$/';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'idioma' => ['required', 'string', 'max:40'],
            'slug' => ['required', 'string', 'max:200', 'regex:'.self::PATRON_SLUG],
            'es_canonica' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['slug.regex' => 'El slug solo admite minúsculas, números y guiones, sin guiones al inicio ni al final.'];
    }

    public function entrada(): EntradaDeRuta
    {
        return new EntradaDeRuta(
            idiomaCodigo: (string) $this->validated('idioma'),
            slug: (string) $this->validated('slug'),
            esCanonica: $this->boolean('es_canonica'),
        );
    }
}
