<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\DocumentoTransparenciaRepositoryInterface;
use App\DTOs\Transparencia\FiltrosDeDocumentos;
use App\Models\DocumentoPublico;
use App\Models\DocumentoTransparencia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Implementación Eloquent de los documentos de transparencia.
 *
 * La lectura usa `DocumentoPublico` (la vista pública, que ya filtra borradores y retirados) y la
 * escritura `DocumentoTransparencia` (la tabla). Nunca se mezclan: así el listado público no puede
 * mostrar por error lo que solo el panel debe ver.
 */
final class DocumentoTransparenciaRepository implements DocumentoTransparenciaRepositoryInterface
{
    /**
     * {@inheritDoc}
     */
    public function paginarPublicados(FiltrosDeDocumentos $filtros, int $porPagina): LengthAwarePaginator
    {
        return $this->aplicar(DocumentoPublico::query()->with('archivo'), $filtros)
            ->orderByRaw('fecha_documento DESC NULLS LAST')
            ->orderByDesc('fecha_publicacion')
            ->paginate($porPagina);
    }

    public function publicadoPorSlug(string $slug): ?DocumentoPublico
    {
        return DocumentoPublico::query()->with('archivo')->where('slug', $slug)->first();
    }

    /**
     * {@inheritDoc}
     */
    public function paginarParaPanel(string $texto, ?int $subseccion, int $porPagina): LengthAwarePaginator
    {
        return DocumentoTransparencia::query()->with(['tipo', 'archivo'])
            ->when($texto !== '', fn (Builder $q) => $q->where('titulo', 'ilike', $this->comodin($texto)))
            ->when($subseccion !== null, fn (Builder $q) => $q->where('subseccion', $subseccion))
            ->orderByDesc('created_at')
            ->paginate($porPagina);
    }

    public function conRelaciones(DocumentoTransparencia $documento): DocumentoTransparencia
    {
        return $documento->load(['tipo', 'archivo']);
    }

    public function slugExiste(string $slug): bool
    {
        return DocumentoTransparencia::query()->where('slug', $slug)->exists();
    }

    /**
     * {@inheritDoc}
     */
    public function crear(array $campos): DocumentoTransparencia
    {
        return $this->conRelaciones(DocumentoTransparencia::create($campos));
    }

    /**
     * {@inheritDoc}
     */
    public function actualizar(DocumentoTransparencia $documento, array $campos): DocumentoTransparencia
    {
        $documento->update($campos);

        return $this->conRelaciones($documento->refresh());
    }

    /**
     * @param  Builder<DocumentoPublico>  $consulta
     * @return Builder<DocumentoPublico>
     */
    private function aplicar(Builder $consulta, FiltrosDeDocumentos $filtros): Builder
    {
        return $consulta
            ->when($filtros->subseccion !== null, fn (Builder $q) => $q->where('subseccion', $filtros->subseccion))
            ->when($filtros->tipo !== null, fn (Builder $q) => $q->where('tipo_codigo', $filtros->tipo))
            ->when($filtros->vigencia !== null, fn (Builder $q) => $q->where('vigencia', $filtros->vigencia))
            ->when($filtros->formatoAbierto !== null, fn (Builder $q) => $q->where('formato_abierto', $filtros->formatoAbierto))
            ->when($filtros->texto !== '', fn (Builder $q) => $q->where('titulo', 'ilike', $this->comodin($filtros->texto)));
    }

    /** Patrón `ILIKE` que busca el texto en cualquier parte, escapando los comodines de quien escribe. */
    private function comodin(string $texto): string
    {
        return '%'.addcslashes($texto, '%_\\').'%';
    }
}
