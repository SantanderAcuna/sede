<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Fila de `per.v_servidor_publico` para el directorio 1.5.
 *
 * Solo expone la lista blanca de la vista; no hay documento, tipo de documento
 * ni condición PEP.
 */
/**
 * @property string $uuid
 * @property string $nombres_apellidos
 * @property string $cargo
 * @property string $dependencia
 * @property string $tipo_vinculacion
 * @property string|null $correo_institucional
 * @property string|null $telefono_institucional
 * @property string $desde
 * @property string|null $codigo
 * @property string|null $categoria
 * @property string|null $grado
 * @property string|null $valor
 */
final class ServidorPublicoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'nombres_apellidos' => $this->nombres_apellidos,
            'cargo' => $this->cargo,
            'dependencia' => $this->dependencia,
            'tipo_vinculacion' => $this->tipo_vinculacion,
            'correo_institucional' => $this->correo_institucional,
            'telefono_institucional' => $this->telefono_institucional,
            'desde' => $this->desde,
            'escala' => $this->codigo === null ? null : [
                'codigo' => $this->codigo,
                'categoria' => $this->categoria,
                'grado' => $this->grado,
                'valor' => $this->valor,
            ],
        ];
    }
}
