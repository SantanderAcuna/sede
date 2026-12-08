<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Models\Cms\Idioma;
use App\Models\Cms\Sitio;
use Illuminate\Support\Facades\DB;

/**
 * Pasa al CMS las páginas del sitio que tenían su contenido en código (F7.8), con los textos tal cual estaban.
 *
 * Solo crea la página si el sitio no tiene ya esa dirección, así que repetirlo en cada despliegue no pisa lo editado.
 * La publica el sistema recorriendo todos los estados del flujo, sin autor ni aprobador: son textos que ya estaban
 * publicados en el sitio. Quedan fuera del mapa del sitio y de `sitemap.xml`, como hasta ahora: no se anuncia al buscador
 * una sección vacía. Cuando tenga contenido, quien edita la marca visible.
 */
final class MigradorDePaginasFijas
{
    private const AVISO = 'Esta sección está en preparación. Su contenido se publicará cuando esté integrado con los sistemas de la Entidad.';

    private const MOTIVO = 'Migración del contenido que el sitio publicaba desde su código (F7.8).';

    private const PASOS_HASTA_PUBLICAR = ['en_revision', 'aprobado', 'publicado'];

    private const PAGINAS = [
        'servicios' => [
            'titulo' => 'Servicios a la Ciudadanía',
            'resumen' => 'Trámites y servicios que presta la Alcaldía Distrital de Santa Marta, con su modalidad, su costo, su tiempo de solución y el canal para iniciarlos.',
        ],
        'portales' => [
            'titulo' => 'Portales de programas transversales',
            'resumen' => 'Portales de los programas transversales a cargo de la Entidad.',
        ],
    ];

    /**
     * Crea y publica las páginas que falten en ese sitio.
     *
     * @return list<string> Direcciones creadas en esta ejecución; vacía si ya estaban todas.
     */
    public function migrar(Sitio $sitio): array
    {
        $idioma = $this->id('cms.idioma', Idioma::CODIGO_POR_OMISION);
        $creadas = [];
        foreach (self::PAGINAS as $slug => $textos) {
            $existe = DB::table('cms.pagina_ruta')->where(['sitio_id' => $sitio->id, 'idioma_id' => $idioma, 'slug' => $slug])->exists()
                || DB::table('cms.pagina')->where(['sitio_id' => $sitio->id, 'clave' => $slug])->exists();
            if ($existe) {
                continue;
            }
            DB::transaction(fn () => $this->publicar($sitio, $idioma, $slug, $textos));
            $creadas[] = $slug;
        }

        return $creadas;
    }

    /** @param  array{titulo: string, resumen: string}  $textos */
    private function publicar(Sitio $sitio, int $idioma, string $slug, array $textos): void
    {
        $pagina = DB::table('cms.pagina')->insertGetId(['sitio_id' => $sitio->id, 'tipo_pagina_id' => $this->id('cms.tipo_pagina', 'seccion'), 'clave' => $slug, 'visible_mapa_sitio' => false]);
        DB::table('cms.pagina_ruta')->insert(['pagina_id' => $pagina, 'sitio_id' => $sitio->id, 'idioma_id' => $idioma, 'slug' => $slug, 'es_canonica' => true]);
        $version = DB::table('cms.pagina_version')->insertGetId([
            'pagina_id' => $pagina,
            'idioma_id' => $idioma,
            'estado_id' => $this->id('cms.estado_contenido', 'borrador'),
            'numero_version' => 1,
        ] + $textos);

        $aviso = $this->bloque($version, 'aviso', 0);
        DB::table('cms.bloque_aviso')->insert(['bloque_id' => $aviso, 'tipo_aviso_id' => $this->id('cms.tipo_aviso', 'advertencia'), 'mensaje' => self::AVISO]);
        $enlace = $this->bloque($version, 'enlace', 1);
        DB::table('cms.bloque_enlace')->insert(['bloque_id' => $enlace, 'tipo_enlace_id' => $this->id('cms.tipo_enlace', 'interno'), 'etiqueta' => 'Volver a la portada', 'url' => '/']);

        foreach (self::PASOS_HASTA_PUBLICAR as $estado) {
            DB::table('cms.pagina_version')->where('id', $version)->update(['estado_id' => $this->id('cms.estado_contenido', $estado), 'motivo_cambio' => self::MOTIVO]);
        }
    }

    private function bloque(int $version, string $tipo, int $orden): int
    {
        return DB::table('cms.bloque')->insertGetId([
            'pagina_version_id' => $version,
            'tipo_bloque_id' => $this->id('cms.tipo_bloque', $tipo),
            'region_id' => $this->id('cms.region', 'principal'),
            'orden' => $orden,
        ]);
    }

    private function id(string $catalogo, string $codigo): int
    {
        return (int) DB::table($catalogo)->where('codigo', $codigo)->value('id');
    }
}
