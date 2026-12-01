<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\PqrsdRepositoryInterface;
use App\Contracts\Services\PqrsdServiceInterface;
use App\DTOs\Pqrsd\DatosDeRadicacion;
use App\Enums\EstadoPqrsd;
use App\Exceptions\AnexoNoGuardado;
use App\Exceptions\SolicitudNoEncontrada;
use App\Mail\AcuseReciboPqrsd;
use App\Models\PqrsdSolicitud;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Los casos de uso públicos de PQRSD.
 *
 * Nada de lo que la persona escribió se registra en el log: los fallos se anotan con el id de la
 * solicitud y la clase de la excepción, jamás con correo, nombre ni texto.
 */
final class PqrsdService implements PqrsdServiceInterface
{
    /** Alfabeto del código de seguimiento: sin I, O, 0 ni 1, que se confunden al copiarlos. */
    private const ALFABETO_DEL_CODIGO = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const GRUPOS_DEL_CODIGO = 4;

    private const LARGO_DEL_GRUPO = 5;

    public function __construct(private readonly PqrsdRepositoryInterface $solicitudes) {}

    public function radicar(DatosDeRadicacion $datos, array $anexos, string $ipOrigen): PqrsdSolicitud
    {
        $rutas = [];

        try {
            $solicitud = DB::transaction(function () use ($datos, $anexos, $ipOrigen, &$rutas): PqrsdSolicitud {
                $solicitud = $this->guardarSolicitud($datos, $ipOrigen);
                $this->solicitudes->registrarEvento($solicitud, EstadoPqrsd::RADICADA);

                foreach ($anexos as $anexo) {
                    $rutas[] = $this->guardarAnexo($solicitud, $anexo);
                }

                $this->solicitudes->registrarAcuse($solicitud, $datos->correo !== null);

                return $solicitud;
            });
        } catch (Throwable $excepcion) {
            // La transacción deshizo las filas; los archivos ya escritos no se deshacen solos.
            Storage::disk(PqrsdSolicitud::ANEXO_DISCO)->delete($rutas);

            throw $excepcion;
        }

        if ($datos->correo !== null) {
            $this->encolarAcuse($solicitud, $datos->correo);
        }

        return $solicitud->load(['eventos', 'acuse']);
    }

    public function seguimiento(string $codigo): PqrsdSolicitud
    {
        $normalizado = $this->normalizarCodigo($codigo);

        if ($normalizado === '') {
            throw SolicitudNoEncontrada::porCodigo();
        }

        return $this->solicitudes->buscarPorCodigo($normalizado) ?? throw SolicitudNoEncontrada::porCodigo();
    }

    private function guardarSolicitud(DatosDeRadicacion $datos, string $ipOrigen): PqrsdSolicitud
    {
        $anio = now()->year;
        $dependenciaId = $datos->dependenciaNombre === null
            ? null
            : $this->solicitudes->buscarIdDeDependencia($datos->dependenciaNombre);

        return $this->solicitudes->crear([
            'radicado_anio' => $anio,
            'radicado_consecutivo' => $this->solicitudes->reservarConsecutivo($anio),
            'codigo_seguimiento' => $this->generarCodigo(),
            'tipo' => $datos->tipo,
            'estado' => EstadoPqrsd::RADICADA,
            'es_anonima' => $datos->esAnonima,
            'tipo_persona' => $datos->tipoPersona,
            'nombre_razon_social' => $datos->nombreRazonSocial,
            'tipo_documento' => $datos->tipoDocumento,
            'numero_documento' => $datos->numeroDocumento,
            'correo' => $datos->correo,
            'telefono' => $datos->telefono,
            'direccion' => $datos->direccion,
            'barrio_vereda' => $datos->barrioVereda,
            'municipio' => $datos->municipio,
            'pais' => $datos->pais,
            'canal_respuesta' => $datos->canalRespuesta,
            'dependencia_id' => $dependenciaId,
            'objeto' => $datos->objeto,
            'anexos_count' => 0,
            'aceptacion_condiciones_en' => now(),
            // «Anónima significa anónima»: en esa modalidad ni la IP se conserva.
            'ip_origen' => $datos->esAnonima ? null : $ipOrigen,
        ])->refresh();
    }

