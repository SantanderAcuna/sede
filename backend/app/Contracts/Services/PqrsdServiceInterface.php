<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\DTOs\Pqrsd\DatosDeRadicacion;
use App\Exceptions\SolicitudNoEncontrada;
use App\Models\PqrsdSolicitud;
use Illuminate\Http\UploadedFile;

/**
 * Los casos de uso públicos de PQRSD: radicar y consultar el seguimiento.
 */
interface PqrsdServiceInterface
{
    /**
     * Radica la solicitud: asigna radicado (año y consecutivo) y código de seguimiento, guarda
     * los adjuntos en el disco privado, anota el estado inicial y el acuse de recibo y, si hay
     * correo, encola el acuse por correo. Todo o nada: si algo falla no queda solicitud ni archivos.
     *
     * @param  DatosDeRadicacion  $datos  Lo declarado por la persona, ya validado.
     * @param  list<UploadedFile>  $anexos  Adjuntos ya validados en tipo y tamaño; puede ir vacío.
     * @param  string  $ipOrigen  IP del cliente, que se guarda como antecedente anti-abuso.
     */
    public function radicar(DatosDeRadicacion $datos, array $anexos, string $ipOrigen): PqrsdSolicitud;

    /**
     * La solicitud identificada por su código de seguimiento, con la línea de eventos.
     *
     * @param  string  $codigo  Código tal como lo escribió la persona; se admiten minúsculas y falta de guiones.
     *
     * @throws SolicitudNoEncontrada Si no existe, con la misma respuesta para un código mal formado y para uno desconocido.
     */
    public function seguimiento(string $codigo): PqrsdSolicitud;
}
