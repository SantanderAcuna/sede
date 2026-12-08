<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Contracts\Repositories\Cms\LecturaPublicaRepositoryInterface;
use App\Contracts\Services\Cms\LecturaPublicaServiceInterface;
use App\Exceptions\Cms\PaginaMovida;
use App\Exceptions\Cms\PaginaRetirada;
use App\Models\FileMedia;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use stdClass;

/**
 * Da forma de respuesta pública a lo que el repositorio lee de las vistas.
 *
 * Agrupa los bloques por región, arma los árboles de menú y mapa, descarta los avisos que ya no son vigentes y completa
 * cada referencia a un medio o a un documento con la dirección pública desde la que se descarga.
 */
final class LecturaPublicaService implements LecturaPublicaServiceInterface
{
    private const RUTA_DE_MEDIOS = '/api/v1/cms/medios/%s/archivo';

    private const RUTA_DE_VARIANTES = '/api/v1/cms/medios/%s/variantes/%s';

    private const RUTA_DE_DOCUMENTOS = '/api/v1/transparencia/documentos/%s/archivo';

    private const TIPO_AVISO = 'aviso';

    private const TIPO_LISTA = 'lista';

    private const LIMITE_DE_LISTA = 6;

    private const ORDEN_DE_LISTA = 'publicada_en_desc';

    public function __construct(private readonly LecturaPublicaRepositoryInterface $repositorio) {}

