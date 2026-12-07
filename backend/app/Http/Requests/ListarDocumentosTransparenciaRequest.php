<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\Transparencia\FiltrosDeDocumentos;
use App\Support\Transparencia\Subsecciones;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Filtros del listado público de documentos de transparencia. */
final class ListarDocumentosTransparenciaRequest extends FormRequest
{
    private const POR_PAGINA = 25;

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

    /** Los filtros ya validados, con el código de la subsección traducido a su número. */
    public function filtros(): FiltrosDeDocumentos
    {
        $codigo = $this->validated('subseccion');
        $numero = $codigo === null ? null : array_search($codigo, Subsecciones::CODIGOS, true);

        return new FiltrosDeDocumentos(
            subseccion: $numero === false ? null : $numero,
            tipo: $this->validated('tipo'),
            vigencia: $this->validated('vigencia') === null ? null : (int) $this->validated('vigencia'),
            formatoAbierto: $this->has('formato_abierto') ? $this->boolean('formato_abierto') : null,
            texto: (string) $this->validated('q', ''),
        );
    }

    /** Tamaño de página pedido, o el estándar del listado público. */
    public function porPagina(): int
    {
        return (int) $this->validated('per_page', self::POR_PAGINA);
    }
}
