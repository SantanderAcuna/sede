<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

/** Retiro de un medio de la mediateca: el motivo es obligatorio, queda en la ficha y en la auditoría. */
final class RetirarMedioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return ['motivo_retiro' => ['required', 'string', 'min:3', 'max:500']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'motivo_retiro.required' => 'Escribe por qué se retira el medio.',
            'motivo_retiro.min' => 'El motivo debe tener al menos 3 caracteres.',
        ];
    }
}
