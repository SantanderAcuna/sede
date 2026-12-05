<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Alta y edición de una página del árbol.
 *
 * En el alta el tipo y la clave son obligatorios; en la edición todo es opcional y solo cambia lo que llega.
 * La clave y el padre se validan aquí en su forma; que la clave sea única en el sitio o que el padre no cree un ciclo
 * lo decide la base de datos y el servicio lo traduce.
 */
final class GuardarPaginaRequest extends FormRequest
{
    private const PATRON_CLAVE = '/^[a-z0-9]+(-[a-z0-9]+)*$/';

    private const ORDEN_MAXIMO = 32767;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $obligatorio = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'tipo' => [$obligatorio, 'string', 'max:40'],
            'clave' => [$obligatorio, 'string', 'max:120', 'regex:'.self::PATRON_CLAVE],
            'padre_uuid' => ['sometimes', 'nullable', 'uuid'],
            'es_inicio' => ['sometimes', 'boolean'],
            'orden' => ['sometimes', 'integer', 'min:0', 'max:'.self::ORDEN_MAXIMO],
            'requiere_autenticacion' => ['sometimes', 'boolean'],
            'visible_mapa_sitio' => ['sometimes', 'boolean'],
            'activa' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['clave.regex' => 'La clave solo admite minúsculas, números y guiones, sin guiones al inicio ni al final.'];
    }
}
