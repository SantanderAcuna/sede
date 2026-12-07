<?php

declare(strict_types=1);

return [
    /*
     | Cuántas radicaciones admite una misma IP por minuto. Es una escritura abierta a internet
     | (matriz fila 254, mecanismos contra el correo basura), así que el cupo es ajustado; se lee
     | dentro del limitador para que una prueba pueda bajarlo con `config([...])`.
     */
    'radicacion_por_minuto' => (int) env('PQRSD_RADICACION_POR_MINUTO', 5),

    /*
     | Cuántas consultas de seguimiento admite una misma IP por minuto. Más holgado que la
     | radicación, pero lo bastante bajo para que adivinar códigos (100 bits de azar) sea inútil.
     */
    'seguimiento_por_minuto' => (int) env('PQRSD_SEGUIMIENTO_POR_MINUTO', 20),
];