    /**
     * {@inheritDoc}
     */
    public function pagina(string $sitio, string $slug, string $idioma): array
    {
        $sitioId = $this->sitioId($sitio);
        $pagina = $this->repositorio->pagina($sitioId, $idioma, $slug);

        if ($pagina === null) {
            $ruta = $this->repositorio->ruta($sitioId, $idioma, $slug);
            if ($ruta !== null && (string) $ruta->slug_canonico !== $slug) {
                throw new PaginaMovida((string) $ruta->slug_canonico);
            }
            if ($this->repositorio->estaRetirada($sitioId, $idioma, $slug)) {
                throw new PaginaRetirada;
            }

            throw new ModelNotFoundException;
        }

        return [
            'slug' => (string) $pagina->slug,
            'idioma' => (string) $pagina->idioma,
            'titulo' => (string) $pagina->titulo,
            'resumen' => $pagina->resumen,
            'tipo_pagina' => (string) $pagina->tipo_pagina,
            'es_inicio' => (bool) $pagina->es_inicio,
            'publicada_en' => $pagina->publicada_en === null ? null : Carbon::parse((string) $pagina->publicada_en)->toIso8601String(),
            'seo' => [
                'titulo' => $pagina->seo_titulo,
                'descripcion' => $pagina->seo_descripcion,
                'canonical' => $pagina->seo_canonical,
                'robots' => (string) $pagina->seo_robots,
            ],
            'regiones' => $this->regiones((int) $pagina->version_id, $sitioId, $idioma),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function mapa(string $sitio, string $idioma): array
    {
        $filas = $this->repositorio->mapa($this->sitioId($sitio), $idioma);

        $hijosPorPadre = [];
        foreach ($filas as $fila) {
            $hijosPorPadre[(int) ($fila->pagina_padre_id ?? 0)][] = $fila;
        }
        $existentes = array_flip(array_map(static fn (stdClass $fila): int => (int) $fila->pagina_id, $filas));

        $arbol = [];
        foreach ($filas as $fila) {
            if ($fila->pagina_padre_id === null || ! isset($existentes[(int) $fila->pagina_padre_id])) {
                $arbol[] = $this->nodoDeMapa($fila, $hijosPorPadre);
            }
        }

        return $arbol;
    }

    /**
     * {@inheritDoc}
     */
    public function menu(string $sitio, string $ubicacion, string $idioma): array
    {
        $filas = $this->repositorio->menu($this->sitioId($sitio), $ubicacion, $idioma);

        $hijosPorPadre = [];
        foreach ($filas as $fila) {
            $hijosPorPadre[(int) ($fila->menu_item_padre_id ?? 0)][] = $fila;
        }
        $existentes = array_flip(array_map(static fn (stdClass $fila): int => (int) $fila->menu_item_id, $filas));

        $arbol = [];
        foreach ($filas as $fila) {
            if ($fila->menu_item_padre_id === null || ! isset($existentes[(int) $fila->menu_item_padre_id])) {
                $arbol[] = $this->nodoDeMenu($fila, $hijosPorPadre);
            }
        }

        return $arbol;
    }

    /**
     * {@inheritDoc}
     */
    public function pie(string $sitio): array
    {
        $pie = $this->repositorio->pie($this->sitioId($sitio)) ?? throw new ModelNotFoundException;

        return [
            'nombre_entidad' => (string) $pie->nombre_entidad,
            'nit' => $pie->nit,
            'direccion' => $pie->direccion,
            'departamento' => $pie->departamento,
            'municipio_distrito' => $pie->municipio_distrito,
            'texto_legal' => $pie->texto_legal,
            'url_mapa_sitio' => $pie->url_mapa_sitio,
            'url_mapa_sitio_xml' => $pie->url_mapa_sitio_xml,
        ] + $this->decodificar($pie->contenido);
    }

    /**
     * {@inheritDoc}
     */
    public function avisos(string $sitio, ?string $ubicacion): array
    {
        $avisos = [];
        foreach ($this->repositorio->avisos($this->sitioId($sitio), $ubicacion) as $aviso) {
            $avisos[] = [
                'tipo' => (string) $aviso->tipo_aviso,
                'mensaje' => (string) $aviso->mensaje,
                'url_destino' => $aviso->url_destino,
                'ubicacion' => (string) $aviso->ubicacion,
                'vigente_desde' => $this->fecha($aviso->vigente_desde),
                'vigente_hasta' => $this->fecha($aviso->vigente_hasta),
            ];
        }

        return $avisos;
    }

    /**
     * {@inheritDoc}
     */
    public function redireccion(string $sitio, string $origen): array
    {
        $redireccion = $this->repositorio->redireccion($this->sitioId($sitio), $origen) ?? throw new ModelNotFoundException;

        return ['origen' => (string) $redireccion->origen, 'destino' => (string) $redireccion->destino, 'tipo' => (string) $redireccion->tipo];
    }

    public function archivoDeMedio(string $uuid): FileMedia
    {
        return $this->repositorio->archivoDeMedio($uuid) ?? throw new ModelNotFoundException;
    }

    public function varianteDeMedio(string $uuid, string $sufijo): stdClass
    {
        return $this->repositorio->varianteDeMedio($uuid, $sufijo) ?? throw new ModelNotFoundException;
    }

    private function sitioId(string $clave): int
    {
        $sitio = $this->repositorio->sitio($clave) ?? throw new ModelNotFoundException;

        return (int) $sitio->sitio_id;
    }

    /**
     * Los bloques de la versión agrupados por región, en su orden.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    private function regiones(int $versionId, int $sitioId, string $idioma): array
    {
        $regiones = [];
        $bloques = $this->repositorio->bloques($versionId);
        $contenidos = array_map(fn (stdClass $bloque): array => $this->decodificar($bloque->contenido), $bloques);
        $variantes = $this->repositorio->variantesDeMedios($this->uuidsDeMedios($contenidos));
        foreach ($bloques as $indice => $bloque) {
            $contenido = $this->contenidoDelBloque((string) $bloque->tipo_bloque, $contenidos[$indice], $sitioId, $idioma);
            if ($contenido === null) {
                continue;
            }
            $contenido = $this->conSrcset($contenido, $variantes);
            $regiones[(string) $bloque->region][] = [
                'tipo' => (string) $bloque->tipo_bloque,
                'orden' => (int) $bloque->orden,
                'ancla' => $bloque->ancla,
                'clase_css' => $bloque->clase_css,
                'contenido' => $contenido,
            ];
        }

        return $regiones;
    }

    /**
     * Los uuid de los medios que usan los bloques, sin repetir, para pedir sus variantes en una sola consulta.
     *
     * @param  list<array<string, mixed>>  $contenidos
     * @return list<string>
     */
    private function uuidsDeMedios(array $contenidos): array
    {
        $uuids = [];
        foreach ($contenidos as $contenido) {
            $candidatos = [$contenido['medio_uuid'] ?? null];
            foreach (is_array($contenido['items'] ?? null) ? $contenido['items'] : [] as $item) {
                $candidatos[] = is_array($item) ? ($item['medio_uuid'] ?? null) : null;
            }
            foreach ($candidatos as $candidato) {
                if (is_string($candidato)) {
                    $uuids[$candidato] = $candidato;
                }
            }
        }

        return array_values($uuids);
    }

    /**
     * Agrega `srcset` al bloque y a sus ítems cuyo medio tiene variantes: las variantes más el original, cada una con su ancho.
     *
     * @param  array<string, mixed>  $contenido
     * @param  array<string, list<stdClass>>  $variantes  Las variantes por uuid de medio.
     * @return array<string, mixed>
     */
    private function conSrcset(array $contenido, array $variantes): array
    {
        if (isset($contenido['medio_uuid']) && is_string($contenido['medio_uuid'])) {
            $contenido = $this->conSrcsetDe($contenido, $contenido['medio_uuid'], $variantes);
        }
        if (isset($contenido['items']) && is_array($contenido['items'])) {
            $contenido['items'] = array_map(function (mixed $item) use ($variantes): mixed {
                if (is_array($item) && isset($item['medio_uuid']) && is_string($item['medio_uuid'])) {
                    return $this->conSrcsetDe($item, $item['medio_uuid'], $variantes);
                }

                return $item;
            }, $contenido['items']);
        }

        return $contenido;
    }

    /**
     * Agrega `srcset` a un contenido o ítem si su medio tiene variantes; si no, lo deja igual (el sitio usa solo el original).
     *
     * @param  array<mixed>  $contenido
     * @param  array<string, list<stdClass>>  $variantes
     * @return array<mixed>
     */
    private function conSrcsetDe(array $contenido, string $uuid, array $variantes): array
    {
        $srcset = $this->srcsetDe($uuid, $variantes);
        if ($srcset !== null) {
            $contenido['srcset'] = $srcset;
        }

        return $contenido;
    }

    /**
     * El valor de `srcset` de un medio, o `null` si no tiene variantes (el sitio usa entonces solo el original).
     *
     * @param  array<string, list<stdClass>>  $variantes
     */
    private function srcsetDe(string $uuid, array $variantes): ?string
    {
        $propias = $variantes[$uuid] ?? [];
        if ($propias === []) {
            return null;
        }

        $candidatas = array_map(
            fn (stdClass $fila): string => sprintf(self::RUTA_DE_VARIANTES, $uuid, $fila->sufijo).' '.$fila->ancho_px.'w',
            $propias,
        );
        if ($propias[0]->ancho_original !== null) {
            $candidatas[] = sprintf(self::RUTA_DE_MEDIOS, $uuid).' '.$propias[0]->ancho_original.'w';
        }

        return implode(', ', $candidatas);
    }

    /**
     * El contenido del bloque listo para publicar, o `null` si el bloque no debe mostrarse (un aviso vencido).
     *
     * @param  array<string, mixed>  $contenido
     * @return array<string, mixed>|null
     */
    private function contenidoDelBloque(string $tipo, array $contenido, int $sitioId, string $idioma): ?array
    {
        if ($tipo === self::TIPO_AVISO && ! $this->esVigente($contenido['vigente_desde'] ?? null, $contenido['vigente_hasta'] ?? null)) {
            return null;
        }
        if ($tipo === self::TIPO_LISTA) {
            $contenido['items'] = $this->itemsDeLista($contenido, $sitioId, $idioma);
        }
        if (isset($contenido['medio_uuid']) && is_string($contenido['medio_uuid'])) {
            $contenido['url'] = sprintf(self::RUTA_DE_MEDIOS, $contenido['medio_uuid']);
        }
        if (isset($contenido['documento_slug']) && is_string($contenido['documento_slug'])) {
            $contenido['url'] = sprintf(self::RUTA_DE_DOCUMENTOS, $contenido['documento_slug']);
        }
        if (isset($contenido['items']) && is_array($contenido['items'])) {
            $contenido['items'] = array_map(function (mixed $item): mixed {
                if (is_array($item) && isset($item['medio_uuid']) && is_string($item['medio_uuid'])) {
                    $item['url'] = sprintf(self::RUTA_DE_MEDIOS, $item['medio_uuid']);
                }

                return $item;
            }, $contenido['items']);
        }

        return $contenido;
    }

    /**
     * Los ítems de un bloque de lista: lo publicado que cumple su filtro, ya resuelto en el momento de leer la página.
     *
     * @param  array<string, mixed>  $contenido
     * @return list<array<string, mixed>>
     */
    private function itemsDeLista(array $contenido, int $sitioId, string $idioma): array
    {
        $tipoPagina = $contenido['tipo_pagina'] ?? null;
        $categoria = $contenido['categoria_noticia'] ?? null;
        $limite = $contenido['limite'] ?? null;
        $orden = $contenido['orden'] ?? null;

        $items = [];
        foreach ($this->repositorio->listado(
            $sitioId,
            $idioma,
            is_string($tipoPagina) ? $tipoPagina : null,
            is_string($categoria) ? $categoria : null,
            is_string($orden) ? $orden : self::ORDEN_DE_LISTA,
            is_int($limite) ? $limite : self::LIMITE_DE_LISTA,
        ) as $fila) {
            $item = [
                'titulo' => (string) $fila->titulo,
                'slug' => (string) $fila->slug,
                'resumen' => $fila->resumen,
                'tipo_pagina' => (string) $fila->tipo_pagina,
                'publicada_en' => $this->fecha($fila->publicada_en),
            ];
            if ($fila->imagen_medio_uuid !== null) {
                $item['imagen'] = [
                    'url' => sprintf(self::RUTA_DE_MEDIOS, (string) $fila->imagen_medio_uuid),
                    'alt' => (string) ($fila->imagen_alt ?? ''),
                ];
            }
            $items[] = $item;
        }

        return $items;
    }

    private function esVigente(mixed $desde, mixed $hasta): bool
    {
        $ahora = Carbon::now();

        return ($desde === null || Carbon::parse((string) $desde)->lte($ahora)) && ($hasta === null || Carbon::parse((string) $hasta)->gte($ahora));
    }

    /**
     * @param  array<int, list<stdClass>>  $hijosPorPadre
     * @return array<string, mixed>
     */
    private function nodoDeMapa(stdClass $fila, array $hijosPorPadre): array
    {
        $hijos = [];
        foreach ($hijosPorPadre[(int) $fila->pagina_id] ?? [] as $hijo) {
            $hijos[] = $this->nodoDeMapa($hijo, $hijosPorPadre);
        }

        return ['titulo' => (string) $fila->titulo, 'slug' => (string) $fila->slug, 'tipo_pagina' => (string) $fila->tipo_pagina, 'nivel' => (int) $fila->nivel, 'hijos' => $hijos];
    }

    /**
     * @param  array<int, list<stdClass>>  $hijosPorPadre
     * @return array<string, mixed>
     */
    private function nodoDeMenu(stdClass $fila, array $hijosPorPadre): array
    {
        $hijos = [];
        foreach ($hijosPorPadre[(int) $fila->menu_item_id] ?? [] as $hijo) {
            $hijos[] = $this->nodoDeMenu($hijo, $hijosPorPadre);
        }

        return [
            'etiqueta' => (string) $fila->etiqueta,
            'url' => $fila->url_externa,
            'pagina_slug' => $fila->slug,
            'target' => $fila->target,
            'rel' => $fila->rel,
            'icono' => $fila->icono,
            'hijos' => $hijos,
        ];
    }

    /**
     * Un `jsonb` que la base entrega como texto, convertido en arreglo.
     *
     * @return array<string, mixed>
     */
    private function decodificar(mixed $json): array
    {
        $datos = is_string($json) ? json_decode($json, true) : $json;

        return is_array($datos) ? $datos : [];
    }

    private function fecha(mixed $valor): ?string
    {
        return $valor === null ? null : Carbon::parse((string) $valor)->toIso8601String();
    }
}
