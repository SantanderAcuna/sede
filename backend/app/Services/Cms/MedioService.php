<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Contracts\Repositories\Cms\MedioRepositoryInterface;
use App\Contracts\Services\Cms\MedioServiceInterface;
use App\Contracts\Services\FilesMediaServiceInterface;
use App\Exceptions\ArchivoEnUso;
use App\Exceptions\Cms\MedioEnUso;
use App\Models\Cms\Medio;
use App\Models\Cms\Sitio;
use App\Models\FileMedia;
use App\Models\User;
use App\Support\Cms\FiltrosDeMedios;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Mediateca del CMS: sube archivos a `file_media` y mantiene su ficha editorial por sitio.
 *
 * Reutiliza `FilesMediaService` en lugar de guardar archivos por su cuenta, así la validación del contenido, el hash, el
 * disco y la limpieza son los de siempre. Si crear la ficha falla después de subir el archivo, el archivo se borra para no
 * dejar uno suelto.
 */
final class MedioService implements MedioServiceInterface
{
    private const FICHA_EDITABLE = ['nombre', 'alt_defecto', 'credito', 'licencia', 'es_publico'];

    private const TIPO_POR_PREFIJO_DE_MIME = ['image/' => 'imagen', 'video/' => 'video', 'audio/' => 'audio'];

    private const TIPO_DE_DOCUMENTO = 'documento';

    public function __construct(
        private readonly MedioRepositoryInterface $repositorio,
        private readonly FilesMediaServiceInterface $archivos,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function listar(Sitio $sitio, FiltrosDeMedios $filtros, int $porPagina): LengthAwarePaginator
    {
        return $this->repositorio->deSitio($sitio, $filtros, $porPagina);
    }

    public function detalle(Medio $medio): Medio
    {
        return $this->repositorio->conRelaciones($medio);
    }

    /**
     * {@inheritDoc}
     */
    public function usos(Medio $medio): array
    {
        return $this->repositorio->usosDe($medio);
    }

    /**
     * {@inheritDoc}
     */
    public function crear(Sitio $sitio, UploadedFile $archivo, array $campos, User $usuario): Medio
    {
        $contenido = (string) $archivo->getContent();
        $existente = $this->repositorio->deSitioPorHash($sitio, hash('sha256', $contenido));
        if ($existente !== null) {
            throw ValidationException::withMessages(['archivo' => ["Este archivo ya está en la mediateca como «{$existente->nombre}»."]]);
        }

        $codigoDeTipo = $this->codigoDeTipo((string) $archivo->getMimeType());
        $tipo = $this->repositorio->tipoPorCodigo($codigoDeTipo);
        $idiomaId = $this->idiomaId($campos['idioma'] ?? null);
        $dimensiones = $codigoDeTipo === 'imagen' ? getimagesizefromstring($contenido) : false;

        $guardado = $this->archivos->upload(
            $archivo,
            $codigoDeTipo === 'imagen' ? FileMedia::USO_IMAGEN : FileMedia::USO_DOCUMENTO,
            $usuario->id,
        );

        try {
            return DB::transaction(fn (): Medio => $this->repositorio->crear([
                'sitio_id' => $sitio->id,
                'tipo_medio_id' => $tipo?->id,
                'file_media_uuid' => $guardado->uuid,
                'nombre' => $this->nombreDe($campos, $archivo),
                'ancho_px' => $dimensiones === false ? null : $dimensiones[0],
                'alto_px' => $dimensiones === false ? null : $dimensiones[1],
                'idioma_id' => $idiomaId,
                'subido_por' => $usuario->id,
                'created_by' => $usuario->id,
                'updated_by' => $usuario->id,
            ] + array_intersect_key($campos, array_flip(self::FICHA_EDITABLE))));
        } catch (Throwable $error) {
            $this->archivos->delete($guardado->uuid);

            throw $error;
        }
    }

    /**
     * {@inheritDoc}
     */
    public function actualizar(Medio $medio, array $campos, User $usuario): Medio
    {
        $cambios = array_intersect_key($campos, array_flip(self::FICHA_EDITABLE)) + ['updated_by' => $usuario->id];
        if (array_key_exists('idioma', $campos)) {
            $cambios['idioma_id'] = $this->idiomaId($campos['idioma']);
        }

        return $this->repositorio->actualizar($medio, $cambios);
    }

    public function eliminar(Medio $medio): void
    {
        $usos = array_sum(array_column($this->repositorio->usosDe($medio), 'cantidad'));
        if ($usos > 0) {
            throw new MedioEnUso($usos);
        }

        $archivoUuid = $medio->file_media_uuid;
        DB::transaction(fn () => $this->repositorio->eliminar($medio));

        try {
            $this->archivos->delete($archivoUuid);
        } catch (ArchivoEnUso) {
            // Otro lugar del sistema (una noticia, una política…) usa el archivo: se queda; solo se quitó su ficha del CMS.
        }
    }

    private function codigoDeTipo(string $mime): string
    {
        foreach (self::TIPO_POR_PREFIJO_DE_MIME as $prefijo => $codigo) {
            if (str_starts_with($mime, $prefijo)) {
                return $codigo;
            }
        }

        return self::TIPO_DE_DOCUMENTO;
    }

    /**
     * @param  array<string, mixed>  $campos
     */
    private function nombreDe(array $campos, UploadedFile $archivo): string
    {
        $nombre = $campos['nombre'] ?? null;

        return is_string($nombre) && trim($nombre) !== '' ? $nombre : pathinfo($archivo->getClientOriginalName(), PATHINFO_FILENAME);
    }

    /**
     * @throws ValidationException Si el idioma no existe o no está activo.
     */
    private function idiomaId(mixed $codigo): ?int
    {
        if ($codigo === null) {
            return null;
        }

        $idioma = is_string($codigo) ? $this->repositorio->idiomaActivoPorCodigo($codigo) : null;
        if ($idioma === null) {
            throw ValidationException::withMessages(['idioma' => ['El idioma no existe o no está activo.']]);
        }

        return $idioma->id;
    }
}
