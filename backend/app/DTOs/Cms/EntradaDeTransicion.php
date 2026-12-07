<?php

declare(strict_types=1);

namespace App\DTOs\Cms;

use Carbon\CarbonImmutable;

/** Lo que pide quien cambia el estado editorial de una versión. */
final readonly class EntradaDeTransicion
{
    /**
     * @param  string  $destino  Código del estado al que pasa (`en_revision`, `aprobado`, `publicado`…).
     * @param  string|null  $motivo  Razón del cambio; obligatoria en las transiciones que la exigen (retirar, archivar).
     * @param  CarbonImmutable|null  $programadaPara  Momento de publicación; solo se usa al pasar a `programado`.
     */
    public function __construct(
        public string $destino,
        public ?string $motivo,
        public ?CarbonImmutable $programadaPara,
    ) {}
}
