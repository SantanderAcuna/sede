<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

/** Alta (POST) y edición (PATCH) de un aviso del sitio. */
final class GuardarAvisoRequest extends FormRequest
{
    /** Una dirección completa (`https://…`) o una ruta del propio sitio que empieza por una sola barra. */
    private const PATRON_DE_DESTINO = '#^(https?://\S+|/(?!/)\S*)$#i';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $alta = $this->isMethod('POST');
        $obligatorio = $alta ? 'required' : 'sometimes';

        return [
            'tipo' => [$obligatorio, 'string', 'max:40'],
            'mensaje' => [$obligatorio, 'string', 'max:500'],
            'url_destino' => ['sometimes', 'nullable', 'string', 'max:1000', 'regex:'.self::PATRON_DE_DESTINO],
            'ubicacion' => ['sometimes', 'string', 'in:cabecera,pie,modal'],
            'vigente_desde' => ['sometimes', 'nullable', 'date'],
            'vigente_hasta' => ['sometimes', 'nullable', 'date', 'after_or_equal:vigente_desde'],
            'es_visible' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'mensaje.max' => 'El mensaje no puede pasar de 500 caracteres.',
            'url_destino.regex' => 'Escriba una dirección completa (https://…) o una ruta del sitio que empiece por «/».',
            'vigente_hasta.after_or_equal' => 'La vigencia final no puede ser anterior a la inicial.',
        ];
    }
}
