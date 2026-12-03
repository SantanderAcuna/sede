<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Services\FilesMediaServiceInterface;
use App\Models\Dependencia;
use App\Models\FileMedia;
use App\Models\Persona;
use App\Models\User;
use App\Models\Vinculacion;
use App\Support\Acceso\Huella;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Guarda, reemplaza y quita las imágenes de una ficha (dependencia o servidor) en la mediateca.
 *
 * Cada imagen es una fila de `file_media` y la ficha la referencia por uuid en una columna propia.
 * El orden protege lo publicado: primero se sube la nueva, luego una transacción corta apunta la
 * columna a ella y solo después se borra la anterior; si algo falla antes del cambio, la imagen
 * anterior sigue en su sitio.
 */
final class ImagenDeFichaService
{
    public function __construct(
        private readonly FilesMediaServiceInterface $archivos,
        private readonly ResponsableDeDependencia $responsables,
    ) {}

    /**
     * Sube una imagen nueva y la deja como la de la columna indicada.
     *
     * @param  Model  $ficha  Dependencia o persona que usa la imagen.
     * @param  string  $columna  Columna uuid de la ficha que apunta a `file_media` (`imagen_uuid`, `foto_uuid`…).
     * @param  UploadedFile  $archivo  Imagen ya validada (tipo y tamaño) por la solicitud.
     * @param  User  $actor  Persona del panel que hace el cambio, para la huella de auditoría.
     * @return FileMedia La imagen guardada.
     */
    public function guardar(Model $ficha, string $columna, UploadedFile $archivo, User $actor): FileMedia
    {
        $anterior = $ficha->getAttribute($columna);
        $nueva = $this->archivos->upload(file: $archivo, uso: FileMedia::USO_IMAGEN, subidoPor: $actor->id);

        DB::transaction(function () use ($ficha, $columna, $nueva): void {
            $ficha->setAttribute($columna, $nueva->uuid);
            $ficha->save();
            $this->reflejarSiEsResponsable($ficha);
        });

        $this->borrarSiHaySobrante($anterior, $nueva->uuid);
        Huella::registrar($actor, 'imagen_cambiada', (string) $ficha->getTable(), (int) $ficha->getKey(), ['columna' => $columna]);

        return $nueva;
    }

    /**
     * Deja la columna sin imagen y borra el archivo que usaba.
     *
     * @param  Model  $ficha  Dependencia o persona que usaba la imagen.
     * @param  string  $columna  Columna uuid de la ficha que apunta a `file_media`.
     * @param  User  $actor  Persona del panel que hace el cambio.
     */
    public function quitar(Model $ficha, string $columna, User $actor): void
    {
        $anterior = $ficha->getAttribute($columna);
        if ($anterior === null) {
            return;
        }

        DB::transaction(function () use ($ficha, $columna): void {
            $ficha->setAttribute($columna, null);
            $ficha->save();
            $this->reflejarSiEsResponsable($ficha);
        });

        $this->borrarSiHaySobrante($anterior, null);
        Huella::registrar($actor, 'imagen_quitada', (string) $ficha->getTable(), (int) $ficha->getKey(), ['columna' => $columna]);
    }

    /**
     * La foto del responsable de una dependencia es la de su servidor: se sube o se quita en el
     * servidor y la dependencia la copia, así el sitio y el panel ven la misma.
     *
     * Si la dependencia aún no tiene un servidor responsable registrado, la foto queda en la propia
     * dependencia.
     *
     * @param  Dependencia  $dependencia  Dependencia cuyo responsable cambia de foto.
     * @param  UploadedFile  $archivo  Imagen ya validada por la solicitud.
     * @param  User  $actor  Persona del panel que hace el cambio.
     */
    public function guardarFotoDelResponsable(Dependencia $dependencia, UploadedFile $archivo, User $actor): FileMedia
    {
        $vigente = $this->responsables->vigente($dependencia);

        return $vigente === null
            ? $this->guardar($dependencia, 'responsable_foto_uuid', $archivo, $actor)
            : $this->guardar($vigente->persona, 'foto_uuid', $archivo, $actor);
    }

    /**
     * Quita la foto del responsable de una dependencia, del servidor si lo hay y si no de la dependencia.
     */
    public function quitarFotoDelResponsable(Dependencia $dependencia, User $actor): void
    {
        $vigente = $this->responsables->vigente($dependencia);

        if ($vigente === null) {
            $this->quitar($dependencia, 'responsable_foto_uuid', $actor);
        } else {
            $this->quitar($vigente->persona, 'foto_uuid', $actor);
        }
    }

    /**
     * Si la ficha es un servidor que dirige una dependencia, la dependencia copia sus datos.
     */
    private function reflejarSiEsResponsable(Model $ficha): void
    {
        if (! $ficha instanceof Persona) {
            return;
        }

        $vinculo = Vinculacion::query()
            ->where('persona_id', $ficha->id)
            ->where('es_responsable', true)
            ->whereNull('retirado_en')
            ->first();

        if ($vinculo !== null) {
            $this->responsables->reflejar($vinculo);
        }
    }

    /**
     * Borra el archivo anterior tras el cambio; si falla queda un archivo sin uso que la limpieza lista.
     */
    private function borrarSiHaySobrante(mixed $anterior, ?string $vigente): void
    {
        if (! is_string($anterior) || $anterior === $vigente) {
            return;
        }

        try {
            $this->archivos->delete($anterior);
        } catch (Throwable $e) {
            Log::warning('No se pudo borrar la imagen anterior de la ficha.', ['archivo' => $anterior, 'exception' => $e]);
        }
    }
}
