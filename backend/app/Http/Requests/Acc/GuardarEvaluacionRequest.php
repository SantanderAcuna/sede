<?php

declare(strict_types=1);

namespace App\Http\Requests\Acc;

use Illuminate\Foundation\Http\FormRequest;

/** Alta de una evaluación de accesibilidad. */
final class GuardarEvaluacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'criterio' => ['required', 'string', 'regex:/^CC\d{1,2}$/'],
            'url_evaluada' => ['required', 'string', 'max:1000', 'regex:#^(https?://\S+|/(?![/\\\\])\S*)$#i'],
            'cumple' => ['required', 'boolean'],
            'nivel_conformidad' => ['sometimes', 'nullable', 'string', 'in:A,AA,AAA,no_cumple'],
            'herramienta' => ['sometimes', 'nullable', 'string', 'max:60'],
            'hallazgo' => ['sometimes', 'nullable', 'string', 'max:4000'],
            'evidencia_documento_uuid' => ['sometimes', 'nullable', 'uuid'],
            'evaluado_en' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'criterio.regex' => 'Use el código del criterio, de CC1 a CC32.',
            'url_evaluada.regex' => 'Escriba una dirección completa (https://…) o una ruta del sitio que empiece por «/».',
            'evaluado_en.before_or_equal' => 'La fecha de la evaluación no puede ser futura.',
        ];
    }
}
