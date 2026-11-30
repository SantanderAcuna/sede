<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Entidad;
use Illuminate\Database\Seeder;

/**
 * Carga inicial de los datos institucionales de la Alcaldía Distrital de Santa Marta.
 *
 * El despliegue corre este sembrador en cada despliegue, a través de `SedeSeeder`. La Entidad se edita
 * desde el panel, así que aquí solo se crea si no existe: si se sobrescribiera, cada despliegue borraría
 * lo que la Entidad corrigió. Por la misma razón, cambiar un valor en este archivo no corrige un entorno
 * que ya tiene la Entidad: ese cambio se hace desde el panel o con una migración de datos.
 */
final class EntidadSeeder extends Seeder
{
    /**
     * Crea la Entidad raíz (id 1) con los valores de partida, solo si todavía no existe.
     */
    public function run(): void
    {
        Entidad::query()->firstOrCreate(
            ['id' => 1],
            [
                'nombre' => 'Alcaldía Distrital de Santa Marta',
                'sigla' => 'D.T.C.H.',
                'nit' => '891.780.009-4',
                'direccion' => 'Calle 14 No. 2-49, Palacio Municipal',
                'municipio' => 'Santa Marta',
                'departamento' => 'Magdalena',
                'pais' => 'Colombia',
                'telefono' => '(+57) 605 420 9600',
                'linea_atencion' => '(+57) 605 4351719',
                'linea_gratuita' => '018000 955 532',
                'linea_anticorrupcion' => '(+57) 605 4351719',
                'correo_atencion' => 'atencionalciudadano@santamarta.gov.co',
                'correo_notificaciones_judiciales' => 'notificacionesalcaldiadistrital@santamarta.gov.co',
                'horario' => 'Lunes a viernes de 8:00 a 12:00 y de 14:00 a 18:00',
                'codigo_postal' => '470004',
                'dominio' => 'https://staging.santamarta.gov.co',
                // El escudo lo sirve el sitio (`sitio/public/logo-entidad.png`). Antes apuntaba a
                // `/storage/entidad/escudo.svg`, que daba 404 (H-22, AC-21.3).
                'logo' => '/logo-entidad.png',
                // Las cuentas que publica www.santamarta.gov.co en su pie. El pie del sitio
                // las lee de aquí y `redes-sociales.ts` guarda el mismo juego como respaldo;
                // `IdentidadDatosTest` falla si divergen.
                'redes' => [
                    ['red' => 'facebook', 'url' => 'https://www.facebook.com/SantaMartaDTCH'],
                    ['red' => 'instagram', 'url' => 'https://www.instagram.com/santamartadtch'],
                    ['red' => 'x', 'url' => 'https://x.com/SantaMartaDTCH'],
                    ['red' => 'youtube', 'url' => 'https://www.youtube.com/@Alcald%C3%ADadeSantaMartaDTCH'],
                ],
                'politicas' => [
                    // Los slugs y nombres son los de `POLITICAS` en
                    // `sitio/app/config/sitemap.ts`, que es la lista única (D-31).
                    // Una prueba (`IdentidadDatosTest`) falla si divergen.
                    ['slug' => 'terminos-y-condiciones-de-uso', 'nombre' => 'Términos y condiciones de uso'],
                    ['slug' => 'seguridad-y-privacidad', 'nombre' => 'Seguridad y privacidad'],
                    ['slug' => 'proteccion-y-tratamiento-de-datos-personales', 'nombre' => 'Protección y tratamiento de datos personales'],
                    ['slug' => 'uso-de-cookies', 'nombre' => 'Uso de cookies'],
                    ['slug' => 'derechos-de-autor-y-uso-sobre-contenidos', 'nombre' => 'Derechos de autor y uso sobre contenidos'],
                ],
                'datos_por_confirmar' => [],
            ]
        );
    }
}
