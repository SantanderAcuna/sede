<?php

declare(strict_types=1);

namespace App\Services\Cms\Bloques;

use Illuminate\Validation\ValidationException;
use stdClass;

/**
 * Galería de imágenes (`cms.bloque_galeria` y sus ítems en `cms.galeria_item`).
 *
 * Cada imagen lleva su texto alternativo: en una galería no hay imágenes decorativas.
 */
final class SubtipoGaleria extends SubtipoBase
{
    private const MAXIMO_DE_IMAGENES = 60;

    /**
     * {@inheritDoc}
     */
    public function tabla(): string
    {
        return 'cms.bloque_galeria';
    }

    /**
     * {@inheritDoc}
     */
    public function tablaDeHijos(): string
    {
        return 'cms.galeria_item';
    }

    /**
     * {@inheritDoc}
     */
    public function columnaDeHijos(): string
    {
        return 'galeria_bloque_id';
    }

    /**
     * {@inheritDoc}
     */
    public function reglas(): array
    {
        return [
            'contenido.titulo' => ['sometimes', 'nullable', 'string', 'max:200'],
            'contenido.columnas' => ['sometimes', 'integer', 'between:1,6'],
            'contenido.items' => ['required', 'array', 'min:1', 'max:'.self::MAXIMO_DE_IMAGENES],
            'contenido.items.*.medio_uuid' => ['required', 'uuid'],
            'contenido.items.*.alt' => ['required', 'string', 'max:1000'],
            'contenido.items.*.pie' => ['sometimes', 'nullable', 'string', 'max:300'],
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function fila(array $contenido, ResolvedorDeReferencias $referencias): array
    {
        return ['titulo' => $this->texto($contenido, 'titulo'), 'columnas' => $this->entero($contenido, 'columnas', 3)];
    }

    /**
     * {@inheritDoc}
     */
    public function hijos(array $contenido, ResolvedorDeReferencias $referencias): array
    {
        $filas = [];
        foreach ($this->elementos($contenido, 'items') as $posicion => $item) {
            $alt = $this->texto($item, 'alt');
            if ($alt === null) {
                throw ValidationException::withMessages(["contenido.items.{$posicion}.alt" => ['Describe la imagen.']]);
            }
            $filas[] = [
                'medio_id' => $referencias->porUuid('cms.medio', $item['medio_uuid'] ?? null, "items.{$posicion}.medio_uuid"),
                'alt' => $alt,
                'pie' => $this->texto($item, 'pie'),
                'orden' => $posicion,
            ];
        }

        return $filas;
    }

    /**
     * {@inheritDoc}
     */
    public function contenido(stdClass $fila, array $hijos, ResolvedorDeReferencias $referencias): array
    {
        $items = [];
        foreach ($hijos as $hijo) {
            $items[] = ['medio_uuid' => $referencias->uuidDe('cms.medio', (int) $hijo->medio_id), 'alt' => $hijo->alt, 'pie' => $hijo->pie];
        }

        return ['titulo' => $fila->titulo, 'columnas' => (int) $fila->columnas, 'items' => $items];
    }
}
