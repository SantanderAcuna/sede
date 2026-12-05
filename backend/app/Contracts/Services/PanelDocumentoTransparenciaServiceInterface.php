<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\DTOs\Transparencia\EntradaDeDocumento;
use App\Models\DocumentoTransparencia;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Gestión de los documentos de transparencia desde el panel.
 *
 * Reúne lo que el controlador no debe saber: cómo se genera el `slug` único, cómo se guarda el archivo
 * en la mediateca y cuándo un documento pasa a ser público.
 */
interface PanelDocumentoTransparenciaServiceInterface
{
    /**
     * Una página de documentos, incluidos borradores y retirados.
     *
     * @param  string  $texto  Fragmento del título; vacío para no filtrar.
     * @param  int|null  $subseccion  Número de la subsección (1 a 10); `null` para no filtrar.
     * @param  int  $porPagina  Tamaño de la página.
     * @return LengthAwarePaginator<int, DocumentoTransparencia>
     */
    public function paginar(string $texto, ?int $subseccion, int $porPagina): LengthAwarePaginator;

    /** El documento con su tipo y su archivo cargados. */
    public function detalle(DocumentoTransparencia $documento): DocumentoTransparencia;

    /** Crea el documento con un `slug` único y, si hay archivo, lo guarda en la mediateca. */
    public function crear(EntradaDeDocumento $entrada): DocumentoTransparencia;

    /** Edita el documento. El `slug` no cambia: la dirección pública de uno publicado no debe romperse. */
    public function actualizar(DocumentoTransparencia $documento, EntradaDeDocumento $entrada): DocumentoTransparencia;

    /**
     * Retira el documento: deja de ser público pero se conserva con su motivo.
     *
     * @param  string  $motivo  Razón del retiro, que queda registrada.
     * @param  int|null  $usuarioId  Quien retira.
     */
    public function retirar(DocumentoTransparencia $documento, string $motivo, ?int $usuarioId): DocumentoTransparencia;
}