    /**
     * Guarda un adjunto en el disco privado con un nombre al azar —el original sólo se anota— y
     * suma uno al contador de la solicitud.
     *
     * @return string Ruta relativa en el disco, para deshacer la escritura si la radicación falla.
     */
    private function guardarAnexo(PqrsdSolicitud $solicitud, UploadedFile $anexo): string
    {
        $ruta = $anexo->store("pqrsd/{$solicitud->radicado_anio}/{$solicitud->uuid}", PqrsdSolicitud::ANEXO_DISCO);

        // El disco no lanza (`throw => false`): un fallo de escritura llega como `false`.
        if ($ruta === false) {
            throw AnexoNoGuardado::delArchivo($solicitud->id);
        }

        $this->solicitudes->registrarAnexo(
            $solicitud,
            $this->recortarNombre($anexo->getClientOriginalName()),
            $ruta,
            (string) $anexo->getMimeType(),
            (int) $anexo->getSize(),
        );

        $solicitud->increment('anexos_count');

        return $ruta;
    }

    /**
     * El nombre original cabe en la columna: si es más largo se recorta el cuerpo y se conserva la
     * extensión. RN-B1-010 impide rechazar un adjunto por su nombre.
     */
    private function recortarNombre(string $nombre): string
    {
        $maximo = PqrsdSolicitud::ANEXO_NOMBRE_MAXIMO;

        if (mb_strlen($nombre) <= $maximo) {
            return $nombre;
        }

        $extension = pathinfo($nombre, PATHINFO_EXTENSION);
        $sufijo = $extension === '' ? '' : '.'.mb_substr($extension, 0, 20);

        return mb_substr($nombre, 0, $maximo - mb_strlen($sufijo)).$sufijo;
    }

    /**
     * Encola el acuse por correo. Un fallo de la cola no tumba la radicación —la solicitud ya está
     * guardada y la persona recibe su acuse en pantalla— pero se corrige la constancia.
     */
    private function encolarAcuse(PqrsdSolicitud $solicitud, string $correo): void
    {
        try {
            Mail::to($correo)->queue(new AcuseReciboPqrsd(
                $solicitud->radicado,
                $solicitud->codigo_seguimiento,
                $solicitud->tipo->etiqueta(),
                $solicitud->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            ));
        } catch (Throwable $excepcion) {
            $this->solicitudes->registrarAcuse($solicitud, false);
            Log::warning('pqrsd.acuse_no_encolado', ['solicitud_id' => $solicitud->id, 'excepcion' => $excepcion::class]);
        }
    }

    /**
     * Código de seguimiento al azar y sin relación con el radicado: 20 caracteres de un alfabeto
     * de 32 (100 bits), en cuatro grupos de cinco. La unicidad la garantiza además el índice.
     */
    private function generarCodigo(): string
    {
        $limite = strlen(self::ALFABETO_DEL_CODIGO) - 1;
        $grupos = [];

        for ($g = 0; $g < self::GRUPOS_DEL_CODIGO; $g++) {
            $grupo = '';
            for ($i = 0; $i < self::LARGO_DEL_GRUPO; $i++) {
                $grupo .= self::ALFABETO_DEL_CODIGO[random_int(0, $limite)];
            }
            $grupos[] = $grupo;
        }

        return implode('-', $grupos);
    }

    /**
     * Lleva lo que escribió la persona a la forma guardada: mayúsculas, sin guiones ni espacios y
     * reagrupado. Un código que no tenga el largo exacto no puede existir, y se devuelve vacío.
     */
    private function normalizarCodigo(string $codigo): string
    {
        $limpio = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $codigo));

        if (strlen($limpio) !== self::GRUPOS_DEL_CODIGO * self::LARGO_DEL_GRUPO) {
            return '';
        }

        return implode('-', str_split($limpio, self::LARGO_DEL_GRUPO));
    }
}
