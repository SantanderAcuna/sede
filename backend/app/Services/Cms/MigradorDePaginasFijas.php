<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Contracts\Repositories\Cms\BloqueRepositoryInterface;
use App\Models\Cms\Idioma;
use App\Models\Cms\Sitio;
use App\Services\Cms\Bloques\CatalogoDeSubtipos;
use App\Services\Cms\Bloques\ResolvedorDeReferencias;
use Illuminate\Support\Facades\DB;

/**
 * Pasa al CMS las páginas del sitio que tenían su contenido en código (F7.8), con los textos tal cual estaban.
 *
 * Solo crea la página si el sitio no tiene ya esa dirección, así que repetirlo en cada despliegue no pisa lo editado.
 * La publica el sistema recorriendo todos los estados del flujo, sin autor ni aprobador: son textos que ya estaban
 * publicados en el sitio. Quedan fuera del mapa del sitio del CMS: las secciones vacías no se anuncian, y la declaración
 * de accesibilidad y los canales de atención ya los anuncia el sitio. Cuando una sección tenga contenido, quien edita la
 * marca visible.
 */
final class MigradorDePaginasFijas
{
    private const AVISO = 'Esta sección está en preparación. Su contenido se publicará cuando esté integrado con los sistemas de la Entidad.';

    private const MOTIVO = 'Migración del contenido que el sitio publicaba desde su código (F7.8).';

    private const PASOS_HASTA_PUBLICAR = ['en_revision', 'aprobado', 'publicado'];

    public function __construct(
        private readonly CatalogoDeSubtipos $subtipos,
        private readonly ResolvedorDeReferencias $referencias,
        private readonly BloqueRepositoryInterface $repositorio,
    ) {}

    /**
     * Crea y publica las páginas que falten y pone al día las que siguen como se sembraron.
     *
     * Una página ya creada solo se actualiza si nadie la tocó (ninguna de sus versiones tiene autor ni aprobador) y sus bloques ya
     * no son los del sembrado actual: se publica una versión nueva del sistema y la anterior queda retirada con su motivo. Si una
     * persona la editó, no se toca.
     *
     * @return array{creadas: list<string>, actualizadas: list<string>} Direcciones tocadas en esta ejecución.
     */
    public function migrar(Sitio $sitio): array
    {
        $idioma = $this->id('cms.idioma', Idioma::CODIGO_POR_OMISION);
        $informe = ['creadas' => [], 'actualizadas' => []];
        foreach ($this->paginas() as $slug => $definicion) {
            $pagina = $this->paginaExistente($sitio, $idioma, $slug);
            if ($pagina === null) {
                DB::transaction(fn () => $this->publicar($sitio, $idioma, $slug, $definicion));
                $informe['creadas'][] = $slug;
            } elseif ($this->estaSinEditar($pagina) && $this->tiposPublicados($pagina, $idioma) !== array_column($definicion['bloques'], 'tipo')) {
                DB::transaction(fn () => $this->sustituir($pagina, $idioma, $definicion));
                $informe['actualizadas'][] = $slug;
            }
        }

        return $informe;
    }

    private function paginaExistente(Sitio $sitio, int $idioma, string $slug): ?int
    {
        $porRuta = DB::table('cms.pagina_ruta')->where(['sitio_id' => $sitio->id, 'idioma_id' => $idioma, 'slug' => $slug])->value('pagina_id');
        $id = $porRuta ?? DB::table('cms.pagina')->where(['sitio_id' => $sitio->id, 'clave' => $slug])->value('id');

        return $id === null ? null : (int) $id;
    }

    /** Ninguna versión de la página tiene autor ni aprobador: son todas del sistema. */
    private function estaSinEditar(int $pagina): bool
    {
        return ! DB::table('cms.pagina_version')->where('pagina_id', $pagina)
            ->where(static fn ($consulta) => $consulta->whereNotNull('autor_id')->orWhereNotNull('aprobador_id'))->exists();
    }

    /**
     * Los tipos de bloque de la versión publicada, en orden de lectura.
     *
     * @return list<string>
     */
    private function tiposPublicados(int $pagina, int $idioma): array
    {
        $version = DB::table('cms.pagina_version')->where(['pagina_id' => $pagina, 'idioma_id' => $idioma, 'es_publicada' => true])->value('id');
        if ($version === null) {
            return [];
        }

        return array_values(DB::table('cms.bloque')->join('cms.tipo_bloque', 'cms.tipo_bloque.id', '=', 'cms.bloque.tipo_bloque_id')
            ->where('cms.bloque.pagina_version_id', $version)->orderBy('cms.bloque.orden')->pluck('cms.tipo_bloque.codigo')->all());
    }

