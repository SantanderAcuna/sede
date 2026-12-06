<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

/** Rol editorial que se otorga a un usuario sobre una sección. */
final class OtorgarRolEditorialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'pagina_uuid' => ['required', 'uuid'],
            'rol' => ['required', 'string', 'max:40'],
        ];
    }
}
