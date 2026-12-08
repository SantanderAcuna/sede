<?php

declare(strict_types=1);

namespace App\Services\Cms\Bloques;

use Illuminate\Validation\ValidationException;
use stdClass;

/**
 * Tabla de datos (`cms.bloque_tabla` y sus filas en `cms.tabla_fila`).
 *
 * Las celdas son texto plano: el sitio las escribe escapadas. La leyenda y los títulos de columna son obligatorios porque son lo
 * que permite a un lector de pantalla nombrar la tabla y cada dato.
 */
final class SubtipoTabla extends SubtipoBase
{
    private const MINIMO_DE_COLUMNAS = 2;

    private const MAXIMO_DE_COLUMNAS = 8;

    private const MAXIMO_DE_FILAS = 100;

    /**
     * {@inheritDoc}
     */
    public function tabla(): string
    {
        return 'cms.bloque_tabla';
    }

    /**
     * {@inheritDoc}
     */
    public function tablaDeHijos(): string
    {
        return 'cms.tabla_fila';
    }

    /**
     * {@inheritDoc}
     */
    public function columnaDeHijos(): string
    {
        return 'tabla_bloque_id';
    }

    /**
     * {@inheritDoc}
     */
    public function reglas(): array
    {
        return [
            'contenido.leyenda' => ['required', 'string', 'max:250'],
            'contenido.columnas' => ['required', 'array', 'list', 'min:'.self::MINIMO_DE_COLUMNAS, 'max:'.self::MAXIMO_DE_COLUMNAS],
            'contenido.columnas.*' => ['required', 'string', 'max:150'],
            'contenido.encabezado_de_fila' => ['sometimes', 'boolean'],
            'contenido.ordenable' => ['sometimes', 'boolean'],
            'contenido.filas' => ['required', 'array', 'list', 'min:1', 'max:'.self::MAXIMO_DE_FILAS],
            'contenido.filas.*' => ['required', 'array', 'list', 'max:'.self::MAXIMO_DE_COLUMNAS],
            'contenido.filas.*.*' => ['present', 'nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function fila(array $contenido, ResolvedorDeReferencias $referencias): array
    {
        return [
            'leyenda' => (string) $this->texto($contenido, 'leyenda'),
            'columnas' => json_encode($contenido['columnas'] ?? [], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'encabezado_de_fila' => $this->booleano($contenido, 'encabezado_de_fila', true),
            'ordenable' => $this->booleano($contenido, 'ordenable', false),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function hijos(array $contenido, ResolvedorDeReferencias $referencias): array
    {
        $columnas = is_array($contenido['columnas'] ?? null) ? count($contenido['columnas']) : 0;
        $conEncabezado = $this->booleano($contenido, 'encabezado_de_fila', true);
        $filas = [];
        foreach ($this->elementos($contenido, 'filas') as $posicion => $fila) {
            if (count($fila) !== $columnas) {
                throw ValidationException::withMessages(["contenido.filas.{$posicion}" => ["La fila debe tener {$columnas} celdas, una por columna."]]);
            }
            $celdas = array_map(static fn (mixed $celda): string => is_string($celda) ? $celda : '', array_values($fila));
            if ($conEncabezado && trim($celdas[0]) === '') {
                throw ValidationException::withMessages(["contenido.filas.{$posicion}.0" => ['La primera celda encabeza la fila y no puede quedar vacía.']]);
            }
            $filas[] = ['celdas' => json_encode($celdas, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'orden' => $posicion];
        }

        return $filas;
    }

    /**
     * {@inheritDoc}
     */
    public function contenido(stdClass $fila, array $hijos, ResolvedorDeReferencias $referencias): array
    {
        return [
            'leyenda' => $fila->leyenda,
            'columnas' => json_decode((string) $fila->columnas, true, flags: JSON_THROW_ON_ERROR),
            'encabezado_de_fila' => (bool) $fila->encabezado_de_fila,
            'ordenable' => (bool) $fila->ordenable,
            'filas' => array_map(static fn (stdClass $hijo): mixed => json_decode((string) $hijo->celdas, true, flags: JSON_THROW_ON_ERROR), $hijos),
        ];
    }
}
