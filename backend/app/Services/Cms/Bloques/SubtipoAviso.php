<?php

declare(strict_types=1);

namespace App\Services\Cms\Bloques;

use stdClass;

/**
 * Aviso o alerta con vigencia (`cms.bloque_aviso`).
 *
 * El mensaje es texto plano: un aviso no lleva formato. La vigencia es opcional y, si tiene los dos extremos, el final no
 * puede ser anterior al inicio.
 */
final class SubtipoAviso extends SubtipoBase
{
    /**
     * {@inheritDoc}
     */
    public function tabla(): string
    {
        return 'cms.bloque_aviso';
    }

    /**
     * {@inheritDoc}
     */
    public function reglas(): array
    {
        return [
            'contenido.tipo_aviso' => ['required', 'string', 'max:40'],
            'contenido.mensaje' => ['required', 'string', 'max:2000'],
            'contenido.vigente_desde' => ['sometimes', 'nullable', 'date'],
            'contenido.vigente_hasta' => ['sometimes', 'nullable', 'date', 'after_or_equal:contenido.vigente_desde'],
            'contenido.url_destino' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function fila(array $contenido, ResolvedorDeReferencias $referencias): array
    {
        $destino = $this->texto($contenido, 'url_destino');
        $this->exigirDestinoSeguro($destino, 'url_destino');

        return [
            'tipo_aviso_id' => $referencias->porCodigo('cms.tipo_aviso', $contenido['tipo_aviso'], 'tipo_aviso'),
            'mensaje' => strip_tags((string) $contenido['mensaje']),
            'vigente_desde' => $this->texto($contenido, 'vigente_desde'),
            'vigente_hasta' => $this->texto($contenido, 'vigente_hasta'),
            'url_destino' => $destino,
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function contenido(stdClass $fila, array $hijos, ResolvedorDeReferencias $referencias): array
    {
        return [
            'tipo_aviso' => $referencias->codigoDe('cms.tipo_aviso', (int) $fila->tipo_aviso_id),
            'mensaje' => $fila->mensaje,
            'vigente_desde' => $fila->vigente_desde === null ? null : date(DATE_ATOM, (int) strtotime((string) $fila->vigente_desde)),
            'vigente_hasta' => $fila->vigente_hasta === null ? null : date(DATE_ATOM, (int) strtotime((string) $fila->vigente_hasta)),
            'url_destino' => $fila->url_destino,
        ];
    }
}
