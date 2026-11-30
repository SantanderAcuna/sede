<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Dependencia;
use App\Models\Sede;
use App\Models\TipoContacto;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Alta y edición de un contacto desde el panel.
 */
final class GuardarContactoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'tipo_contacto_id' => ['required', 'integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! TipoContacto::query()->whereKey($value)->exists()) {
                    $fail('El tipo de contacto no existe.');
                }
            }],
            'valor' => ['required', 'string', 'max:240'],
            'prefijo_pais' => ['nullable', 'string', 'max:6'],
            'canal' => ['nullable', 'string', 'max:40'],
            'sede_id' => ['nullable', 'integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value !== null && ! Sede::query()->whereKey($value)->exists()) {
                    $fail('La sede no existe.');
                }
            }],
            'dependencia_id' => ['nullable', 'integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value !== null && ! Dependencia::query()->whereKey($value)->exists()) {
                    $fail('La dependencia no existe.');
                }
            }],
        ];
    }
}
