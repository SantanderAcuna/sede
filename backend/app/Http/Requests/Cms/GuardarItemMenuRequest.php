<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use App\Services\Cms\MenuCmsService;
use Illuminate\Foundation\Http\FormRequest;

/** Alta (POST) y edición (PATCH) de un ítem de menú. */
final class GuardarItemMenuRequest extends FormRequest
{
    /** Dirección completa, ruta del propio sitio (con ancla opcional), ancla de la misma página o la marca de agrupador. */
    private const PATRON_DE_DESTINO = '#^(https?://\S+|/(?!/)\S*|\#\S*)$#i';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $alta = $this->isMethod('POST');

        return [
            'etiqueta' => [$alta ? 'required' : 'sometimes', 'string', 'max:200'],
            'pagina_uuid' => ['sometimes', 'nullable', 'uuid'],
            'url_externa' => ['sometimes', 'nullable', 'string', 'max:1000', 'regex:'.self::PATRON_DE_DESTINO],
            'padre_uuid' => ['sometimes', 'nullable', 'uuid'],
            'orden' => ['sometimes', 'integer', 'between:0,32000'],
            'icono' => ['sometimes', 'nullable', 'string', 'max:80'],
            'target' => ['sometimes', 'in:_self,_blank'],
            'rel' => ['sometimes', 'nullable', 'string', 'max:60'],
            'es_visible' => ['sometimes', 'boolean'],
            'vigente_desde' => ['sometimes', 'nullable', 'date'],
            'vigente_hasta' => ['sometimes', 'nullable', 'date', 'after_or_equal:vigente_desde'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'url_externa.regex' => 'Escriba una dirección completa (https://…), una ruta del sitio que empiece por «/» o «'.MenuCmsService::DESTINO_AGRUPADOR.'» si el ítem solo agrupa.',
            'vigente_hasta.after_or_equal' => 'La vigencia final no puede ser anterior a la inicial.',
        ];
    }
}
