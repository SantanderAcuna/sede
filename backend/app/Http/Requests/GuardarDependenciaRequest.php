<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Dependencia;
use App\Models\Entidad;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Alta y edición de una dependencia desde el panel (PATCH para actualizar).
 */
final class GuardarDependenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:160'],
            'codigo' => ['nullable', 'string', 'max:40'],
            'entidad_id' => ['required', 'integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! Entidad::query()->whereKey($value)->exists()) {
                    $fail('La entidad no existe.');
                }
            }],
            'dependencia_padre_id' => ['nullable', 'integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value !== null && ! Dependencia::query()->whereKey($value)->exists()) {
                    $fail('La dependencia padre no existe.');
                }
            }],
            'nivel_jerarquia' => ['required', 'integer', 'min:1', 'max:5'],
            'extension' => ['nullable', 'string', 'max:20'],
            'correo' => ['nullable', 'email', 'max:240'],
            'funciones' => ['nullable', 'string'],
            'responsable_nombre' => ['nullable', 'string', 'max:200'],
            'responsable_cargo' => ['nullable', 'string', 'max:200'],
            'orden' => ['required', 'integer', 'min:0', 'max:65535'],
        ];
    }
}
