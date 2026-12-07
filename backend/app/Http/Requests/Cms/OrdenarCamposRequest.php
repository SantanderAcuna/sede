<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

/** El orden nuevo de los campos de un formulario: la lista completa de sus ids. */
final class OrdenarCamposRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return ['campos' => ['required', 'array'], 'campos.*' => ['integer']];
    }
}
