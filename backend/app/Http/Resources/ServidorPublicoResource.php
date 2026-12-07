<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * Fila de `per.v_servidor_publico` para el directorio 1.5.
 *
 * Solo expone la lista blanca de la vista; no hay documento, tipo de documento
 * ni condición PEP.
 */
/**
 * @property string $uuid
 * @property string|null $foto_uuid
 * @property string $nombres_apellidos
 * @property string $cargo
 * @property string $dependencia
 * @property string $dependencia_uuid
 * @property string $tipo_vinculacion
 * @property string|null $correo_institucional
 * @property string|null $telefono_institucional
 * @property string $desde
 * @property string|null $codigo
 * @property string|null $categoria
 * @property string|null $grado
 * @property string|null $valor
 * @property object{objeto: string, valor_total: string|null, fecha_inicio: string, fecha_fin: string|null}|null $contrato
 * @property Collection<int, object>|null $formaciones
 * @property Collection<int, object>|null $experiencias
 */
final class ServidorPublicoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var object{objeto: string, valor_total: string|null, fecha_inicio: string, fecha_fin: string|null}|null $contrato */
        $contrato = data_get($this->resource, 'contrato');
        /** @var array<int, array<string, mixed>>|null $formaciones */
        $formaciones = data_get($this->resource, 'formaciones');
        /** @var array<int, array<string, mixed>>|null $experiencias */
        $experiencias = data_get($this->resource, 'experiencias');

        return [
            'uuid' => $this->uuid,
            'nombres_apellidos' => $this->nombres_apellidos,
            'cargo' => $this->cargo,
            'dependencia' => $this->dependencia,
            'dependencia_uuid' => $this->dependencia_uuid,
            'tipo_vinculacion' => $this->tipo_vinculacion,
            'correo_institucional' => $this->correo_institucional,
            'telefono_institucional' => $this->telefono_institucional,
            'desde' => $this->desde,
            'foto_url' => $this->foto_uuid === null ? null : '/api/v1/servidores/'.$this->uuid.'/foto',
            'lugar_nacimiento' => [
                'ciudad' => data_get($this->resource, 'ciudad_nacimiento'),
                'departamento' => data_get($this->resource, 'departamento_nacimiento'),
                'pais' => data_get($this->resource, 'pais_nacimiento'),
            ],
            'escala' => $this->codigo === null ? null : [
                'codigo' => $this->codigo,
                'categoria' => $this->categoria,
                'grado' => $this->grado,
                'valor' => $this->valor,
            ],
            'formaciones' => $formaciones === null ? [] : array_map(static fn (array $f): array => [
                'nivel' => $f['nivel'],
                'titulo' => $f['titulo'],
                'institucion' => $f['institucion'],
                'anio' => $f['anio'],
            ], $formaciones),
            'experiencias' => $experiencias === null ? [] : array_map(static fn (array $e): array => [
                'entidad' => $e['entidad'],
                'cargo' => $e['cargo'],
                'desde' => $e['desde'],
                'hasta' => $e['hasta'],
            ], $experiencias),
            'contrato' => $contrato === null ? null : [
                'objeto' => $contrato->objeto,
                'valor_total' => $contrato->valor_total,
                'fecha_inicio' => $contrato->fecha_inicio,
                'fecha_fin' => $contrato->fecha_fin,
            ],
        ];
    }
}
