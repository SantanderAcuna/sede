<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Datos de prueba
|--------------------------------------------------------------------------
|
| `staging` y producción se despliegan los dos con `APP_ENV=production`
| (`deploy/plantilla.env`), así que `APP_ENV` no sirve para decidir dónde pueden
| existir datos inventados. Dos cosas sí:
|
|   - `SEDE_ENTORNO`: el nombre del entorno de despliegue (`staging` o
|     `produccion`), que `desplegar.sh` fija en el servidor. En staging el
|     despliegue siembra los datos de prueba (`SedeSeeder`); en producción vale
|     `produccion` y nada de prueba se siembra ni se permite.
|   - `PERMITIR_DATOS_DE_PRUEBA`: falsa por defecto y ausente de `deploy/`; se
|     enciende solo en el comando manual (`-e PERMITIR_DATOS_DE_PRUEBA=1`).
|
| Los sembradores de prueba se niegan a correr fuera de `local`/`testing` si
| `permitir` no está encendida. Un valor desconocido o ausente de `SEDE_ENTORNO`
| cuenta como «no es staging»: ante la duda, no se siembra.
|
*/

$esStaging = env('SEDE_ENTORNO') === 'staging';

return [

    'permitir' => (bool) env('PERMITIR_DATOS_DE_PRUEBA', false) || $esStaging,

    'sembrar_en_despliegue' => $esStaging,

];
