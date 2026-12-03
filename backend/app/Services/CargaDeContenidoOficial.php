<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Services\FilesMediaServiceInterface;
use App\Models\Dependencia;
use App\Models\FileMedia;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use JsonException;

/**
 * Carga en la mediateca y en las dependencias el contenido que la Alcaldía publica en su portal oficial:
 * fotos de quienes las dirigen, logos propios, organigramas de procedimientos y el perfil (formación y
 * experiencia) del responsable.
 *
 * Lee un manifiesto `oficial.json` y una carpeta de archivos hermana. Es idempotente y respeta el panel:
 * solo llena lo que sigue vacío, así que nada de lo que la Entidad cargó o corrigió se pisa, y correrlo
 * dos veces no duplica archivos. Una dependencia del manifiesto que no existe se cuenta como omitida,
 * no es un error: la base puede haberla retirado o renombrado.
 */
final class CargaDeContenidoOficial
{
    /** Clave del manifiesto → columna de `ent.dependencia` que apunta a `file_media`. */
    private const COLUMNAS = [
        'foto' => 'responsable_foto_uuid',
        'logo' => 'imagen_uuid',
        'organigrama' => 'organigrama_uuid',
    ];

    /** Tipo de contenido por extensión de los archivos del manifiesto. */
    private const TIPOS = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    public function __construct(
        private readonly FilesMediaServiceInterface $archivos,
        private readonly ResponsableDeDependencia $responsables,
    ) {}

    /**
     * Carga el contenido del manifiesto en las dependencias activas con ese nombre.
     *
     * @param  string  $directorio  Carpeta que contiene `oficial.json` y las subcarpetas de archivos.
     * @return array{imagenes: int, perfiles: int, omitidas: int} Cuántas imágenes se guardaron, cuántos perfiles
     *                                                            se completaron y cuántas dependencias del
     *                                                            manifiesto no existen en la base.
     *
     * @throws InvalidArgumentException Si falta el manifiesto, no es JSON válido o cita un archivo que no existe.
     */
    public function cargar(string $directorio): array
    {
        $cuenta = ['imagenes' => 0, 'perfiles' => 0, 'omitidas' => 0];

        foreach ($this->leerManifiesto($directorio) as $nombre => $contenido) {
            $dependencia = Dependencia::query()->activas()->where('nombre', $nombre)->first();
            if ($dependencia === null) {
                $cuenta['omitidas']++;

                continue;
            }

            $cuenta['imagenes'] += $this->cargarImagenes($dependencia, $contenido, $directorio);
            $cuenta['perfiles'] += $this->cargarPerfil($dependencia, $contenido['perfil'] ?? []) ? 1 : 0;
        }

        return $cuenta;
    }

    /**
     * Lee el manifiesto y comprueba que cada archivo citado exista antes de tocar la base.
     *
     * @return array<string, array<string, mixed>>
     */
    private function leerManifiesto(string $directorio): array
    {
        $ruta = $directorio.'/oficial.json';
        if (! is_file($ruta)) {
            throw new InvalidArgumentException("No existe el manifiesto {$ruta}.");
        }

        try {
            $datos = json_decode((string) file_get_contents($ruta), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $excepcion) {
            throw new InvalidArgumentException("El manifiesto {$ruta} no es JSON válido.", 0, $excepcion);
        }

        $dependencias = (array) ($datos['dependencias'] ?? []);
        foreach ($dependencias as $contenido) {
            foreach (array_keys(self::COLUMNAS) as $clave) {
                if (isset($contenido[$clave]) && ! is_file($directorio.'/'.$contenido[$clave])) {
                    throw new InvalidArgumentException("El manifiesto cita un archivo que no existe: {$contenido[$clave]}.");
                }
            }
        }

        return $dependencias;
    }

    /**
     * Sube cada imagen del manifiesto cuya columna sigue vacía y la deja asignada.
     *
     * @param  array<string, mixed>  $contenido  Entrada del manifiesto para esta dependencia.
     * @return int Imágenes guardadas.
     */
    private function cargarImagenes(Dependencia $dependencia, array $contenido, string $directorio): int
    {
        $guardadas = 0;

        foreach (self::COLUMNAS as $clave => $columna) {
            if (! isset($contenido[$clave]) || $dependencia->getAttribute($columna) !== null) {
                continue;
            }

            $dependencia->setAttribute($columna, $this->subir($directorio.'/'.$contenido[$clave])->uuid);
            $guardadas++;
        }

        if ($guardadas > 0) {
            $dependencia->save();
            // La foto del responsable es del servidor: se la damos al servidor además de la dependencia.
            $this->responsables->asegurar($dependencia);
        }

        return $guardadas;
    }

    /**
     * Guarda el perfil del responsable solo si la dependencia no tiene ninguno.
     *
     * @param  array<string, list<string>>  $perfil  `formacion` y `experiencia` del manifiesto.
     * @return bool Si se completó el perfil.
     */
    private function cargarPerfil(Dependencia $dependencia, array $perfil): bool
    {
        if ($perfil === [] || array_filter($dependencia->perfilDelResponsable()) !== []) {
            return false;
        }

        $dependencia->responsable_perfil = $perfil;
        $dependencia->save();

        return true;
    }

    /**
     * Sube un archivo del manifiesto a la mediateca como imagen.
     */
    private function subir(string $ruta): FileMedia
    {
        $extension = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
        $archivo = new UploadedFile($ruta, basename($ruta), self::TIPOS[$extension] ?? null, null, true);

        return $this->archivos->upload($archivo, FileMedia::USO_IMAGEN);
    }
}
