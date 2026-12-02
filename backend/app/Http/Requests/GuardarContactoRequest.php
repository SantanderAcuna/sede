<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Dependencia;
use App\Models\Sede;
use App\Models\TipoContacto;
use App\Support\Tramites\ContactoPublicable;
use Closure;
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

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'tipo_contacto_id' => ['required', 'integer', function (string $attribute, mixed $value, Closure $fail): void {
                $codigo = TipoContacto::query()->whereKey($value)->value('codigo');
                if ($codigo === null) {
                    $fail('El tipo de contacto no existe.');
                } elseif (in_array($codigo, ContactoPublicable::TIPOS_NO_PUBLICABLES, true)) {
                    $fail('Este tipo corresponde a un número personal y no se publica.');
                }
            }],
            'valor' => ['required', 'string', 'max:240', $this->valorSegunSuTipo()],
            'prefijo_pais' => ['nullable', 'string', 'max:6'],
            'canal' => ['nullable', 'string', 'max:40'],
            'sede_id' => ['nullable', 'integer', function (string $attribute, mixed $value, Closure $fail): void {
                if ($value !== null && ! Sede::query()->whereKey($value)->exists()) {
                    $fail('La sede no existe.');
                }
            }],
            'dependencia_id' => ['nullable', 'integer', function (string $attribute, mixed $value, Closure $fail): void {
                if ($value !== null && ! Dependencia::query()->whereKey($value)->exists()) {
                    $fail('La dependencia no existe.');
                }
            }],
        ];
    }

    /**
     * Un teléfono debe ser institucional (no un móvil) y un correo debe serlo.
     */
    private function valorSegunSuTipo(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $codigo = TipoContacto::query()->whereKey($this->input('tipo_contacto_id'))->value('codigo');
            $texto = is_string($value) ? $value : '';

            if ($codigo === 'telefono' && ! ContactoPublicable::esInstitucional($texto)) {
                $fail('Escriba un teléfono fijo institucional; los móviles no se publican.');
            } elseif ($codigo === 'correo' && ContactoPublicable::correo($texto) === null) {
                $fail('El correo no es válido.');
            }
        };
    }
}
