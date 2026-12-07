<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

/** Nuevo orden de los bloques de una región de una versión. */
final class OrdenarBloquesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'region' => ['required', 'string', 'max:40'],
            'bloques' => ['required', 'array', 'max:500'],
            'bloques.*' => ['required', 'uuid'],
        ];
    }

    /**
     * @return list<string> Uuid de los bloques, en el orden pedido.
     */
    public function uuids(): array
    {
        return array_values(array_map('strval', (array) $this->validated('bloques')));
    }
}
