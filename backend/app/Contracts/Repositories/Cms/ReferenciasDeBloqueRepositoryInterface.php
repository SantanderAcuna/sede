<?php

declare(strict_types=1);

namespace App\Contracts\Repositories\Cms;

/**
 * Resuelve lo que un bloque referencia (medios, páginas, documentos, formularios y catálogos) entre su identificador
 * público (uuid o código) y el interno.
 *
 * Solo atiende las tablas que un bloque puede referenciar; pedir otra es un error de programación.
 */
interface ReferenciasDeBloqueRepositoryInterface
{
    /**
     * @param  string  $tabla  Una de `cms.medio`, `cms.pagina`, `cms.formulario` o `doc.documento`.
     * @param  int|null  $sitioId  Si se da y la tabla es de un sitio, solo cuenta lo que pertenece a ese sitio.
     * @return int|null Identificador interno, o `null` si no existe (o es de otro sitio).
     */
    public function idPorUuid(string $tabla, string $uuid, ?int $sitioId): ?int;

    /**
     * @param  string  $tabla  Un catálogo con `codigo` y `esta_activo`: tipo de bloque, región, tipo de aviso, de enlace o de página, o categoría de noticia.
     * @return int|null Identificador interno del elemento activo con ese código, o `null`.
     */
    public function idPorCodigo(string $tabla, string $codigo): ?int;

    /** El uuid de la fila, o `null` si no existe. */
    public function uuidPorId(string $tabla, int $id): ?string;

    /** El código del elemento del catálogo, o `null` si no existe. */
    public function codigoPorId(string $tabla, int $id): ?string;

    /**
     * Elementos activos de un catálogo, para los formularios del panel.
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    public function catalogo(string $tabla): array;
}
