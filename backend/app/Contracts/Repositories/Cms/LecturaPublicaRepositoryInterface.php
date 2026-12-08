<?php

declare(strict_types=1);

namespace App\Contracts\Repositories\Cms;

use App\Models\FileMedia;
use stdClass;

/**
 * Lectura del contenido publicado del CMS, únicamente a través de las vistas públicas (ADR-005).
 *
 * Nada de lo que devuelve es un borrador, una versión retirada o una página inactiva: las vistas ya lo filtran. Las filas
 * son las de las vistas; darles forma de respuesta es trabajo del servicio.
 */
interface LecturaPublicaRepositoryInterface
{
    /**
     * El sitio publicado con esa clave: `principal` o el slug de un micrositio. `null` si no existe o no está activo.
     */
    public function sitio(string $clave): ?stdClass;

    /** La página publicada del sitio en ese idioma con ese slug canónico, o `null`. */
    public function pagina(int $sitioId, string $idioma, string $slug): ?stdClass;

    /** Cómo se conoce ese slug en el sitio: ruta canónica o anterior, con el slug canónico al que lleva; `null` si no es de ninguna página publicada. */
    public function ruta(int $sitioId, string $idioma, string $slug): ?stdClass;

    /** Si ese slug fue público en el sitio y ya no lo es. Un borrador o una dirección desconocida no cuentan. */
    public function estaRetirada(int $sitioId, string $idioma, string $slug): bool;

    /**
     * Los bloques visibles de una versión publicada, por región y orden.
     *
     * @return list<stdClass>
     */
    public function bloques(int $versionId): array;

    /**
     * Las páginas publicadas del sitio en el orden del árbol.
     *
     * @return list<stdClass>
     */
    public function mapa(int $sitioId, string $idioma): array;

    /**
     * Los ítems del menú de esa ubicación (`principal`, `secundario`, `pie`…) que están publicados y vigentes.
     *
     * @return list<stdClass>
     */
    public function menu(int $sitioId, string $ubicacion, string $idioma): array;

    /** El pie de página habilitado del sitio, o `null`. */
    public function pie(int $sitioId): ?stdClass;

    /**
     * Los avisos vigentes del sitio, opcionalmente solo los de una ubicación (`cabecera`, `pie`, `modal`).
     *
     * @return list<stdClass>
     */
    public function avisos(int $sitioId, ?string $ubicacion): array;

    /** La redirección activa del sitio para esa ruta de origen, o `null`. */
    public function redireccion(int $sitioId, string $origen): ?stdClass;

    /**
     * Los ítems de un bloque de lista: noticias de una categoría o páginas de un tipo, publicadas, en el orden pedido.
     *
     * @param  string|null  $tipoPagina  Código del tipo de página; se ignora si hay categoría.
     * @param  string|null  $categoriaNoticia  Código de la categoría; si viene, la lista es de noticias.
     * @param  string  $orden  `publicada_en_desc`, `publicada_en_asc`, `orden` o `titulo`.
     * @return list<stdClass>
     */
    public function listado(int $sitioId, string $idioma, ?string $tipoPagina, ?string $categoriaNoticia, string $orden, int $limite): array;

    /** El archivo del medio público con ese uuid (a través de `v_medio_publico`), o `null` si no existe o no es público. */
    public function archivoDeMedio(string $uuid): ?FileMedia;

    /**
     * La variante de un medio público: dónde está guardada y qué mide; `null` si el medio no es público o no tiene esa variante.
     *
     * @param  string  $sufijo  Ancho con `w`, como `320w`.
     */
    public function varianteDeMedio(string $uuid, string $sufijo): ?stdClass;

    /**
     * Las variantes de varios medios públicos de una vez, de la más angosta a la más ancha.
     *
     * @param  list<string>  $uuids  Los uuid de los medios; los que no son públicos o no tienen variantes no aparecen.
     * @return array<string, list<stdClass>> Por uuid de medio: filas con `ancho_original` (el del medio), `sufijo` y `ancho_px`.
     */
    public function variantesDeMedios(array $uuids): array;
}
