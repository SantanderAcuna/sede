<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\DTOs\Transparencia\FiltrosDeDocumentos;
use App\Models\DocumentoPublico;
use App\Models\DocumentoTransparencia;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Acceso a los documentos de transparencia.
 *
 * Aísla a los servicios de Eloquent: la lectura pública pasa por la vista `doc.v_documento_publico`
 * (lo único que el rol de lectura puede consultar) y la escritura del panel por `doc.documento`.
 */
interface DocumentoTransparenciaRepositoryInterface
{
    /**
     * Una página de documentos públicos, del más reciente al más antiguo, con su archivo cargado.
     *
     * @param  FiltrosDeDocumentos  $filtros  Filtros opcionales; sin ninguno devuelve todo lo público.
     * @param  int  $porPagina  Tamaño de la página.
     * @return LengthAwarePaginator<int, DocumentoPublico>
     */
    public function paginarPublicados(FiltrosDeDocumentos $filtros, int $porPagina): LengthAwarePaginator;

    /**
     * El documento público con ese slug, con su archivo cargado.
     *
     * @return DocumentoPublico|null `null` si no existe o no es público (borrador o retirado).
     */
    public function publicadoPorSlug(string $slug): ?DocumentoPublico;

    /**
     * Una página de documentos para el panel: incluye borradores y retirados.
     *
     * @param  string  $texto  Fragmento del título; vacío para no filtrar.
     * @param  int|null  $subseccion  Número de la subsección (1 a 10); `null` para no filtrar.
     * @param  int  $porPagina  Tamaño de la página.
     * @return LengthAwarePaginator<int, DocumentoTransparencia>
     */
    public function paginarParaPanel(string $texto, ?int $subseccion, int $porPagina): LengthAwarePaginator;

    /** Devuelve el documento con su tipo y su archivo cargados. */
    public function conRelaciones(DocumentoTransparencia $documento): DocumentoTransparencia;

    /** Verdadero si ya hay un documento (de cualquier estado) con ese slug. */
    public function slugExiste(string $slug): bool;

    /**
     * @param  array<string, mixed>  $campos  Columnas de `doc.documento`.
     */
    public function crear(array $campos): DocumentoTransparencia;

    /**
     * @param  array<string, mixed>  $campos  Solo las columnas que cambian.
     */
    public function actualizar(DocumentoTransparencia $documento, array $campos): DocumentoTransparencia;
}
