<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Services\FilesMediaServiceInterface;
use App\Models\DocumentoTransparencia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Alta, edición y retiro de documentos de transparencia desde el panel.
 *
 * Reúne lo que el controlador no debe saber: cómo se genera el `slug` único, cómo se guarda el archivo
 * en la mediateca y cuándo un documento pasa a ser público.
 */
final class PanelDocumentoTransparenciaService
{
    private const LONGITUD_MAXIMA_DEL_SLUG = 180;

    public function __construct(private readonly FilesMediaServiceInterface $archivos) {}

    /**
     * @param  array<string, mixed>  $datos  Campos validados de `GuardarDocumentoTransparenciaRequest`.
     * @param  bool  $publicar  Verdadero para publicar ahora; falso deja el documento como borrador.
     */
    public function crear(array $datos, ?UploadedFile $archivo, bool $publicar, ?int $usuarioId): DocumentoTransparencia
    {
        return DB::transaction(function () use ($datos, $archivo, $publicar, $usuarioId): DocumentoTransparencia {
            $campos = $this->campos($datos);
            $campos['slug'] = $this->slugUnico((string) $datos['titulo']);
            $campos['archivo_uuid'] = $archivo === null ? null : $this->guardar($archivo, $usuarioId);
            $campos['fecha_publicacion'] = $publicar ? now() : null;
            $campos['created_by'] = $usuarioId;
            $campos['updated_by'] = $usuarioId;

            return DocumentoTransparencia::create($campos);
        });
    }

    /**
     * El `slug` no cambia al editar: la dirección pública de un documento publicado no debe romperse.
     *
     * @param  array<string, mixed>  $datos  Campos validados de `GuardarDocumentoTransparenciaRequest`.
     */
    public function actualizar(DocumentoTransparencia $documento, array $datos, ?UploadedFile $archivo, bool $publicar, ?int $usuarioId): DocumentoTransparencia
    {
        return DB::transaction(function () use ($documento, $datos, $archivo, $publicar, $usuarioId): DocumentoTransparencia {
            $campos = $this->campos($datos);
            if ($archivo !== null) {
                $campos['archivo_uuid'] = $this->guardar($archivo, $usuarioId);
            }
            $campos['fecha_publicacion'] = $publicar ? ($documento->fecha_publicacion ?? now()) : null;
            $campos['retirado_en'] = null;
            $campos['motivo_retiro'] = null;
            $campos['updated_by'] = $usuarioId;
            $documento->update($campos);

            return $documento->refresh();
        });
    }

    /** El retiro es lógico: el documento deja de ser público pero se conserva con su motivo. */
    public function retirar(DocumentoTransparencia $documento, string $motivo, ?int $usuarioId): DocumentoTransparencia
    {
        $documento->update(['retirado_en' => now(), 'motivo_retiro' => $motivo, 'updated_by' => $usuarioId]);

        return $documento->refresh();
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

    private function guardar(UploadedFile $archivo, ?int $usuarioId): string
    {
        return $this->archivos->upload($archivo, 'documento', $usuarioId)->uuid;
    }

    /** `slug` a partir del título; si ya existe, añade un sufijo numérico. */
    private function slugUnico(string $titulo): string
    {
        $base = Str::limit(Str::slug($titulo), self::LONGITUD_MAXIMA_DEL_SLUG, '');
        $base = $base === '' ? 'documento' : $base;
        $slug = $base;
        for ($n = 2; DocumentoTransparencia::query()->where('slug', $slug)->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }
}