    /**
     * Publica una versión nueva del sistema y retira la que estaba publicada.
     *
     * @param  array{tipo: string, textos: array<string, string>, bloques: list<array{tipo: string, contenido: array<string, mixed>}>}  $definicion
     */
    private function sustituir(int $pagina, int $idioma, array $definicion): void
    {
        $anterior = DB::table('cms.pagina_version')->where(['pagina_id' => $pagina, 'idioma_id' => $idioma, 'es_publicada' => true])->first(['id', 'numero_version']);
        $numero = (int) DB::table('cms.pagina_version')->where(['pagina_id' => $pagina, 'idioma_id' => $idioma])->max('numero_version') + 1;
        if ($anterior !== null) {
            $motivo = "Sustituida por la versión {$numero}.";
            DB::table('cms.pagina_version')->where('id', $anterior->id)->update([
                'estado_id' => $this->id('cms.estado_contenido', 'retirado'),
                'motivo_cambio' => $motivo,
                'motivo_retiro' => $motivo,
                'retirado_en' => now(),
            ]);
        }
        $this->crearVersion($pagina, $idioma, $numero, $definicion);
    }

    /**
     * @return array<string, array{tipo: string, textos: array<string, string>, bloques: list<array{tipo: string, contenido: array<string, mixed>}>}>
     */
    private function paginas(): array
    {
        $enPreparacion = [
            ['tipo' => 'aviso', 'contenido' => ['tipo_aviso' => 'advertencia', 'mensaje' => self::AVISO]],
            ['tipo' => 'enlace', 'contenido' => ['tipo_enlace' => 'interno', 'etiqueta' => 'Volver a la portada', 'url' => '/']],
        ];

        return [
            'servicios' => [
                'tipo' => 'seccion',
                'textos' => [
                    'titulo' => 'Servicios a la Ciudadanía',
                    'resumen' => 'Trámites y servicios que presta la Alcaldía Distrital de Santa Marta, con su modalidad, su costo, su tiempo de solución y el canal para iniciarlos.',
                ],
                'bloques' => $enPreparacion,
            ],
            'portales' => [
                'tipo' => 'seccion',
                'textos' => ['titulo' => 'Portales de programas transversales', 'resumen' => 'Portales de los programas transversales a cargo de la Entidad.'],
                'bloques' => $enPreparacion,
            ],
            'accesibilidad' => [
                'tipo' => 'accesibilidad',
                'textos' => ['titulo' => 'Declaración de accesibilidad', 'seo_descripcion' => 'Estado de accesibilidad de la Sede Electrónica y cómo reportar una barrera.'],
                'bloques' => DeclaracionDeAccesibilidad::bloques(),
            ],
            'atencion' => [
                'tipo' => 'atencion',
                'textos' => ['titulo' => 'Canales de atención y sedes', 'seo_descripcion' => 'Sede principal, horario, teléfonos y correos de la Entidad, y los servicios en línea de la Sede Electrónica.'],
                'bloques' => AtencionALaCiudadania::bloques(),
            ],
        ];
    }

    /** @param  array{tipo: string, textos: array<string, string>, bloques: list<array{tipo: string, contenido: array<string, mixed>}>}  $definicion */
    private function publicar(Sitio $sitio, int $idioma, string $slug, array $definicion): void
    {
        $pagina = DB::table('cms.pagina')->insertGetId(['sitio_id' => $sitio->id, 'tipo_pagina_id' => $this->id('cms.tipo_pagina', $definicion['tipo']), 'clave' => $slug, 'visible_mapa_sitio' => false]);
        DB::table('cms.pagina_ruta')->insert(['pagina_id' => $pagina, 'sitio_id' => $sitio->id, 'idioma_id' => $idioma, 'slug' => $slug, 'es_canonica' => true]);
        $this->crearVersion($pagina, $idioma, 1, $definicion);
    }

    /**
     * Crea la versión con sus bloques y la lleva por el flujo hasta publicada.
     *
     * @param  array{tipo: string, textos: array<string, string>, bloques: list<array{tipo: string, contenido: array<string, mixed>}>}  $definicion
     */
    private function crearVersion(int $pagina, int $idioma, int $numero, array $definicion): void
    {
        $version = DB::table('cms.pagina_version')->insertGetId([
            'pagina_id' => $pagina,
            'idioma_id' => $idioma,
            'estado_id' => $this->id('cms.estado_contenido', 'borrador'),
            'numero_version' => $numero,
        ] + $definicion['textos']);

        foreach ($definicion['bloques'] as $orden => $bloque) {
            $this->guardarContenido($this->bloque($version, $bloque['tipo'], $orden), $bloque['tipo'], $bloque['contenido']);
        }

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

    /**
     * La fila del subtipo, escrita como la escribe el editor (mismo saneado y mismas comprobaciones).
     *
     * @param  array<string, mixed>  $contenido
     */
    private function guardarContenido(int $bloque, string $tipo, array $contenido): void
    {
        $subtipo = $this->subtipos->para($tipo);
        $tabla = $subtipo?->tabla();
        if ($subtipo === null || $tabla === null) {
            return;
        }

        $fila = $this->repositorio->guardarSubtipo($tabla, $bloque, $subtipo->fila($contenido, $this->referencias));
        $hijos = $subtipo->tablaDeHijos();
        $columna = $subtipo->columnaDeHijos();
        if ($hijos !== null && $columna !== null) {
            $this->repositorio->guardarHijos($hijos, $columna, $fila, $subtipo->hijos($contenido, $this->referencias));
        }
    }

    private function id(string $catalogo, string $codigo): int
    {
        return (int) DB::table($catalogo)->where('codigo', $codigo)->value('id');
    }
}
