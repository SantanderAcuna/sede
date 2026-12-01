<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Departamento;
use App\Models\Entidad;
use App\Models\Municipio;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Alta y edición de una sede física desde el panel.
 */
final class GuardarSedeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'entidad_id' => ['required', 'integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! Entidad::query()->whereKey($value)->exists()) {
                    $fail('La entidad no existe.');
                }
            }],
            'nombre' => ['nullable', 'string', 'max:160'],
            'direccion' => ['required', 'string', 'max:240'],
            'departamento_id' => ['nullable', 'integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value !== null && ! Departamento::query()->whereKey($value)->exists()) {
                    $fail('El departamento no existe.');
                }
            }],
            'municipio_id' => ['nullable', 'integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value !== null && ! Municipio::query()->whereKey($value)->exists()) {
                    $fail('El municipio no existe.');
                }
            }],
            'corregimiento' => ['nullable', 'string', 'max:160'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'correo' => ['nullable', 'email', 'max:240'],
            'codigo_postal' => ['nullable', 'string', 'max:20'],
            'es_principal' => ['sometimes', 'boolean'],
            'horarios' => ['sometimes', 'array'],
            'horarios.*.dia_semana' => ['required', 'integer', 'between:1,7'],
            'horarios.*.hora_inicio' => ['required', 'date_format:H:i'],
            'horarios.*.hora_fin' => ['required', 'date_format:H:i'],
        ];
    }
}
