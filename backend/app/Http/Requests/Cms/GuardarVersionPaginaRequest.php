<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

/** Alta (POST) y edición (PATCH) de una versión de página en borrador. */
final class GuardarVersionPaginaRequest extends FormRequest
{
    private const ROBOTS = ['index,follow', 'noindex,follow', 'index,nofollow', 'noindex,nofollow'];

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
            'copiar_de' => $alta ? ['sometimes', 'nullable', 'uuid'] : ['prohibited'],
            'idioma' => $alta ? ['required', 'string', 'max:40'] : ['prohibited'],
            'titulo' => [$obligatorio, 'string', 'max:250'],
            'resumen' => ['sometimes', 'nullable', 'string', 'max:500'],
            'seo_titulo' => ['sometimes', 'nullable', 'string', 'max:200'],
            'seo_descripcion' => ['sometimes', 'nullable', 'string', 'max:320'],
            'seo_canonical' => ['sometimes', 'nullable', 'url', 'max:500'],
            'seo_robots' => ['sometimes', 'string', 'in:'.implode(',', self::ROBOTS)],
            'motivo_cambio' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['copiar_de.prohibited' => 'Los bloques solo se copian al abrir la versión.', 'idioma.prohibited' => 'El idioma de una versión no se cambia: abre otra versión en el idioma que necesites.'];
    }
}
