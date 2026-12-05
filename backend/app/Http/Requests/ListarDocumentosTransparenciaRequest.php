<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\Transparencia\Subsecciones;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Filtros del listado público de documentos de transparencia. */
final class ListarDocumentosTransparenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'subseccion' => ['sometimes', 'string', Rule::in(Subsecciones::CODIGOS)],
            'tipo' => ['sometimes', 'string', 'max:40'],
            'vigencia' => ['sometimes', 'integer', 'between:2012,2100'],
            'formato_abierto' => ['sometimes', 'boolean'],
            'q' => ['sometimes', 'string', 'max:200'],
        ];
    }
}
