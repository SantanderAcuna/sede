<?php

declare(strict_types=1);

namespace App\Contracts\Services\Cms;

use App\Exceptions\Cms\PaginaMovida;
use App\Models\FileMedia;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use stdClass;

/**
 * Lo que el sitio público lee del CMS: páginas con sus bloques, mapa, menús, pie, avisos, redirecciones y archivos.
 *
 * Solo entrega contenido publicado y vigente. Todo se pide por la clave del sitio (`principal` o el slug de un micrositio)
 * y por rutas legibles (slug, ubicación): ningún identificador interno sale. Un contenido que no existe, no está publicado
 * o ya no es vigente responde igual que uno inexistente, para no revelar qué hay sin publicar.
 */
interface LecturaPublicaServiceInterface
{
    /**
     * Una página publicada con sus bloques agrupados por región.
     *
     * @param  string  $sitio  `principal` o el slug de un micrositio.
     * @param  string  $slug  Ruta de la página; puede ser una anterior, y entonces se avisa dónde está ahora.
     * @param  string  $idioma  Código del idioma (`es-CO`).
     * @return array<string, mixed>
     *
     * @throws ModelNotFoundException Si el sitio o la página no existen o no están publicados.
     * @throws PaginaMovida Si el slug es una ruta anterior de una página publicada con otro.
     */
    public function pagina(string $sitio, string $slug, string $idioma): array;

    /**
     * Las páginas publicadas del sitio como árbol, para el mapa del sitio.
     *
     * @return list<array<string, mixed>>
     *
     * @throws ModelNotFoundException
     */
    public function mapa(string $sitio, string $idioma): array;

    /**
     * Un menú del sitio como árbol, con solo lo publicado y vigente.
     *
     * @param  string  $ubicacion  Dónde se muestra: `principal`, `secundario`, `pie`…
     * @return list<array<string, mixed>>
     *
     * @throws ModelNotFoundException
     */
    public function menu(string $sitio, string $ubicacion, string $idioma): array;

    /**
     * El pie de página del sitio.
     *
     * @return array<string, mixed>
     *
     * @throws ModelNotFoundException Si el sitio no tiene un pie habilitado.
     */
    public function pie(string $sitio): array;

    /**
     * Los avisos vigentes del sitio.
     *
     * @param  string|null  $ubicacion  `cabecera`, `pie` o `modal`; vacío trae todos.
     * @return list<array<string, mixed>>
     *
     * @throws ModelNotFoundException
     */
    public function avisos(string $sitio, ?string $ubicacion): array;

    /**
     * La redirección activa para una ruta de origen.
     *
     * @return array{origen: string, destino: string, tipo: string}
     *
     * @throws ModelNotFoundException Si no hay redirección para esa ruta.
     */
    public function redireccion(string $sitio, string $origen): array;

    /**
     * El archivo de un medio público, listo para transmitir.
     *
     * @throws ModelNotFoundException Si el medio no existe o no es público.
     */
    public function archivoDeMedio(string $uuid): FileMedia;

    /**
     * La variante responsiva de un medio público.
     *
     * @param  string  $sufijo  Ancho con `w`, como `320w`.
     *
     * @throws ModelNotFoundException Si el medio no existe, no es público o no tiene esa variante.
     */
    public function varianteDeMedio(string $uuid, string $sufijo): stdClass;
}
