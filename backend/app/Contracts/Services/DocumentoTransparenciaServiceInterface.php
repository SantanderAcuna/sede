<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\DTOs\Transparencia\FiltrosDeDocumentos;
use App\Exceptions\DocumentoNoEncontrado;
use App\Models\DocumentoPublico;
use App\Models\FileMedia;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Lectura pública de los documentos de transparencia (Ley 1712).
 *
 * Solo ve lo publicado y no retirado. Los casos de ausencia se expresan con `DocumentoNoEncontrado`,
 * que el manejador de errores convierte en un único `404`.
 */
interface DocumentoTransparenciaServiceInterface
{
    /**
     * Una página de documentos públicos.
     *
     * @param  FiltrosDeDocumentos  $filtros  Filtros opcionales.
     * @param  int  $porPagina  Tamaño de la página.
     * @return LengthAwarePaginator<int, DocumentoPublico>
     */
    public function listar(FiltrosDeDocumentos $filtros, int $porPagina): LengthAwarePaginator;

    /**
     * El documento público con ese slug.
     *
     * @throws DocumentoNoEncontrado Si no existe o no es público.
     */
    public function obtener(string $slug): DocumentoPublico;

    /**
     * El archivo propio del documento, para descargarlo.
     *
     * @throws DocumentoNoEncontrado Si el documento no es público o apunta a una dirección externa.
     */
    public function archivoDe(string $slug): FileMedia;
}
