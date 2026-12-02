<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Contrato de prestación de servicios de una vinculación (RF-F3-06). */
final class GuardarContratoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'objeto' => ['required', 'string', 'max:2000'],
            'valor_total' => ['nullable', 'numeric', 'min:0'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'publicar' => ['sometimes', 'boolean'],
        ];
    }
}
