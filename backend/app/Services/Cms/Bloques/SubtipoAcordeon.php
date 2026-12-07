<?php

declare(strict_types=1);

namespace App\Services\Cms\Bloques;

use App\Support\Html\SanitizadorHtml;
use App\Support\Noticias\ContenidoNoticia;
use Illuminate\Validation\ValidationException;
use stdClass;

/**
 * Acordeón de preguntas o secciones (`cms.bloque_acordeon` y sus ítems en `cms.acordeon_item`).
 *
 * El contenido de cada ítem se sanea igual que un bloque de texto.
 */
final class SubtipoAcordeon extends SubtipoBase
{
    private const MAXIMO_DE_ITEMS = 100;

    /**
     * {@inheritDoc}
     */
    public function tabla(): string
    {
        return 'cms.bloque_acordeon';
    }

    /**
     * {@inheritDoc}
     */
    public function tablaDeHijos(): string
    {
        return 'cms.acordeon_item';
    }

    /**
     * {@inheritDoc}
     */
    public function columnaDeHijos(): string
    {
        return 'acordeon_bloque_id';
    }

    /**
     * {@inheritDoc}
     */
    public function reglas(): array
    {
        return [
            'contenido.titulo' => ['sometimes', 'nullable', 'string', 'max:250'],
            'contenido.permite_multiples_abiertos' => ['sometimes', 'boolean'],
            'contenido.items' => ['required', 'array', 'min:1', 'max:'.self::MAXIMO_DE_ITEMS],
            'contenido.items.*.titulo' => ['required', 'string', 'max:250'],
            'contenido.items.*.contenido_html' => ['required', 'string', 'max:100000'],
            'contenido.items.*.abierto_por_defecto' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function fila(array $contenido, ResolvedorDeReferencias $referencias): array
    {
        return [
            'titulo' => $this->texto($contenido, 'titulo'),
            'permite_multiples_abiertos' => $this->booleano($contenido, 'permite_multiples_abiertos', true),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function hijos(array $contenido, ResolvedorDeReferencias $referencias): array
    {
        $filas = [];
        foreach ($this->elementos($contenido, 'items') as $posicion => $item) {
            $html = ContenidoNoticia::limpio((string) ($item['contenido_html'] ?? ''), new SanitizadorHtml([]));
            if (ContenidoNoticia::sinTexto($html)) {
                throw ValidationException::withMessages(["contenido.items.{$posicion}.contenido_html" => ['El texto no puede quedar vacío.']]);
            }
            $filas[] = [
                'titulo' => (string) ($item['titulo'] ?? ''),
                'contenido_html' => $html,
                'orden' => $posicion,
                'abierto_por_defecto' => $this->booleano($item, 'abierto_por_defecto', false),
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
            $items[] = ['titulo' => $hijo->titulo, 'contenido_html' => $hijo->contenido_html, 'abierto_por_defecto' => (bool) $hijo->abierto_por_defecto];
        }

        return ['titulo' => $fila->titulo, 'permite_multiples_abiertos' => (bool) $fila->permite_multiples_abiertos, 'items' => $items];
    }
}
