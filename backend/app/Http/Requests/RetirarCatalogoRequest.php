<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Retiro lógico de un registro de catálogo (no borra: marca `retirado_en`).
 */
final class RetirarCatalogoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'motivo_retiro' => ['nullable', 'string', 'max:500'],
        ];
    }
}
