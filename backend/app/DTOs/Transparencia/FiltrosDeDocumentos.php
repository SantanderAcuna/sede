<?php

declare(strict_types=1);

namespace App\DTOs\Transparencia;

/**
 * Filtros del listado público de documentos de transparencia.
 *
 * Cada filtro es opcional: `null` significa «no filtrar por esto», que es distinto de un valor vacío.
 * `subseccion` es el número de la subsección (1 a 10), no su código; quien construye el objeto traduce.
 */
final readonly class FiltrosDeDocumentos
{
    /**
     * @param  int|null  $subseccion  Número de la subsección de la ley, de 1 a 10.
     * @param  string|null  $tipo  Código del tipo de documento (`plan`, `informe`...).
     * @param  int|null  $vigencia  Año de la fecha del documento.
     * @param  bool|null  $formatoAbierto  Verdadero o falso para exigirlo; `null` para no filtrar.
     * @param  string  $texto  Fragmento del título; vacío para no filtrar.
     */
    public function __construct(
        public ?int $subseccion = null,
        public ?string $tipo = null,
        public ?int $vigencia = null,
        public ?bool $formatoAbierto = null,
        public string $texto = '',
    ) {}
}
