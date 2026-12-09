<?php

declare(strict_types=1);

namespace App\Services\Cms\Bloques;

use Illuminate\Validation\ValidationException;
use stdClass;

/**
 * Video propio o externo (`cms.bloque_video`).
 *
 * Reglas de accesibilidad: todo video lleva su guion o transcripción en texto (WCAG 1.2.1 y 1.2.8); no se reproduce solo (autoplay) y
 * las direcciones de subtítulos, audiodescripción y lengua de señas son seguras. Los subtítulos declarados exigen su archivo. Los subtítulos
 * no son obligatorios: los videos son externos (YouTube, Vimeo…) y sus subtítulos viven en el proveedor, donde no se pueden comprobar.
 */
final class SubtipoVideo extends SubtipoBase
{
    private const PROVEEDORES = ['youtube', 'vimeo', 'propio', 'otro'];

    /**
     * {@inheritDoc}
     */
    public function tabla(): string
    {
        return 'cms.bloque_video';
    }

    /**
     * {@inheritDoc}
     */
    public function reglas(): array
    {
        return [
            'contenido.medio_uuid' => ['sometimes', 'nullable', 'uuid'],
            'contenido.url_externa' => ['sometimes', 'nullable', 'url', 'max:1000'],
            'contenido.proveedor' => ['sometimes', 'nullable', 'in:'.implode(',', self::PROVEEDORES)],
            'contenido.tiene_subtitulos' => ['sometimes', 'boolean'],
            'contenido.subtitulos_url' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'contenido.tiene_audiodescripcion' => ['sometimes', 'boolean'],
            'contenido.audiodescripcion_url' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'contenido.guion_texto' => ['sometimes', 'nullable', 'string', 'max:100000'],
            'contenido.lengua_senas_url' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'contenido.autoplay' => ['sometimes', 'boolean'],
            'contenido.duracion_seg' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function fila(array $contenido, ResolvedorDeReferencias $referencias): array
    {
        $medio = $this->texto($contenido, 'medio_uuid');
        $externa = $this->texto($contenido, 'url_externa');
        if ($medio === null && $externa === null) {
            throw ValidationException::withMessages(['contenido.medio_uuid' => ['Indica el video: un medio de la mediateca o una dirección externa.']]);
        }
        $this->exigirAccesibilidad($contenido);

        $direcciones = [];
        foreach (['subtitulos_url', 'audiodescripcion_url', 'lengua_senas_url'] as $campo) {
            $direcciones[$campo] = $this->texto($contenido, $campo);
            $this->exigirDestinoSeguro($direcciones[$campo], $campo);
        }

        return [
            'medio_id' => $referencias->porUuidONulo('cms.medio', $medio, 'medio_uuid'),
            'url_externa' => $externa,
            'proveedor' => $this->texto($contenido, 'proveedor'),
            'tiene_subtitulos' => $this->booleano($contenido, 'tiene_subtitulos', false),
            'tiene_audiodescripcion' => $this->booleano($contenido, 'tiene_audiodescripcion', false),
            'guion_texto' => $this->texto($contenido, 'guion_texto'),
            'autoplay' => false,
            'duracion_seg' => $contenido['duracion_seg'] ?? null,
        ] + $direcciones;
    }

    /**
     * {@inheritDoc}
     */
    public function contenido(stdClass $fila, array $hijos, ResolvedorDeReferencias $referencias): array
    {
        return [
            'medio_uuid' => $referencias->uuidDe('cms.medio', $fila->medio_id === null ? null : (int) $fila->medio_id),
            'url_externa' => $fila->url_externa,
            'proveedor' => $fila->proveedor,
            'tiene_subtitulos' => (bool) $fila->tiene_subtitulos,
            'subtitulos_url' => $fila->subtitulos_url,
            'tiene_audiodescripcion' => (bool) $fila->tiene_audiodescripcion,
            'audiodescripcion_url' => $fila->audiodescripcion_url,
            'guion_texto' => $fila->guion_texto,
            'lengua_senas_url' => $fila->lengua_senas_url,
            'autoplay' => (bool) $fila->autoplay,
            'duracion_seg' => $fila->duracion_seg === null ? null : (int) $fila->duracion_seg,
        ];
    }

    /**
     * @param  array<string, mixed>  $contenido
     *
     * @throws ValidationException
     */
    private function exigirAccesibilidad(array $contenido): void
    {
        $subtitulos = $this->booleano($contenido, 'tiene_subtitulos', false);
        if ($this->booleano($contenido, 'autoplay', false)) {
            throw ValidationException::withMessages(['contenido.autoplay' => ['El video no puede reproducirse solo: quien lo ve decide cuándo.']]);
        }
        if ($subtitulos && $this->texto($contenido, 'subtitulos_url') === null) {
            throw ValidationException::withMessages(['contenido.subtitulos_url' => ['Indica el archivo de subtítulos.']]);
        }
        if ($this->texto($contenido, 'guion_texto') === null) {
            throw ValidationException::withMessages(['contenido.guion_texto' => ['El video lleva su guion o transcripción en texto.']]);
        }
    }
}
