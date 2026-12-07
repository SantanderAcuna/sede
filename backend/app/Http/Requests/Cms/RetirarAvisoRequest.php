<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

/** Retiro de un aviso del sitio: el motivo es obligatorio para que quede constancia. */
final class RetirarAvisoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return ['motivo' => ['required', 'string', 'max:500']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['motivo.required' => 'Escriba el motivo del retiro.'];
    }
}
