<?php

declare(strict_types=1);

namespace App\Http\Requests\Acc;

use Illuminate\Foundation\Http\FormRequest;

/** Alta (POST) y edición (PATCH) del borrador de un certificado de accesibilidad. */
final class GuardarCertificadoRequest extends FormRequest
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
            'emisor_nombre' => [$obligatorio, 'string', 'max:200'],
            'emisor_cargo' => [$obligatorio, 'string', 'max:200'],
            'fecha_emision' => [$obligatorio, 'date', 'before_or_equal:today'],
            'vigencia_hasta' => ['sometimes', 'nullable', 'date', 'after_or_equal:fecha_emision'],
            'nivel_wcag' => [$obligatorio, 'string', 'in:A,AA,AAA'],
            'url_certificado' => [$obligatorio, 'string', 'max:1000', 'regex:#^(https?://\S+|/(?!/)\S*)$#i'],
            'porcentaje_cumplimiento' => ['sometimes', 'nullable', 'numeric', 'between:0,100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'fecha_emision.before_or_equal' => 'La fecha de emisión no puede ser futura.',
            'vigencia_hasta.after_or_equal' => 'La vigencia no puede ser anterior a la emisión.',
            'url_certificado.regex' => 'Escriba una dirección completa (https://…) o una ruta del sitio que empiece por «/».',
        ];
    }
}
