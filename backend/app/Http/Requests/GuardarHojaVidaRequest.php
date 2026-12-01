<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

/** Alta y edición de una hoja de vida publicada (1.14). */
final class GuardarHojaVidaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'persona_id' => ['required', 'integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! DB::table('per.persona')->where('id', $value)->exists()) {
                    $fail('La persona no existe.');
                }
            }],
            'cargo_aspirado' => ['required', 'string', 'max:200'],
            'proceso' => ['nullable', 'string', 'max:250'],
            'documento_url' => ['nullable', 'url', 'max:2048'],
            'correo_comentarios' => ['required', 'email', 'max:254'],
            'fecha_publicacion' => ['nullable', 'date'],
            'publicar' => ['sometimes', 'boolean'],
        ];
    }
}
