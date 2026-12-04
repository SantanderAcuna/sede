<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\Api\ApiResponse;
use App\Support\Transparencia\Subsecciones;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Validación de `GET /api/v1/transparencia/buscar`.
 *
 * El contrato pide `400` para una petición inválida (no el `422` habitual del panel), así que
 * esta petición responde con el sobre plano y ese estado. El texto buscado no se registra.
 */
final class BuscarTransparenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['required', 'string', 'min:3', 'max:120'],
            'subseccion' => [
                'sometimes',
                'nullable',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value !== null && Subsecciones::porCodigo((string) $value) === null) {
                        $fail('La subsección no es válida.');
                    }
                },
            ],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function texto(): string
    {
        return (string) $this->string('q');
    }

    public function subseccion(): ?string
    {
        $subseccion = $this->string('subseccion')->trim()->value();

        return $subseccion === '' ? null : $subseccion;
    }

    public function pagina(): int
    {
        return $this->integer('page', 1);
    }

    public function porPagina(): int
    {
        return $this->integer('per_page', 15);
    }

    /**
     * El tipo que entiende el servicio de búsqueda, cuando la subsección tiene contenido indexado.
     */
    public function tipo(): ?string
    {
        return match ($this->subseccion()) {
            'tramites' => 'tramite',
            'informacion-entidad' => 'politica',
            default => null,
        };
    }

    /**
     * Las subsecciones sin documentos indexados devuelven una página vacía, no un error.
     */
    public function seccionSoportada(): bool
    {
        $subseccion = $this->subseccion();

        return $subseccion === null || in_array($subseccion, ['tramites', 'informacion-entidad'], true);
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::error('Error de validación.', 400, $validator->errors()->toArray())
        );
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'q.required' => 'Escriba qué desea buscar.',
            'q.string' => 'El texto de búsqueda debe ser texto.',
            'q.min' => 'Escriba al menos 3 caracteres para buscar.',
            'q.max' => 'El texto de búsqueda no puede tener más de 120 caracteres.',
            'page.integer' => 'La página debe ser un número entero.',
            'page.min' => 'La página empieza en 1.',
            'per_page.integer' => 'El campo per_page debe ser un número entero.',
            'per_page.min' => 'El campo per_page no puede ser menor que 1.',
            'per_page.max' => 'El campo per_page no puede ser mayor que 100.',
        ];
    }
}
