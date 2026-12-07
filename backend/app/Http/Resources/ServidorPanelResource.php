<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\PerfilFuncionario;
use App\Models\Persona;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Servidor en el panel: incluye el documento descifrado solo para usuarios
 * autorizados del módulo `servidores`.
 *
 * @mixin Persona
 */
final class ServidorPanelResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $vinculacion = $this->vinculaciones->first();
        $perfil = PerfilFuncionario::desdeCargo($vinculacion?->cargo);

        return [
            'uuid' => $this->uuid,
            'nombres_apellidos' => $this->nombres_apellidos,
            'numero_documento' => $this->numero_documento,
            'tipo_documento' => $this->tipoDocumento === null ? null : ['id' => $this->tipoDocumento->id, 'codigo' => $this->tipoDocumento->codigo, 'nombre' => $this->tipoDocumento->nombre],
            'pais_nacimiento_id' => $this->pais_nacimiento_id,
            'departamento_nacimiento_id' => $this->departamento_nacimiento_id,
            'ciudad_nacimiento' => $this->ciudad_nacimiento,
            'es_pep' => (bool) $this->es_pep,
            'perfil' => $perfil->value,
            'perfil_etiqueta' => $perfil->etiqueta(),
            'es_responsable' => $vinculacion !== null && $vinculacion->es_responsable,
            // Ruta del panel: la foto se ve aunque el servidor aún no esté publicado.
            'foto_url' => $this->foto_uuid === null ? null : '/api/v1/panel/servidores/'.$this->uuid.'/foto',
            'fecha_publicacion' => $this->fecha_publicacion,
            'retirado_en' => $this->retirado_en?->toIso8601String(),
            'vinculacion' => $vinculacion === null ? null : [
                'id' => $vinculacion->id,
                'dependencia_id' => $vinculacion->dependencia_id,
                'tipo_vinculacion_id' => $vinculacion->tipo_vinculacion_id,
                'cargo' => $vinculacion->cargo,
                'correo_institucional' => $vinculacion->correo_institucional,
                'telefono_institucional' => $vinculacion->telefono_institucional,
                'escala_salarial_id' => $vinculacion->escala_salarial_id,
                'desde' => $vinculacion->desde->toDateString(),
                'hasta' => $vinculacion->hasta?->toDateString(),
                'acto' => $vinculacion->acto,
                'fecha_publicacion' => $vinculacion->fecha_publicacion,
            ],
            'formaciones' => $this->whenLoaded('formaciones', fn () => $this->formaciones),
            'experiencias' => $this->whenLoaded('experiencias', fn () => $this->experiencias),
        ];
    }
}
