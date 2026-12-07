<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Entidad;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Alta y edición de una entidad (la raíz o un ente adscrito) desde el panel.
 *
 * La jerarquía es de dos niveles: la raíz no tiene padre y los entes adscritos
 * cuelgan de ella. La raíz es única; el índice único parcial de la base lo
 * vuelve a impedir aunque dos peticiones lleguen a la vez.
 */
final class GuardarEntidadPanelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $actual = $this->route('entidad');
        $idActual = $actual instanceof Entidad ? $actual->id : null;

        return [
            'nombre' => ['required', 'string', 'max:160'],
            'sigla' => ['nullable', 'string', 'max:40'],
            'nit' => ['nullable', 'string', 'max:40'],
            'mision' => ['nullable', 'string'],
            'vision' => ['nullable', 'string'],
            'entidad_padre_id' => ['sometimes', function (string $attribute, mixed $value, \Closure $fail) use ($idActual): void {
                if ($value !== null && $value !== '' && ! is_numeric($value)) {
                    $fail('La entidad padre debe ser un identificador numérico.');

                    return;
                }

                $valor = ($value === null || $value === '') ? null : (int) $value;

                if ($valor === null) {
                    $otraRaiz = Entidad::query()->whereNull('entidad_padre_id')->when($idActual !== null, fn ($q) => $q->whereKeyNot($idActual))->exists();
                    if ($otraRaiz) {
                        $fail('Ya existe la entidad raíz; los demás registros deben colgar de ella.');
                    }

                    return;
                }

                if ($idActual !== null && $valor === $idActual) {
                    $fail('Una entidad no puede ser su propia entidad padre.');

                    return;
                }

                $padre = Entidad::query()->whereKey($valor)->first();
                if ($padre === null) {
                    $fail('La entidad padre no existe.');

                    return;
                }

                if ($padre->entidad_padre_id !== null) {
                    $fail('La jerarquía es de dos niveles: el padre debe ser la entidad raíz.');
                }
            }],
        ];
    }
}
