<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Retiro lógico del contrato de un servidor: no se borra, deja de publicarse y queda el motivo.
 *
 * El motivo es obligatorio (decisión de José, 2026-12-02): hasta que jurídica responda sobre la
 * retención documental (Ley 594/2000), todo retiro debe poder explicarse después.
 */
final class RetirarContratoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'motivo_retiro' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }
}
