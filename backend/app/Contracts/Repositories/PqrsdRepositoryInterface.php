<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Enums\EstadoPqrsd;
use App\Models\PqrsdSolicitud;

/**
 * El acceso a las solicitudes ciudadanas (PQRSD) y a lo que cuelga de ellas.
 *
 * Las solicitudes guardan datos personales: este contrato no ofrece ninguna lectura que los
 * entregue a quien no radicó. La búsqueda por código de seguimiento es la única puerta pública y
 * quien la use es responsable de no exponer más que el estado y las fechas.
 */
interface PqrsdRepositoryInterface
{
    /**
     * Reserva el siguiente consecutivo de radicado del año, sin repetidos ni huecos aunque dos
     * radicaciones coincidan. Debe llamarse dentro de la transacción que guarda la solicitud: el
     * bloqueo de fila del contador se mantiene hasta su cierre.
     *
     * @param  int  $anio  Año calendario del radicado; cada año cuenta desde uno.
     * @return int Consecutivo reservado, a partir de 1.
     */
    public function reservarConsecutivo(int $anio): int;

    /**
     * Guarda la solicitud.
     *
     * @param  array<string, mixed>  $atributos  Columnas de `pqrsd.solicitud`, ya validadas.
     */
    public function crear(array $atributos): PqrsdSolicitud;

    /**
     * Anota que la solicitud alcanzó un estado: una fila de la línea de eventos.
     */
    public function registrarEvento(PqrsdSolicitud $solicitud, EstadoPqrsd $estado): void;

    /**
     * Anota un adjunto ya guardado en el disco privado.
     *
     * @param  string  $nombreOriginal  Nombre con el que lo subió la persona; sólo para auditoría.
     * @param  string  $ruta  Ruta relativa en el disco privado, única.
     * @param  string  $mime  Tipo detectado por el servidor.
     * @param  int  $tamanoBytes  Tamaño en bytes.
     */
    public function registrarAnexo(PqrsdSolicitud $solicitud, string $nombreOriginal, string $ruta, string $mime, int $tamanoBytes): void;

    /**
     * Anota que se emitió el acuse de recibo.
     *
     * @param  bool  $porCorreo  Si además de la pantalla se encoló el correo.
     */
    public function registrarAcuse(PqrsdSolicitud $solicitud, bool $porCorreo): void;

    /**
     * La solicitud con ese código de seguimiento, con sus eventos cargados en orden, o `null`.
     *
     * @param  string  $codigo  Código ya normalizado (mayúsculas y con guiones).
     */
    public function buscarPorCodigo(string $codigo): ?PqrsdSolicitud;

    /**
     * Id de la dependencia publicada con ese nombre, o `null` si no existe o está retirada.
     */
    public function buscarIdDeDependencia(string $nombre): ?int;
}
