<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\Cms\Pagina;
use App\Models\Cms\PaginaRuta;
use App\Models\Cms\Sitio;
use App\Models\Dependencia;
use App\Models\FileMedia;
use App\Models\TipoDocumentoPublicable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * F7.4a · Lectura pública del CMS: páginas con bloques, mapa, menús, pie, avisos, redirecciones y archivos de medios.
 *
 * Las páginas se publican de verdad, por el flujo editorial del panel, y se lee por la API pública. Se comprueba que solo
 * salga lo publicado y vigente, que ningún identificador interno se filtre y que las rutas anteriores lleven a la canónica.
 */
final class LecturaPublicaCmsTest extends TestCase
{
    use ConSitioDePrueba;
    use ConVersionesDePrueba;
    use RefreshDatabase;

    private const BASE = '/api/v1/cms/principal';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararElCms();
        $this->prepararLaPagina();
        Storage::fake((string) config('filesystems.default'));
        $this->admin = $this->usuarioCon(['paginas.ver', 'paginas.crear', 'paginas.editar']);
        $this->admin->assignRole(Role::findByName('admin', 'web'));
        PaginaRuta::create(['pagina_id' => $this->pagina->id, 'sitio_id' => $this->sitio->id, 'idioma_id' => $this->idiomaId('es-CO'), 'slug' => 'transparencia', 'es_canonica' => true]);
    }

    private function medioPublico(): string
    {
        $archivo = FileMedia::factory()->create(['mime_type' => 'image/png', 'path' => 'file_media/prueba/escudo.png', 'original_filename' => 'escudo.png']);
        Storage::disk($archivo->disk)->put($archivo->path, 'PNG');

        return (string) DB::selectOne(
            "INSERT INTO cms.medio (sitio_id, tipo_medio_id, nombre, file_media_uuid) VALUES (?, (SELECT id FROM cms.tipo_medio WHERE codigo = 'imagen'), 'Escudo', ?) RETURNING uuid",
            [$this->sitio->id, $archivo->uuid],
        )->uuid;
    }

    /**
     * Abre una versión en borrador de la página con esos bloques y la lleva hasta el estado pedido por el flujo.
     *
     * @param  list<array<string, mixed>>  $bloques
     */
    private function publicar(Pagina $pagina, array $bloques, string $estadoFinal = 'publicado'): string
    {
        $version = (string) $this->actingAs($this->admin)->postJson("/api/v1/panel/cms/paginas/{$pagina->uuid}/versiones", ['idioma' => 'es-CO', 'titulo' => 'Transparencia y acceso', 'resumen' => 'Todo lo público'])->json('data.uuid');
        foreach ($bloques as $bloque) {
            $this->actingAs($this->admin)->postJson("/api/v1/panel/cms/versiones/{$version}/bloques", $bloque)->assertCreated();
        }
        foreach (['en_revision', 'aprobado', 'publicado'] as $estado) {
            $this->actingAs($this->admin)->postJson("/api/v1/panel/cms/versiones/{$version}/transiciones", ['estado' => $estado])->assertOk();
            if ($estado === $estadoFinal) {
                break;
            }
        }

        return $version;
    }

    public function test_una_pagina_publicada_se_lee_con_sus_bloques_por_region_y_sin_identificadores_internos(): void
    {
        $medio = $this->medioPublico();
        $this->publicar($this->pagina, [
            ['tipo' => 'texto_rico', 'region' => 'principal', 'contenido' => ['html' => '<p>Bienvenidos</p>']],
            ['tipo' => 'imagen', 'region' => 'principal', 'contenido' => ['medio_uuid' => $medio, 'alt' => 'Escudo de la alcaldía']],
            ['tipo' => 'galeria', 'region' => 'lateral', 'contenido' => ['items' => [['medio_uuid' => $medio, 'alt' => 'Foto uno']]]],
        ]);

        $respuesta = $this->getJson(self::BASE.'/paginas/transparencia')->assertOk()
            ->assertJsonPath('data.slug', 'transparencia')
            ->assertJsonPath('data.titulo', 'Transparencia y acceso')
            ->assertJsonPath('data.seo.robots', 'index,follow')
            ->assertJsonPath('data.regiones.principal.0.tipo', 'texto_rico')
            ->assertJsonPath('data.regiones.principal.0.contenido.html', '<p>Bienvenidos</p>')
            ->assertJsonPath('data.regiones.principal.1.contenido.alt', 'Escudo de la alcaldía')
            ->assertJsonPath('data.regiones.principal.1.contenido.url', "/api/v1/cms/medios/{$medio}/archivo")
            ->assertJsonPath('data.regiones.lateral.0.contenido.items.0.url', "/api/v1/cms/medios/{$medio}/archivo");

        $texto = (string) json_encode($respuesta->json());
        foreach (['"id"', 'medio_id', 'pagina_id', 'version_id', 'pagina_version_id', 'bloque_id', 'file_media'] as $interno) {
            $this->assertStringNotContainsString($interno, $texto, "No debe filtrarse {$interno}");
        }
    }

    public function test_una_tabla_publicada_se_lee_con_sus_columnas_y_filas_en_orden(): void
    {
        $contenido = [
            'leyenda' => 'Términos de respuesta', 'columnas' => ['Petición', 'Término'], 'encabezado_de_fila' => true, 'ordenable' => false,
            'filas' => [['Información', '10 días'], ['Consulta', '30 días']],
        ];
        $this->publicar($this->paginaPublicada('terminos', 'seccion', 'Términos'), [['tipo' => 'tabla', 'region' => 'principal', 'contenido' => $contenido]]);

        $bloque = DB::table('cms.v_bloques_publicados')->where('tipo_bloque', 'tabla')->first();

        $this->assertNotNull($bloque);
        $this->assertEquals($contenido, json_decode((string) $bloque->contenido, true));
    }

    public function test_un_bloque_de_imagen_trae_srcset_con_sus_variantes_y_el_original_y_sin_variantes_no_trae_la_clave(): void
    {
        $conVariantes = $this->medioPublico();
        DB::update('UPDATE cms.medio SET ancho_px = 1600, alto_px = 1000 WHERE uuid = ?', [$conVariantes]);
        foreach ([[320, '320w'], [768, '768w']] as [$ancho, $sufijo]) {
            DB::insert("INSERT INTO cms.medio_variante (medio_id, sufijo, ruta, formato, ancho_px, alto_px, bytes) SELECT id, ?, ?, 'webp', ?, 100, 10 FROM cms.medio WHERE uuid = ?", [$sufijo, "file_media/variantes/{$conVariantes}/{$sufijo}.webp", $ancho, $conVariantes]);
        }
        $this->publicar($this->pagina, [
            ['tipo' => 'imagen', 'region' => 'principal', 'contenido' => ['medio_uuid' => $conVariantes, 'alt' => 'Escudo']],
            ['tipo' => 'galeria', 'region' => 'lateral', 'contenido' => ['items' => [['medio_uuid' => $conVariantes, 'alt' => 'Uno']]]],
        ]);

        $esperado = "/api/v1/cms/medios/{$conVariantes}/variantes/320w 320w, /api/v1/cms/medios/{$conVariantes}/variantes/768w 768w, /api/v1/cms/medios/{$conVariantes}/archivo 1600w";
        $this->getJson(self::BASE.'/paginas/transparencia')->assertOk()
            ->assertJsonPath('data.regiones.principal.0.contenido.srcset', $esperado)
            ->assertJsonPath('data.regiones.lateral.0.contenido.items.0.srcset', $esperado);
    }

    public function test_un_medio_sin_variantes_no_trae_la_clave_srcset(): void
    {
        $medio = $this->medioPublico();
        $this->publicar($this->pagina, [['tipo' => 'imagen', 'region' => 'principal', 'contenido' => ['medio_uuid' => $medio, 'alt' => 'Escudo']]]);

        $contenido = $this->getJson(self::BASE.'/paginas/transparencia')->assertOk()->json('data.regiones.principal.0.contenido');
        $this->assertArrayNotHasKey('srcset', $contenido);
        $this->assertSame("/api/v1/cms/medios/{$medio}/archivo", $contenido['url']);
    }

    public function test_lo_que_no_esta_publicado_no_se_lee(): void
    {
        $this->publicar($this->pagina, [], 'aprobado');
        $this->getJson(self::BASE.'/paginas/transparencia')->assertNotFound();

        $this->getJson('/api/v1/cms/no-existe/paginas/transparencia')->assertNotFound();
        // El sitio solo anula su copia de respaldo con este sobre (ADR 0009).
        $this->getJson(self::BASE.'/paginas/otra-pagina')->assertNotFound()->assertJsonPath('success', false);
        $this->getJson(self::BASE.'/paginas/transparencia?idioma=en-US')->assertNotFound();
    }

    public function test_una_pagina_inactiva_o_una_version_retirada_dejan_de_leerse(): void
    {
        $this->publicar($this->pagina, []);
        $this->getJson(self::BASE.'/paginas/transparencia')->assertOk();

        $this->pagina->update(['activa' => false]);
        $this->getJson(self::BASE.'/paginas/transparencia')->assertStatus(410)->assertJsonPath('success', false);

        $this->pagina->update(['activa' => true]);
        $version = (string) DB::table('cms.pagina_version')->where('es_publicada', true)->value('uuid');
        $this->actingAs($this->admin)->postJson("/api/v1/panel/cms/versiones/{$version}/transiciones", ['estado' => 'retirado', 'motivo' => 'Desactualizada'])->assertOk();
        $this->getJson(self::BASE.'/paginas/transparencia')->assertStatus(410)->assertJsonPath('success', false);
    }

    /**
     * El 410 es la única señal con la que el sitio descarta su copia de respaldo (ADR 0009). Por eso sale solo para lo que
     * ya fue público: un borrador o una dirección que no existe siguen siendo 404, que no revela nada.
     */
    public function test_solo_lo_que_ya_fue_publico_responde_410(): void
    {
        $this->publicar($this->pagina, [], 'aprobado');
        $this->getJson(self::BASE.'/paginas/transparencia')->assertNotFound();
        $this->getJson(self::BASE.'/paginas/nunca-existio')->assertNotFound();
    }

    public function test_una_ruta_anterior_lleva_a_la_canonica_con_un_301(): void
    {
        $this->publicar($this->pagina, []);
        PaginaRuta::create(['pagina_id' => $this->pagina->id, 'sitio_id' => $this->sitio->id, 'idioma_id' => $this->idiomaId('es-CO'), 'slug' => 'transparencia-publica', 'es_canonica' => false]);

        $this->getJson(self::BASE.'/paginas/transparencia-publica')
            ->assertStatus(301)
            ->assertHeader('Location', '/api/v1/cms/principal/paginas/transparencia?idioma=es-CO')
            ->assertJsonPath('data.slug_canonico', 'transparencia');
    }

    public function test_un_aviso_vencido_no_se_muestra_en_la_pagina(): void
    {
        $this->publicar($this->pagina, [
            ['tipo' => 'aviso', 'region' => 'superior', 'contenido' => ['tipo_aviso' => 'informacion', 'mensaje' => 'Vigente']],
            ['tipo' => 'aviso', 'region' => 'superior', 'contenido' => ['tipo_aviso' => 'urgente', 'mensaje' => 'Vencido', 'vigente_desde' => '2020-01-01T00:00:00Z', 'vigente_hasta' => '2020-02-01T00:00:00Z']],
        ]);

        $avisos = $this->getJson(self::BASE.'/paginas/transparencia')->assertOk()->json('data.regiones.superior');

        $this->assertCount(1, $avisos);
        $this->assertSame('Vigente', $avisos[0]['contenido']['mensaje']);
    }

    public function test_un_documento_y_un_formulario_salen_con_su_direccion_y_sus_campos(): void
    {
        DB::table('doc.documento')->insert([
            'slug' => 'informe-anual', 'titulo' => 'Informe', 'tipo_id' => TipoDocumentoPublicable::query()->where('codigo', 'informe')->value('id'),
            'subseccion' => 1, 'url_externa' => 'https://example.com/i.pdf', 'fecha_publicacion' => now()->subDay(),
        ]);
        $documento = (string) DB::table('doc.documento')->where('slug', 'informe-anual')->value('uuid');
        $formulario = (string) DB::selectOne(
            "INSERT INTO cms.formulario (sitio_id, clave, nombre, accion, mensaje_exito, mensaje_error) VALUES (?, 'contacto', 'Contacto', '/contacto', 'Enviado', 'Falló') RETURNING uuid",
            [$this->sitio->id],
        )->uuid;
        DB::insert("INSERT INTO cms.formulario_campo (formulario_id, tipo_campo_id, nombre, etiqueta, requerido, orden) VALUES ((SELECT id FROM cms.formulario WHERE uuid = ?), (SELECT id FROM cms.tipo_campo ORDER BY id LIMIT 1), 'nombre', 'Su nombre', true, 1)", [$formulario]);
        $this->publicar($this->pagina, [
            ['tipo' => 'documento', 'region' => 'principal', 'contenido' => ['documento_uuid' => $documento, 'etiqueta' => 'Informe anual']],
            ['tipo' => 'formulario', 'region' => 'principal', 'contenido' => ['formulario_uuid' => $formulario]],
        ]);

        $this->getJson(self::BASE.'/paginas/transparencia')->assertOk()
            ->assertJsonPath('data.regiones.principal.0.contenido.url', '/api/v1/transparencia/documentos/informe-anual/archivo')
            ->assertJsonPath('data.regiones.principal.1.contenido.clave', 'contacto')
            ->assertJsonPath('data.regiones.principal.1.contenido.campos.0.nombre', 'nombre')
            ->assertJsonPath('data.regiones.principal.1.contenido.campos.0.requerido', true);
    }

    /**
     * Crea una página del tipo dado, con su ruta, y la publica por el flujo editorial.
     */
    private function paginaPublicada(string $clave, string $tipo, string $titulo): Pagina
    {
        $pagina = Pagina::create(['sitio_id' => $this->sitio->id, 'tipo_pagina_id' => $this->tipoId($tipo), 'clave' => $clave]);
        PaginaRuta::create(['pagina_id' => $pagina->id, 'sitio_id' => $this->sitio->id, 'idioma_id' => $this->idiomaId('es-CO'), 'slug' => $clave, 'es_canonica' => true]);
        $version = (string) $this->actingAs($this->admin)->postJson("/api/v1/panel/cms/paginas/{$pagina->uuid}/versiones", ['idioma' => 'es-CO', 'titulo' => $titulo])->json('data.uuid');
        foreach (['en_revision', 'aprobado', 'publicado'] as $estado) {
            $this->actingAs($this->admin)->postJson("/api/v1/panel/cms/versiones/{$version}/transiciones", ['estado' => $estado])->assertOk();
        }

        return $pagina;
    }

    public function test_un_bloque_de_lista_trae_sus_items_publicados_en_el_orden_y_con_el_limite_pedidos(): void
    {
        foreach (['alfa' => 'Alfa', 'beta' => 'Beta', 'gamma' => 'Gamma'] as $clave => $titulo) {
            $this->paginaPublicada($clave, 'seccion', $titulo);
        }
        $this->crearPagina('sin-publicar');
        $this->publicar($this->pagina, [
            ['tipo' => 'lista', 'region' => 'principal', 'contenido' => ['titulo' => 'Secciones', 'tipo_pagina' => 'seccion', 'limite' => 2, 'orden' => 'titulo']],
        ]);

        $items = $this->getJson(self::BASE.'/paginas/transparencia')->assertOk()->json('data.regiones.principal.0.contenido.items');

        $this->assertSame(['Alfa', 'Beta'], array_column($items, 'titulo'));
        $this->assertSame(['alfa', 'beta'], array_column($items, 'slug'));
    }

    public function test_una_lista_de_noticias_se_filtra_por_categoria(): void
    {
        foreach (['obra-nueva' => ['Obra nueva', 'servicios'], 'foro' => ['Foro ciudadano', 'participacion']] as $clave => [$titulo, $categoria]) {
            $pagina = $this->paginaPublicada($clave, 'noticia', $titulo);
            DB::insert(
                'INSERT INTO cms.noticia (pagina_id, categoria_noticia_id, fecha_noticia) VALUES (?, (SELECT id FROM cms.categoria_noticia WHERE codigo = ?), now())',
                [$pagina->id, $categoria],
            );
        }
        $this->publicar($this->pagina, [
            ['tipo' => 'lista', 'region' => 'principal', 'contenido' => ['categoria_noticia' => 'participacion']],
        ]);

        $items = $this->getJson(self::BASE.'/paginas/transparencia')->assertOk()->json('data.regiones.principal.0.contenido.items');

        $this->assertCount(1, $items);
        $this->assertSame('Foro ciudadano', $items[0]['titulo']);
    }

    public function test_los_items_de_noticias_traen_la_imagen_principal_por_uuid_de_medio_y_sin_ella_no_traen_clave(): void
    {
        $medio = $this->medioPublico();
        DB::update('UPDATE cms.medio SET alt_defecto = ? WHERE uuid = ?', ['Vista aérea de la obra', $medio]);

        $conImagen = $this->paginaPublicada('obra-con-foto', 'noticia', 'Obra con foto');
        DB::insert(
            'INSERT INTO cms.noticia (pagina_id, categoria_noticia_id, fecha_noticia, imagen_principal_id) VALUES (?, (SELECT id FROM cms.categoria_noticia WHERE codigo = ?), now(), (SELECT id FROM cms.medio WHERE uuid = ?))',
            [$conImagen->id, 'servicios', $medio],
        );
        $sinImagen = $this->paginaPublicada('obra-sin-foto', 'noticia', 'Obra sin foto');
        DB::insert(
            'INSERT INTO cms.noticia (pagina_id, categoria_noticia_id, fecha_noticia) VALUES (?, (SELECT id FROM cms.categoria_noticia WHERE codigo = ?), now())',
            [$sinImagen->id, 'servicios'],
        );
        $this->publicar($this->pagina, [
            ['tipo' => 'lista', 'region' => 'principal', 'contenido' => ['categoria_noticia' => 'servicios', 'orden' => 'titulo']],
        ]);

        $items = $this->getJson(self::BASE.'/paginas/transparencia')->assertOk()->json('data.regiones.principal.0.contenido.items');

        $this->assertSame(['Obra con foto', 'Obra sin foto'], array_column($items, 'titulo'));
        $this->assertSame(['url' => "/api/v1/cms/medios/{$medio}/archivo", 'alt' => 'Vista aérea de la obra'], $items[0]['imagen']);
        $this->assertArrayNotHasKey('imagen', $items[1]);
        $this->assertStringNotContainsString('imagen_ruta', (string) json_encode($items));
    }

    public function test_la_imagen_de_una_noticia_con_medio_no_publico_no_se_entrega(): void
    {
        $medio = $this->medioPublico();
        DB::update('UPDATE cms.medio SET es_publico = false WHERE uuid = ?', [$medio]);
        $pagina = $this->paginaPublicada('obra-privada', 'noticia', 'Obra privada');
        DB::insert(
            'INSERT INTO cms.noticia (pagina_id, categoria_noticia_id, fecha_noticia, imagen_principal_id) VALUES (?, (SELECT id FROM cms.categoria_noticia WHERE codigo = ?), now(), (SELECT id FROM cms.medio WHERE uuid = ?))',
            [$pagina->id, 'servicios', $medio],
        );
        $this->publicar($this->pagina, [
            ['tipo' => 'lista', 'region' => 'principal', 'contenido' => ['categoria_noticia' => 'servicios']],
        ]);

        $items = $this->getJson(self::BASE.'/paginas/transparencia')->assertOk()->json('data.regiones.principal.0.contenido.items');

        $this->assertCount(1, $items);
        $this->assertArrayNotHasKey('imagen', $items[0]);
    }

    public function test_un_micrositio_se_lee_por_su_slug_y_sus_paginas_no_se_mezclan_con_las_del_principal(): void
    {
        $dependencia = Dependencia::create(['uuid' => (string) Str::uuid(), 'entidad_id' => $this->sitio->entidad_id, 'nombre' => 'Movilidad', 'nivel_jerarquia' => 1]);
        $micrositio = Sitio::create([
            'entidad_id' => $this->sitio->entidad_id,
            'tipo_sitio_id' => (int) DB::table('cms.tipo_sitio')->where('codigo', 'micrositio')->value('id'),
            'dependencia_id' => $dependencia->id,
            'sitio_padre_id' => $this->sitio->id,
            'slug' => 'movilidad',
            'nombre' => 'Micrositio de Movilidad',
            'dominio_principal' => 'movilidad.local',
            'idioma_principal_id' => $this->idiomaId('es-CO'),
            'url_base' => 'https://movilidad.local',
        ]);
        $pagina = Pagina::create(['sitio_id' => $micrositio->id, 'tipo_pagina_id' => $this->tipoId('seccion'), 'clave' => 'tramites']);
        PaginaRuta::create(['pagina_id' => $pagina->id, 'sitio_id' => $micrositio->id, 'idioma_id' => $this->idiomaId('es-CO'), 'slug' => 'tramites', 'es_canonica' => true]);
        $version = (string) $this->actingAs($this->admin)->postJson("/api/v1/panel/cms/paginas/{$pagina->uuid}/versiones", ['idioma' => 'es-CO', 'titulo' => 'Trámites de movilidad'])->json('data.uuid');
        foreach (['en_revision', 'aprobado', 'publicado'] as $estado) {
            $this->actingAs($this->admin)->postJson("/api/v1/panel/cms/versiones/{$version}/transiciones", ['estado' => $estado])->assertOk();
        }

        $this->getJson('/api/v1/cms/movilidad/paginas/tramites')->assertOk()->assertJsonPath('data.titulo', 'Trámites de movilidad');
        $this->getJson(self::BASE.'/paginas/tramites')->assertNotFound();
        $this->getJson('/api/v1/cms/movilidad/paginas/transparencia')->assertNotFound();
    }

    public function test_el_mapa_es_un_arbol_solo_con_lo_publicado(): void
    {
        $hija = $this->crearPagina('presupuesto', $this->pagina);
        $borrador = $this->crearPagina('en-obra');
        PaginaRuta::create(['pagina_id' => $hija->id, 'sitio_id' => $this->sitio->id, 'idioma_id' => $this->idiomaId('es-CO'), 'slug' => 'presupuesto', 'es_canonica' => true]);
        $this->publicar($this->pagina, []);
        $this->publicar($hija, []);
        $this->versionEn('borrador', $borrador);

        $mapa = $this->getJson(self::BASE.'/mapa')->assertOk()->json('data');

        $this->assertCount(1, $mapa);
        $this->assertSame('transparencia', $mapa[0]['slug']);
        $this->assertSame('presupuesto', $mapa[0]['hijos'][0]['slug']);
    }

    public function test_el_menu_trae_los_items_publicados_y_los_vigentes(): void
    {
        $this->publicar($this->pagina, []);
        $menu = (int) DB::selectOne("INSERT INTO cms.menu (sitio_id, ubicacion_menu_id, clave, nombre) VALUES (?, (SELECT id FROM cms.ubicacion_menu WHERE codigo = 'principal'), 'principal', 'Principal') RETURNING id", [$this->sitio->id])->id;
        $padre = (int) DB::selectOne('INSERT INTO cms.menu_item (menu_id, pagina_id, etiqueta, orden) VALUES (?, ?, ?, 1) RETURNING id', [$menu, $this->pagina->id, 'Transparencia'])->id;
        DB::insert('INSERT INTO cms.menu_item (menu_id, menu_item_padre_id, etiqueta, url_externa, orden) VALUES (?, ?, ?, ?, 1)', [$menu, $padre, 'Datos abiertos', 'https://www.datos.gov.co']);
        DB::insert("INSERT INTO cms.menu_item (menu_id, etiqueta, url_externa, orden, vigente_hasta) VALUES (?, 'Vencido', 'https://x.test', 2, '2020-01-01')", [$menu]);
        DB::insert('INSERT INTO cms.menu_item (menu_id, etiqueta, pagina_id, orden) VALUES (?, ?, ?, 3)', [$menu, 'Página sin publicar', $this->crearPagina('oculta')->id]);

        $items = $this->getJson(self::BASE.'/menus/principal')->assertOk()->json('data');

        $this->assertCount(1, $items);
        $this->assertSame('Transparencia', $items[0]['etiqueta']);
        $this->assertSame('transparencia', $items[0]['pagina_slug']);
        $this->assertSame('Datos abiertos', $items[0]['hijos'][0]['etiqueta']);
        $this->getJson(self::BASE.'/menus/inexistente')->assertOk()->assertJsonPath('data', []);
    }

    public function test_el_pie_se_lee_con_sus_columnas_contactos_y_redes(): void
    {
        $this->getJson(self::BASE.'/pie')->assertNotFound();

        DB::insert(
            "INSERT INTO cms.pie_pagina (sitio_id, entidad_id, nombre_entidad, direccion, municipio_distrito, texto_legal) VALUES (?, ?, 'Alcaldía de prueba', 'Calle 1', 'Santa Marta', 'Texto legal')",
            [$this->sitio->id, $this->sitio->entidad_id],
        );

        $this->getJson(self::BASE.'/pie')->assertOk()
            ->assertJsonPath('data.nombre_entidad', 'Alcaldía de prueba')
            ->assertJsonPath('data.texto_legal', 'Texto legal')
            ->assertJsonPath('data.columnas', [])
            ->assertJsonPath('data.contactos', []);
    }

    public function test_los_avisos_vigentes_se_filtran_por_ubicacion(): void
    {
        $insertar = fn (string $mensaje, string $ubicacion, ?string $desde, ?string $hasta, bool $visible = true) => DB::insert(
            "INSERT INTO cms.aviso_sitio (sitio_id, tipo_aviso_id, mensaje, ubicacion, vigente_desde, vigente_hasta, es_visible) VALUES (?, (SELECT id FROM cms.tipo_aviso WHERE codigo = 'informacion'), ?, ?, ?, ?, ?)",
            [$this->sitio->id, $mensaje, $ubicacion, $desde, $hasta, $visible ? 'true' : 'false'],
        );
        $insertar('Cabecera vigente', 'cabecera', null, null);
        $insertar('Modal vigente', 'modal', '2020-01-01', '2099-01-01');
        $insertar('Vencido', 'cabecera', '2020-01-01', '2020-02-01');
        $insertar('Futuro', 'cabecera', '2099-01-01', null);
        $insertar('Oculto', 'cabecera', null, null, false);

        $todos = $this->getJson(self::BASE.'/avisos')->assertOk()->json('data');
        $this->assertEqualsCanonicalizing(['Cabecera vigente', 'Modal vigente'], array_column($todos, 'mensaje'));
        $this->getJson(self::BASE.'/avisos?ubicacion=modal')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.mensaje', 'Modal vigente');
    }

    public function test_las_redirecciones_activas_se_consultan_por_origen(): void
    {
        DB::insert("INSERT INTO cms.redireccion (sitio_id, tipo_redireccion_id, origen, destino) VALUES (?, (SELECT id FROM cms.tipo_redireccion WHERE codigo = '301'), '/viejo', '/nuevo')", [$this->sitio->id]);
        DB::insert("INSERT INTO cms.redireccion (sitio_id, tipo_redireccion_id, origen, destino, es_activa) VALUES (?, (SELECT id FROM cms.tipo_redireccion WHERE codigo = '302'), '/apagada', '/x', false)", [$this->sitio->id]);

        $this->getJson(self::BASE.'/redirecciones?origen=/viejo')->assertOk()->assertJsonPath('data.destino', '/nuevo')->assertJsonPath('data.tipo', '301');
        $this->getJson(self::BASE.'/redirecciones?origen=/apagada')->assertNotFound();
        $this->getJson(self::BASE.'/redirecciones')->assertUnprocessable()->assertJsonValidationErrors(['origen']);
    }

    public function test_el_archivo_de_un_medio_publico_se_descarga_y_uno_privado_no(): void
    {
        $medio = $this->medioPublico();

        $this->get("/api/v1/cms/medios/{$medio}/archivo")->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Type', 'image/png');

        DB::table('cms.medio')->where('uuid', $medio)->update(['es_publico' => false]);
        $this->get("/api/v1/cms/medios/{$medio}/archivo")->assertNotFound();
        $this->get('/api/v1/cms/medios/00000000-0000-7000-8000-000000000000/archivo')->assertNotFound();
    }

    public function test_el_idioma_mal_escrito_es_422(): void
    {
        $this->getJson(self::BASE.'/mapa?idioma=<script>')->assertUnprocessable()->assertJsonValidationErrors(['idioma']);
    }
}
