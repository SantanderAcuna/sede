<?php

declare(strict_types=1);

namespace App\Http\Requests\Acc;

use Illuminate\Foundation\Http\FormRequest;

/** Retiro de una evaluación o de un certificado: siempre lleva su motivo. */
final class RetirarRegistroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return ['motivo' => ['required', 'string', 'min:5', 'max:1000']];
    }
}
