<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Contracts\Repositories\Cms\MedioRepositoryInterface;
use App\Contracts\Services\Cms\MedioServiceInterface;
use App\Contracts\Services\FilesMediaServiceInterface;
use App\Exceptions\Cms\EstadoDeMedioInvalido;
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
    private const FICHA_EDITABLE = ['nombre', 'alt_defecto', 'es_decorativo', 'credito', 'licencia', 'es_publico'];

    private const TIPO_POR_PREFIJO_DE_MIME = ['image/' => 'imagen', 'video/' => 'video', 'audio/' => 'audio'];

    private const TIPO_DE_DOCUMENTO = 'documento';

    private const TIPO_IMAGEN = 'imagen';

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
            $donde = $existente->retirado_en === null ? 'en la mediateca' : 'en la mediateca, retirado,';
            $salida = $existente->retirado_en === null ? '' : ' Reactívalo en lugar de subirlo otra vez.';

            throw ValidationException::withMessages(['archivo' => ["Este archivo ya está {$donde} como «{$existente->nombre}».{$salida}"]]);
        }

        $codigoDeTipo = $this->codigoDeTipo((string) $archivo->getMimeType());
        $tipo = $this->repositorio->tipoPorCodigo($codigoDeTipo);
        $idiomaId = $this->idiomaId($campos['idioma'] ?? null);
        $dimensiones = $codigoDeTipo === 'imagen' ? getimagesizefromstring($contenido) : false;
        $campos = $this->conTextoAlternativo($codigoDeTipo, $campos, null);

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
        $campos = $this->conTextoAlternativo($medio->tipo->codigo, $campos, $medio);
        $cambios = array_intersect_key($campos, array_flip(self::FICHA_EDITABLE)) + ['updated_by' => $usuario->id];
        if (array_key_exists('idioma', $campos)) {
            $cambios['idioma_id'] = $this->idiomaId($campos['idioma']);
        }

        return $this->repositorio->actualizar($medio, $cambios);
    }

    /**
     * {@inheritDoc}
     */
    public function retirar(Medio $medio, string $motivo, User $usuario): Medio
    {
        if ($medio->retirado_en !== null) {
            throw EstadoDeMedioInvalido::yaRetirado();
        }

        $usos = array_sum(array_column($this->repositorio->usosDe($medio), 'cantidad'));
        if ($usos > 0) {
            throw new MedioEnUso($usos);
        }

        return $this->repositorio->actualizar($medio, ['retirado_en' => now(), 'motivo_retiro' => trim($motivo), 'updated_by' => $usuario->id]);
    }

    /**
     * {@inheritDoc}
     */
    public function reactivar(Medio $medio, User $usuario): Medio
    {
        if ($medio->retirado_en === null) {
            throw EstadoDeMedioInvalido::noRetirado();
        }

        return $this->repositorio->actualizar($medio, ['retirado_en' => null, 'motivo_retiro' => null, 'updated_by' => $usuario->id]);
    }

    /**
     * Aplica la regla del texto alternativo a una imagen y devuelve los campos ya normalizados.
     *
     * Una imagen necesita texto alternativo o ser decorativa (WCAG 1.1.1); los documentos no lo necesitan. La regla se evalúa sobre
     * lo que la ficha QUEDARÍA siendo —lo que llega mezclado con lo que ya tiene—, así que al editar una imagen antigua sin texto
     * alternativo hay que resolverlo. Si es decorativa, el texto alternativo se borra: declarar las dos cosas a la vez no tiene sentido.
     *
     * @param  array<string, mixed>  $campos  Lo que llegó en la petición (ya validado en forma).
     * @param  Medio|null  $actual  La ficha que se edita; `null` al crear.
     * @return array<string, mixed> Los mismos campos, con `alt_defecto` limpio y `es_decorativo` coherente.
     *
     * @throws ValidationException Si es una imagen y quedaría sin texto alternativo y sin marcarse decorativa.
     */
    private function conTextoAlternativo(string $codigoDeTipo, array $campos, ?Medio $actual): array
    {
        if ($codigoDeTipo !== self::TIPO_IMAGEN) {
            return $campos;
        }

        $decorativa = (bool) ($campos['es_decorativo'] ?? ($actual === null ? false : $actual->es_decorativo));
        $alt = array_key_exists('alt_defecto', $campos) ? $campos['alt_defecto'] : $actual?->alt_defecto;
        $alt = is_string($alt) ? trim($alt) : '';

        if ($decorativa) {
            return ['es_decorativo' => true, 'alt_defecto' => null] + $campos;
        }
        if ($alt === '') {
            throw ValidationException::withMessages(['alt_defecto' => ['Describe la imagen o márcala como decorativa.']]);
        }

        return ['es_decorativo' => false, 'alt_defecto' => $alt] + $campos;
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
