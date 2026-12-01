<?php

declare(strict_types=1);

namespace App\DTOs\Pqrsd;

use App\Enums\CanalRespuestaPqrsd;
use App\Enums\TipoDocumentoPqrsd;
use App\Enums\TipoPersonaPqrsd;
use App\Enums\TipoPqrsd;

/**
 * Lo que el ciudadano declaró al radicar, ya validado y tipado.
 *
 * Una solicitud anónima llega con todos los campos de identidad en `null`: el `FormRequest` los
 * excluye antes de construir este objeto, así que el servicio no tiene que decidir qué descartar.
 */
final readonly class DatosDeRadicacion
{
    public function __construct(
        public TipoPqrsd $tipo,
        public string $objeto,
        public bool $esAnonima,
        public ?TipoPersonaPqrsd $tipoPersona,
        public ?string $nombreRazonSocial,
        public ?TipoDocumentoPqrsd $tipoDocumento,
        public ?string $numeroDocumento,
        public ?string $correo,
        public ?string $telefono,
        public ?string $direccion,
        public ?string $barrioVereda,
        public ?string $municipio,
        public string $pais,
        public ?CanalRespuestaPqrsd $canalRespuesta,
        public ?string $dependenciaNombre,
    ) {}
}
