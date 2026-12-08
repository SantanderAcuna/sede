<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\Cms;

use App\Contracts\Repositories\Cms\LecturaPublicaRepositoryInterface;
use App\Models\FileMedia;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Implementación con el constructor de consultas; solo toca las vistas públicas del esquema `cms`. */
final class LecturaPublicaRepository implements LecturaPublicaRepositoryInterface
{
    private const SITIO_PRINCIPAL = 'principal';

    public function sitio(string $clave): ?stdClass
    {
        $consulta = DB::table('cms.v_sitios_publicados');
        $clave === self::SITIO_PRINCIPAL ? $consulta->where('tipo_sitio', self::SITIO_PRINCIPAL) : $consulta->where('slug', $clave);

        return $consulta->first();
    }

    public function pagina(int $sitioId, string $idioma, string $slug): ?stdClass
    {
        return DB::table('cms.v_pagina_publicada')
            ->where('sitio_id', $sitioId)->where('idioma', $idioma)->where('slug', $slug)
            ->first();
    }

    public function ruta(int $sitioId, string $idioma, string $slug): ?stdClass
    {
        return DB::table('cms.v_ruta_publica')
            ->where('sitio_id', $sitioId)->where('idioma', $idioma)->where('slug', $slug)
            ->first();
    }

    public function estaRetirada(int $sitioId, string $idioma, string $slug): bool
    {
        return DB::table('cms.v_ruta_retirada')
            ->where('sitio_id', $sitioId)->where('idioma', $idioma)->where('slug', $slug)
            ->exists();
    }

    /**
     * {@inheritDoc}
     */
    public function bloques(int $versionId): array
    {
        return $this->lista(DB::table('cms.v_bloques_publicados')
            ->where('pagina_version_id', $versionId)
            ->orderBy('region')->orderBy('orden')
            ->get());
    }

    /**
     * {@inheritDoc}
     */
    public function mapa(int $sitioId, string $idioma): array
    {
        return $this->lista(DB::table('cms.v_mapa_sitio as m')
            ->join('cms.v_pagina_publicada as p', fn ($union) => $union->on('p.pagina_id', '=', 'm.pagina_id')->on('p.idioma_id', '=', 'm.idioma_id'))
            ->where('p.sitio_id', $sitioId)->where('p.idioma', $idioma)
            ->orderBy('m.orden_ruta')
            ->get(['m.pagina_id', 'm.pagina_padre_id', 'm.nivel', 'm.titulo', 'm.slug', 'p.tipo_pagina'])
        );
    }

    /**
     * {@inheritDoc}
     */
    public function menu(int $sitioId, string $ubicacion, string $idioma): array
    {
        return $this->lista(DB::table('cms.v_menu_publicado')
            ->where('sitio_id', $sitioId)->where('ubicacion', $ubicacion)
            ->where(fn ($consulta) => $consulta->whereNull('idioma_id')
                ->orWhereIn('idioma_id', fn ($sub) => $sub->from('cms.idioma')->select('id')->where('codigo', $idioma)))
            ->orderBy('menu_item_padre_id')->orderBy('orden')->orderBy('menu_item_id')
            ->get());
    }

    public function pie(int $sitioId): ?stdClass
    {
        return DB::table('cms.v_pie_publicado')->where('sitio_id', $sitioId)->first();
    }

    /**
     * {@inheritDoc}
     */
    public function avisos(int $sitioId, ?string $ubicacion): array
    {
        $consulta = DB::table('cms.v_avisos_vigentes')->where('sitio_id', $sitioId);
        if ($ubicacion !== null) {
            $consulta->where('ubicacion', $ubicacion);
        }

        return $this->lista($consulta->orderBy('vigente_desde')->get());
    }

    public function redireccion(int $sitioId, string $origen): ?stdClass
    {
        return DB::table('cms.v_redirecciones_activas')->where('sitio_id', $sitioId)->where('origen', $origen)->first();
    }

    /**
     * {@inheritDoc}
     */
    public function listado(int $sitioId, string $idioma, ?string $tipoPagina, ?string $categoriaNoticia, string $orden, int $limite): array
    {
        $consulta = DB::table('cms.v_pagina_publicada as p')
            ->leftJoin('cms.v_noticias_publicadas as n', 'n.pagina_id', '=', 'p.pagina_id')
            ->where('p.sitio_id', $sitioId)->where('p.idioma', $idioma)->where('p.es_inicio', false);

        if ($categoriaNoticia !== null) {
            $consulta->where('n.categoria', $categoriaNoticia);
        } elseif ($tipoPagina !== null) {
            $consulta->where('p.tipo_pagina', $tipoPagina);
        }

        match ($orden) {
            'publicada_en_asc' => $consulta->orderBy('p.publicada_en'),
            'orden' => $consulta->orderBy('p.orden'),
            'titulo' => $consulta->orderBy('p.titulo'),
            default => $consulta->orderByDesc('p.publicada_en'),
        };

        return $this->lista($consulta->orderBy('p.pagina_id')->limit($limite)->get(['p.slug', 'p.titulo', 'p.resumen', 'p.publicada_en', 'p.tipo_pagina', 'n.imagen_medio_uuid', 'n.imagen_alt']));
    }

    public function archivoDeMedio(string $uuid): ?FileMedia
    {
        $archivo = DB::table('cms.v_medio_publico')->where('uuid', $uuid)->value('archivo_uuid');

        return $archivo === null ? null : FileMedia::query()->find((string) $archivo);
    }

    public function varianteDeMedio(string $uuid, string $sufijo): ?stdClass
    {
        return DB::table('cms.v_medio_variante_publica')->where('medio_uuid', $uuid)->where('sufijo', $sufijo)->first();
    }

    public function variantesDeMedios(array $uuids): array
    {
        if ($uuids === []) {
            return [];
        }

        $porMedio = [];
        foreach (DB::table('cms.v_medio_variante_publica')->whereIn('medio_uuid', $uuids)->orderBy('ancho_px')->get(['medio_uuid', 'ancho_original', 'sufijo', 'ancho_px']) as $fila) {
            $porMedio[(string) $fila->medio_uuid][] = $fila;
        }

        return $porMedio;
    }

    /**
     * @param  iterable<int, stdClass>  $filas
     * @return list<stdClass>
     */
    private function lista(iterable $filas): array
    {
        $lista = [];
        foreach ($filas as $fila) {
            $lista[] = $fila;
        }

        return $lista;
    }
}
