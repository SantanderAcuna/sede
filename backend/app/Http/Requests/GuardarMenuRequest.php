<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Menu;
use App\Support\Rutas\RegistroRutasPublicas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Spatie\Permission\Models\Role;

/**
 * Alta y edición de un ítem de menú desde el panel.
 *
 * Reglas de integridad: slug único, ubicación del catálogo, sin ciclos de padre,
 * profundidad máxima 3 y —si es una ruta interna del sitio— la ruta debe existir
 * en el registro del sitio para no publicar enlaces muertos.
 */
final class GuardarMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        /** @var Menu|null $actual */
        $actual = $this->route('menu');
        $idActual = $actual?->id;

        return [
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('menus', 'slug')->ignore($idActual)],
            'etiqueta' => ['required', 'string', 'max:200'],
            'ruta' => ['nullable', 'string', 'max:500'],
            'descripcion' => ['nullable', 'string'],
            'ambito' => ['required', 'in:sitio,panel'],
            'ubicacion_id' => ['required', 'integer', Rule::exists('menu_ubicaciones', 'id')],
            'menu_id' => ['nullable', 'integer', function (string $attribute, mixed $value, \Closure $fail) use ($idActual): void {
                if ($value === null) {
                    return;
                }
                if ($idActual !== null && (int) $value === $idActual) {
                    $fail('Un menú no puede ser su propio padre.');

                    return;
                }
                $padre = Menu::query()->find($value);
                if ($padre === null) {
                    $fail('El menú padre no existe.');

                    return;
                }
                /** @var Menu|null $actualPadre */
                $actualPadre = $padre;
                $profundidad = 1;
                while ($actualPadre !== null && $actualPadre->menu_id !== null) {
                    $profundidad++;
                    if ($profundidad > 3 || ($idActual !== null && (int) $actualPadre->menu_id === $idActual)) {
                        $fail('La jerarquía del menú no puede superar tres niveles ni contener ciclos.');

                        return;
                    }
                    $actualPadre = Menu::query()->find($actualPadre->menu_id);
                }
            }],
            'orden' => ['required', 'integer', 'min:0', 'max:65535'],
            'tipo' => ['required', 'in:interno,externo,ancla,modal'],
            'activo' => ['sometimes', 'boolean'],
            'en_sitemap' => ['sometimes', 'boolean'],
            'en_mapa_sitio' => ['sometimes', 'boolean'],
            'icono' => ['nullable', 'string', 'max:80'],
            'permiso' => ['nullable', 'string', 'max:120', 'regex:/^[a-z][a-z0-9-]*\.[a-z][a-z0-9-]*$/'],
            'role_ids' => ['sometimes', 'array'],
            'role_ids.*' => ['integer', Rule::exists(Role::class, 'id')],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('ruta')) && $this->input('ruta') !== '/') {
            $this->merge(['ruta' => rtrim((string) $this->input('ruta'), '/')]);
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($v): void {
            $tipo = (string) $this->input('tipo', 'interno');
            $ruta = $this->input('ruta');

            if ($tipo === 'interno' && (! is_string($ruta) || ! str_starts_with($ruta, '/'))) {
                $v->errors()->add('ruta', 'Una ruta interna debe empezar por «/».');

                return;
            }

            if ($tipo === 'externo' && (! is_string($ruta) || filter_var($ruta, FILTER_VALIDATE_URL) === false)) {
                $v->errors()->add('ruta', 'Una ruta externa debe ser una URL http(s) válida.');

                return;
            }

            if ($tipo === 'interno' && is_string($ruta) && ! RegistroRutasPublicas::existe($ruta)) {
                $v->errors()->add('ruta', 'La ruta no existe en el registro de rutas públicas del sitio.');
            }

            $ambito = (string) $this->input('ambito', 'sitio');
            if ($ambito === 'panel' && $this->input('en_sitemap') === true) {
                $v->errors()->add('en_sitemap', 'Un ítem del panel no se publica en el sitemap del sitio.');
            }
        });
    }
}
