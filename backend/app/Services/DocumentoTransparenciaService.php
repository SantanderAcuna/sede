<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\DocumentoTransparenciaRepositoryInterface;
use App\Contracts\Services\DocumentoTransparenciaServiceInterface;
use App\DTOs\Transparencia\FiltrosDeDocumentos;
use App\Exceptions\DocumentoNoEncontrado;
use App\Models\DocumentoPublico;
use App\Models\FileMedia;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Casos de uso de la lectura pública de documentos de transparencia.
 *
 * Decide qué es «no encontrado»: un slug que no existe, un documento que no es público y un documento
 * externo al que se le pide el archivo responden igual, para no revelar qué tiene la Entidad sin publicar.
 */
final class DocumentoTransparenciaService implements DocumentoTransparenciaServiceInterface
{
    public function __construct(private readonly DocumentoTransparenciaRepositoryInterface $repositorio) {}

    /**
     * {@inheritDoc}
     */
    public function listar(FiltrosDeDocumentos $filtros, int $porPagina): LengthAwarePaginator
    {
        return $this->repositorio->paginarPublicados($filtros, $porPagina);
    }

    public function obtener(string $slug): DocumentoPublico
    {
        return $this->repositorio->publicadoPorSlug($slug) ?? throw DocumentoNoEncontrado::porSlug($slug);
    }

    public function archivoDe(string $slug): FileMedia
    {
        return $this->obtener($slug)->archivo ?? throw DocumentoNoEncontrado::porSlug($slug);
    }
}
