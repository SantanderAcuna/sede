<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\PerfilFuncionario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros del directorio público de funcionarios: búsqueda por nombre o cargo, dependencia, perfil
 * y si dirige su dependencia. Todo es opcional; sin filtros se listan todos.
 */
final class ListarFuncionariosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'q' => ['sometimes', 'string', 'max:120'],
            'dependencia_uuid' => ['sometimes', 'uuid'],
            'perfil' => ['sometimes', 'string', Rule::in(PerfilFuncionario::valores())],
            'responsable' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Los filtros presentes, con `responsable` ya como booleano.
     *
     * @return array{q?: string, dependencia_uuid?: string, perfil?: string, responsable?: bool}
     */
    public function filtros(): array
    {
        $filtros = array_intersect_key($this->validated(), array_flip(['q', 'dependencia_uuid', 'perfil']));

        if ($this->has('responsable')) {
            $filtros['responsable'] = $this->boolean('responsable');
        }

        return $filtros;
    }
}
