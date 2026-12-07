<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\TipoDependencia;
use App\Models\Dependencia;
use App\Models\Entidad;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de una dependencia desde el panel (PATCH para actualizar).
 */
final class GuardarDependenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:160', $this->nombreUnicoBajoSuPadre()],
            'codigo' => ['nullable', 'string', 'max:40'],
            'entidad_id' => ['required', 'integer', function (string $attribute, mixed $value, Closure $fail): void {
                if (! Entidad::query()->whereKey($value)->exists()) {
                    $fail('La entidad no existe.');
                }
            }],
            'dependencia_padre_id' => ['nullable', 'integer', $this->padreValido()],
            // Lo calcula el servidor a partir del padre; si llega, se descarta.
            'nivel_jerarquia' => ['exclude'],
            'extension' => ['nullable', 'string', 'max:20'],
            'correo' => ['nullable', 'email', 'max:240'],
            'funciones' => ['nullable', 'string'],
            'responsable_nombre' => ['nullable', 'string', 'max:200'],
            'responsable_cargo' => ['nullable', 'string', 'max:200'],
            'orden' => ['required', 'integer', 'min:0', 'max:65535'],
            'tipo' => ['nullable', Rule::enum(TipoDependencia::class)],
            'mision' => ['nullable', 'string', 'max:10000'],
            'vision' => ['nullable', 'string', 'max:10000'],
            'organigrama_descripcion' => ['nullable', 'string', 'max:5000'],
            'fuente_url' => ['nullable', 'url:https', 'max:500'],
            'secciones' => ['nullable', 'array', 'max:30'],
            'secciones.*.titulo' => ['required', 'string', 'max:200'],
            'secciones.*.parrafos' => ['present', 'array', 'max:100'],
            'secciones.*.parrafos.*' => ['string', 'max:5000'],
            'responsable_perfil' => ['nullable', 'array:formacion,experiencia,resumen'],
            'responsable_perfil.formacion' => ['nullable', 'array', 'max:50'],
            'responsable_perfil.experiencia' => ['nullable', 'array', 'max:50'],
            'responsable_perfil.resumen' => ['nullable', 'array', 'max:50'],
            'responsable_perfil.*.*' => ['string', 'max:5000'],
        ];
    }

    /**
     * El nombre no se repite entre las dependencias activas de la misma entidad y el mismo padre.
     *
     * Es la misma regla que el índice `dependencia_nombre_unico_por_padre`: aquí se valida para
     * responder 422 con el campo señalado en lugar de dejar que la base falle con un 500. Al editar,
     * la propia dependencia no cuenta.
     */
    private function nombreUnicoBajoSuPadre(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $padreId = $this->input('dependencia_padre_id');
            $actual = $this->route('dependencia');
            $actualId = $actual instanceof Dependencia ? $actual->id : null;

            $repetido = Dependencia::query()
                ->activas()
                ->where('entidad_id', $this->input('entidad_id'))
                ->where('nombre', $value)
                ->when($padreId === null, fn (Builder $consulta): Builder => $consulta->whereNull('dependencia_padre_id'))
                ->when($padreId !== null, fn (Builder $consulta): Builder => $consulta->where('dependencia_padre_id', $padreId))
                ->when($actualId !== null, fn (Builder $consulta): Builder => $consulta->whereKeyNot($actualId))
                ->exists();

            if ($repetido) {
                $fail('Ya existe una dependencia activa con ese nombre bajo el mismo padre.');
            }
        };
    }

    /**
     * El padre existe, es de la misma entidad y no cuelga de la propia dependencia.
     *
     * El disparador de la base impide lo mismo, pero responder aquí da un 422 con el campo señalado.
     */
    private function padreValido(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null) {
                return;
            }

            $padre = Dependencia::query()->find($value);
            if (! $padre instanceof Dependencia) {
                $fail('La dependencia padre no existe.');

                return;
            }

            if ($padre->entidad_id !== (int) $this->input('entidad_id')) {
                $fail('La dependencia padre es de otra entidad.');
            }

            $actual = $this->route('dependencia');
            if ($actual instanceof Dependencia) {
                for ($nodo = $padre; $nodo !== null; $nodo = $nodo->padre) {
                    if ($nodo->id === $actual->id) {
                        $fail('Una dependencia no puede colgar de sí misma ni de las que dependen de ella.');

                        return;
                    }
                }
            }
        };
    }
}
