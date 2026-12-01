<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Contacto;
use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\HorarioAtencion;
use App\Models\Sede;
use App\Models\TipoContacto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 *Seeder para los datos institucionales de la Alcaldía Distrital de Santa Marta.
 */
final class EntidadSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $entidad = Entidad::updateOrCreate(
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

        // La raíz se siembra con id explícito (1). Eso deja la secuencia por detrás y el
        // siguiente alta del panel chocaría con la clave primaria: se pone al día aquí.
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("SELECT setval(pg_get_serial_sequence('ent.entidad', 'id'), (SELECT COALESCE(MAX(id), 1) FROM ent.entidad))");
        }

        // Fase 1: sede principal, contactos tipados y dependencias enlazadas a la entidad.
        $sede = Sede::updateOrCreate(
            ['entidad_id' => $entidad->id, 'es_principal' => true],
            [
                'nombre' => 'Sede principal',
                'direccion' => 'Calle 14 No. 2-49, Palacio Municipal',
                'codigo_postal' => '470004',
                'telefono' => '(+57) 605 420 9600',
                'correo' => 'atencionalciudadano@santamarta.gov.co',
            ],
        );

        foreach ([
            ['telefono', '(+57) 605 420 9600', 'conmutador'],
            ['telefono', '018000 955 532', 'linea_gratuita'],
            ['telefono', '(+57) 605 4351719', 'anticorrupcion'],
            ['correo', 'atencionalciudadano@santamarta.gov.co', 'atencion'],
            ['correo', 'notificacionesalcaldiadistrital@santamarta.gov.co', 'notificaciones_judiciales'],
        ] as [$tipo, $valor, $canal]) {
            Contacto::updateOrCreate(
                ['tipo_contacto_id' => TipoContacto::query()->where('codigo', $tipo)->value('id'), 'valor' => $valor, 'canal' => $canal],
                ['sede_id' => null, 'dependencia_id' => null],
            );
        }

        foreach ([['1', '08:00', '12:00'], ['1', '14:00', '18:00'], ['5', '08:00', '12:00'], ['5', '14:00', '18:00']] as [$dia, $inicio, $fin]) {
            HorarioAtencion::updateOrCreate(
                ['sede_id' => $sede->id, 'dia_semana' => $dia, 'hora_inicio' => $inicio, 'hora_fin' => $fin],
            );
        }

        Dependencia::query()
            ->whereNull('entidad_id')
            ->update(['entidad_id' => $entidad->id, 'nivel_jerarquia' => 1]);
    }
}
