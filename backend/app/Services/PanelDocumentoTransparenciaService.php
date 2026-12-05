<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\DocumentoTransparenciaRepositoryInterface;
use App\Contracts\Services\FilesMediaServiceInterface;
use App\Contracts\Services\PanelDocumentoTransparenciaServiceInterface;
use App\DTOs\Transparencia\EntradaDeDocumento;
use App\Models\DocumentoTransparencia;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Alta, edición y retiro de documentos de transparencia desde el panel.
 */
final class PanelDocumentoTransparenciaService implements PanelDocumentoTransparenciaServiceInterface
{
    private const LONGITUD_MAXIMA_DEL_SLUG = 180;

    public function __construct(
        private readonly DocumentoTransparenciaRepositoryInterface $repositorio,
        private readonly FilesMediaServiceInterface $archivos,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function paginar(string $texto, ?int $subseccion, int $porPagina): LengthAwarePaginator
    {
        return $this->repositorio->paginarParaPanel($texto, $subseccion, $porPagina);
    }

    public function detalle(DocumentoTransparencia $documento): DocumentoTransparencia
    {
        return $this->repositorio->conRelaciones($documento);
    }

    public function crear(EntradaDeDocumento $entrada): DocumentoTransparencia
    {
        return DB::transaction(function () use ($entrada): DocumentoTransparencia {
            $campos = $this->campos($entrada->campos);
            $campos['slug'] = $this->slugUnico((string) $entrada->campos['titulo']);
            $campos['archivo_uuid'] = $this->guardar($entrada->archivo, $entrada->usuarioId);
            $campos['fecha_publicacion'] = $entrada->publicar ? now() : null;
            $campos['created_by'] = $entrada->usuarioId;
            $campos['updated_by'] = $entrada->usuarioId;

            return $this->repositorio->crear($campos);
        });
    }

    public function actualizar(DocumentoTransparencia $documento, EntradaDeDocumento $entrada): DocumentoTransparencia
    {
        return DB::transaction(function () use ($documento, $entrada): DocumentoTransparencia {
            $campos = $this->campos($entrada->campos);
            if ($entrada->archivo !== null) {
                $campos['archivo_uuid'] = $this->guardar($entrada->archivo, $entrada->usuarioId);
            }
            $campos['fecha_publicacion'] = $entrada->publicar ? ($documento->fecha_publicacion ?? now()) : null;
            $campos['retirado_en'] = null;
            $campos['motivo_retiro'] = null;
            $campos['updated_by'] = $entrada->usuarioId;

            return $this->repositorio->actualizar($documento, $campos);
        });
    }

    public function retirar(DocumentoTransparencia $documento, string $motivo, ?int $usuarioId): DocumentoTransparencia
    {
        return $this->repositorio->actualizar($documento, [
            'retirado_en' => now(),
            'motivo_retiro' => $motivo,
            'updated_by' => $usuarioId,
        ]);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function campos(array $datos): array
    {
        return [
            'titulo' => $datos['titulo'],
            'descripcion' => $datos['descripcion'] ?? null,
            'tipo_id' => $datos['tipo_id'],
            'subseccion' => $datos['subseccion'],
            'fecha_documento' => $datos['fecha_documento'] ?? null,
            'formato_abierto' => (bool) ($datos['formato_abierto'] ?? false),
            'url_externa' => $datos['url_externa'] ?? null,
        ];
    }

    /** Guarda el archivo en la mediateca y devuelve su uuid; `null` si no hay archivo. */
    private function guardar(?UploadedFile $archivo, ?int $usuarioId): ?string
    {
        return $archivo === null ? null : $this->archivos->upload($archivo, 'documento', $usuarioId)->uuid;
    }

    /** `slug` a partir del título; si ya existe, añade un sufijo numérico. */
    private function slugUnico(string $titulo): string
    {
        $base = Str::limit(Str::slug($titulo), self::LONGITUD_MAXIMA_DEL_SLUG, '');
        $base = $base === '' ? 'documento' : $base;
        $slug = $base;
        for ($n = 2; $this->repositorio->slugExiste($slug); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }
}
