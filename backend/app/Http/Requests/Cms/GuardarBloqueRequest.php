<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use App\DTOs\Cms\EntradaDeBloque;
use App\Models\Cms\Bloque;
use App\Services\Cms\Bloques\CatalogoDeSubtipos;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Alta (POST) y edición (PATCH) de un bloque.
 *
 * Las reglas del contenido dependen del tipo: en el alta, del `tipo` enviado; en la edición, del tipo del bloque (que no
 * cambia). Cada subtipo aporta las suyas.
 */
final class GuardarBloqueRequest extends FormRequest
{
    private const MAXIMO_DE_ORDEN = 5000;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $alta = $this->isMethod('POST');
        $subtipos = app(CatalogoDeSubtipos::class);
        $obligatorio = $alta ? 'required' : 'sometimes';

        $reglas = [
            'tipo' => $alta ? ['required', 'string', 'in:'.implode(',', $subtipos->codigos())] : ['prohibited'],
            'region' => [$obligatorio, 'string', 'max:40'],
            'orden' => ['sometimes', 'nullable', 'integer', 'between:0,'.self::MAXIMO_DE_ORDEN],
            'visible' => ['sometimes', 'boolean'],
            'clase_css' => ['sometimes', 'nullable', 'string', 'max:200', 'regex:/^[A-Za-z0-9 _-]+$/'],
            'ancla' => ['sometimes', 'nullable', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/'],
            'contenido' => ['sometimes', 'array'],
        ];

        $subtipo = $subtipos->para($this->codigoDeTipo());
        if ($subtipo !== null && $subtipo->tabla() !== null) {
            $reglas['contenido'] = [$alta ? 'required' : 'sometimes', 'array'];
            if ($alta || $this->has('contenido')) {
                $reglas += $subtipo->reglas();
            }
        }

        return $reglas;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'tipo.prohibited' => 'El tipo de un bloque no se cambia: elimínalo y crea otro.',
            'clase_css.regex' => 'Las clases solo admiten letras, números, espacios, guiones y guiones bajos.',
            'ancla.regex' => 'El ancla solo admite minúsculas, números y guiones.',
        ];
    }

    public function entrada(): EntradaDeBloque
    {
        /** @var array<string, mixed> $contenido */
        $contenido = (array) $this->validated('contenido', []);
        $orden = $this->validated('orden');

        return new EntradaDeBloque(
            tipo: (string) $this->validated('tipo'),
            region: (string) $this->validated('region'),
            orden: is_int($orden) ? $orden : null,
            visible: $this->boolean('visible', true),
            claseCss: $this->validated('clase_css') === null ? null : (string) $this->validated('clase_css'),
            ancla: $this->validated('ancla') === null ? null : (string) $this->validated('ancla'),
            contenido: $contenido,
        );
    }

    private function codigoDeTipo(): string
    {
        $bloque = $this->route('bloque');

        return $bloque instanceof Bloque ? $bloque->tipo->codigo : (string) $this->input('tipo');
    }
}
