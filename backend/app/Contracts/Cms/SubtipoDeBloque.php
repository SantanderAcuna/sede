<?php

declare(strict_types=1);

namespace App\Contracts\Cms;

use App\Services\Cms\Bloques\ResolvedorDeReferencias;
use Illuminate\Validation\ValidationException;
use stdClass;

/**
 * Un subtipo de bloque: sabe validar su contenido, guardarlo en su tabla y devolverlo como lo recibió.
 *
 * Cada tipo de bloque (texto, imagen, galería…) es una implementación; agregar uno nuevo no cambia el servicio. El
 * contenido que entra y el que sale tienen la misma forma, con uuid y códigos en lugar de identificadores internos, de
 * modo que leer un bloque y volver a guardarlo (como al copiar una versión) produce el mismo bloque.
 */
interface SubtipoDeBloque
{
    /** Tabla del subtipo en el esquema `cms`, o `null` si el tipo no tiene contenido propio (el separador). */
    public function tabla(): ?string;

    /**
     * Reglas de validación del contenido, con claves `contenido.<campo>`.
     *
     * @return array<string, list<mixed>>
     */
    public function reglas(): array;

    /**
     * Columnas de la tabla del subtipo (sin `bloque_id`) para guardar este contenido.
     *
     * @param  array<string, mixed>  $contenido  Contenido ya validado por {@see reglas()}.
     * @return array<string, mixed>
     *
     * @throws ValidationException Si una referencia no existe en el sitio o se rompe una regla de accesibilidad.
     */
    public function fila(array $contenido, ResolvedorDeReferencias $referencias): array;

    /** Tabla de los elementos hijos (los ítems de una galería o de un acordeón), o `null`. */
    public function tablaDeHijos(): ?string;

    /** Columna de la tabla de hijos que apunta a la fila del subtipo, o `null`. */
    public function columnaDeHijos(): ?string;

    /**
     * Filas de los hijos, en el orden en que se muestran.
     *
     * @param  array<string, mixed>  $contenido
     * @return list<array<string, mixed>>
     *
     * @throws ValidationException
     */
    public function hijos(array $contenido, ResolvedorDeReferencias $referencias): array;

    /**
     * El contenido tal como lo ve quien edita.
     *
     * @param  stdClass  $fila  Fila del subtipo.
     * @param  list<stdClass>  $hijos  Filas de sus hijos, en orden.
     * @return array<string, mixed>
     */
    public function contenido(stdClass $fila, array $hijos, ResolvedorDeReferencias $referencias): array;
}
