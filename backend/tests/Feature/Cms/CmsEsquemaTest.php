<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\FileMedia;
use App\Support\RolesBaseDeDatos;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F7.1 · Reglas del esquema `cms`, que viven en la base de datos y no en la aplicación.
 *
 * Es la batería de comportamiento del paquete (`_motor/db/tests/cms_smoke.sql`, 31 aserciones) portada a
 * PHPUnit para que corra en el CI. Cada caso intenta algo que la base debe rechazar y comprueba el código
 * de error SQLSTATE: 23514 (CHECK), 23505 (único), 23001 (restricción de borrado o de inmutabilidad) y
 * 42501 (privilegio). Una regla que se pierde en una migración deja de rechazar y la prueba falla.
 *
 * Los datos son de prueba y se deshacen con la transacción de cada test.
 */
final class CmsEsquemaTest extends TestCase
{
    use RefreshDatabase;

    private int $entidad;

    private int $sitio;

    private int $pagina;

    private int $version;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('El esquema cms sólo existe en PostgreSQL.');
        }

        $this->entidad = $this->insertar(
            "INSERT INTO ent.entidad (uuid, nombre, mision, vision) VALUES (gen_random_uuid(), 'Entidad de prueba del CMS', 'Misión de prueba', 'Visión de prueba') RETURNING id",
        );
        $this->sitio = $this->insertar(
            'INSERT INTO cms.sitio (entidad_id, tipo_sitio_id, nombre, dominio_principal, idioma_principal_id, url_base) '
            .'VALUES (?, ?, ?, ?, ?, ?) RETURNING id',
            [$this->entidad, $this->idDe('tipo_sitio', 'principal'), 'Sitio de prueba', 'prueba.local', $this->idDe('idioma', 'es-CO'), 'https://prueba.local'],
        );
        $this->pagina = $this->insertar(
            'INSERT INTO cms.pagina (sitio_id, tipo_pagina_id, clave, es_inicio) VALUES (?, ?, ?, true) RETURNING id',
            [$this->sitio, $this->idDe('tipo_pagina', 'inicio'), 'inicio'],
        );
        $this->version = $this->nuevaVersion(1);
    }

    /** @param list<mixed> $parametros */
    private function insertar(string $sql, array $parametros = []): int
    {
        return (int) DB::selectOne($sql, $parametros)->id;
    }

    /** Id de una fila de un catálogo del CMS a partir de su código. */
    private function idDe(string $catalogo, string $codigo): int
    {
        return (int) DB::table("cms.{$catalogo}")->where('codigo', $codigo)->value('id');
    }

    private function nuevaVersion(int $numero): int
    {
        return $this->insertar(
            'INSERT INTO cms.pagina_version (pagina_id, idioma_id, estado_id, numero_version, titulo) VALUES (?, ?, ?, ?, ?) RETURNING id',
            [$this->pagina, $this->idDe('idioma', 'es-CO'), $this->idDe('estado_contenido', 'borrador'), $numero, "Versión {$numero}"],
        );
    }

    private function pasarA(int $version, string $estado): void
    {
        DB::update('UPDATE cms.pagina_version SET estado_id = ? WHERE id = ?', [$this->idDe('estado_contenido', $estado), $version]);
    }

    /** Lleva una versión por el flujo completo hasta publicarla. */
    private function publicar(int $version): void
    {
        foreach (['en_revision', 'aprobado', 'publicado'] as $estado) {
            $this->pasarA($version, $estado);
        }
    }

    /**
     * Ejecuta la acción dentro de un punto de guardado y exige que la base la rechace con ese SQLSTATE.
     *
     * Sin el punto de guardado, el error abortaría la transacción de la prueba entera.
     *
     * @param  Closure(): mixed  $accion  Lo que se intenta contra la base.
     */
    private function debeFallar(string $sqlstate, Closure $accion, string $motivo = ''): void
    {
        try {
            DB::transaction($accion);
        } catch (QueryException $excepcion) {
            $this->assertSame($sqlstate, $excepcion->errorInfo[0] ?? null, $motivo.' '.$excepcion->getMessage());

            return;
        }

        $this->fail("La sentencia fue aceptada y debía rechazarse ({$sqlstate}). {$motivo}");
    }

    private function cuenta(string $sql, int ...$parametros): int
    {
        return (int) DB::selectOne($sql, $parametros)->n;
    }

    public function test_el_esquema_trae_las_59_tablas_las_10_vistas_y_el_flujo_sembrado(): void
    {
        $this->assertSame(59, (int) DB::selectOne("SELECT count(*) AS n FROM pg_tables WHERE schemaname = 'cms'")->n);
        // Las 10 del paquete, las 3 de lectura pública que agregó F7.4a (rutas, avisos vigentes y redirecciones) la de variantes públicas (A-3) y la de rutas retiradas (F7.8).
        $this->assertSame(15, (int) DB::selectOne("SELECT count(*) AS n FROM pg_views WHERE schemaname = 'cms'")->n);
        $this->assertSame(7, DB::table('cms.estado_contenido')->count(), 'siete estados editoriales');
        $this->assertSame(12, DB::table('cms.transicion_estado')->count(), 'doce transiciones autorizadas');
        $this->assertSame(4, DB::table('cms.rol_editorial')->count(), 'editor, revisor, aprobador y administrador de contenido');
    }

    public function test_un_borrador_no_es_visible_en_la_vista_publica(): void
    {
        $this->assertSame(0, $this->cuenta('SELECT count(*) AS n FROM cms.v_pagina_publicada WHERE pagina_id = ?', $this->pagina));
    }

    public function test_el_flujo_rechaza_saltar_de_borrador_a_publicado(): void
    {
        $this->debeFallar('23514', fn () => $this->pasarA($this->version, 'publicado'), 'borrador → publicado');
    }

    public function test_el_flujo_completo_publica_la_version_y_la_vista_publica_la_muestra(): void
    {
        $this->publicar($this->version);

        $this->assertSame(1, $this->cuenta('SELECT count(*) AS n FROM cms.pagina_version WHERE id = ? AND es_publicada', $this->version));
        $this->assertSame(1, $this->cuenta('SELECT count(*) AS n FROM cms.v_pagina_publicada WHERE pagina_id = ?', $this->pagina));
    }

    public function test_solo_una_version_publicada_por_pagina_e_idioma(): void
    {
        $this->publicar($this->version);
        $segunda = $this->nuevaVersion(2);
        $this->pasarA($segunda, 'en_revision');
        $this->pasarA($segunda, 'aprobado');

        $this->debeFallar('23505', fn () => $this->pasarA($segunda, 'publicado'), 'segunda versión publicada');
    }

    public function test_los_bloques_de_una_version_publicada_son_inmutables(): void
    {
        $this->publicar($this->version);

        $this->debeFallar('23001', fn () => DB::insert(
            'INSERT INTO cms.bloque (pagina_version_id, tipo_bloque_id, region_id, orden) VALUES (?, ?, ?, 99)',
            [$this->version, $this->idDe('tipo_bloque', 'texto_rico'), $this->idDe('region', 'principal')],
        ), 'insertar un bloque en una versión publicada');
    }

    public function test_lo_publicado_no_se_elimina(): void
    {
        $this->publicar($this->version);

        $this->debeFallar('23001', fn () => DB::delete('DELETE FROM cms.pagina_version WHERE id = ?', [$this->version]), 'Res. 1519/2020 art. 5');
    }

    public function test_un_bloque_tiene_exactamente_un_subtipo(): void
    {
        $bloque = $this->insertar(
            'INSERT INTO cms.bloque (pagina_version_id, tipo_bloque_id, region_id, orden) VALUES (?, ?, ?, 1) RETURNING id',
            [$this->version, $this->idDe('tipo_bloque', 'texto_rico'), $this->idDe('region', 'principal')],
        );
        DB::insert("INSERT INTO cms.bloque_texto (bloque_id, html, texto_plano) VALUES (?, '<p>x</p>', 'x')", [$bloque]);
        DB::insert(
            "INSERT INTO cms.bloque_enlace (bloque_id, tipo_enlace_id, etiqueta, url) VALUES (?, ?, 'x', 'https://x.test')",
            [$bloque, $this->idDe('tipo_enlace', 'externo')],
        );

        // El disparador es diferido: se comprueba al final de la transacción, así que se fuerza aquí.
        $this->debeFallar('23000', fn () => DB::statement('SET CONSTRAINTS ALL IMMEDIATE'), 'dos subtipos en el mismo bloque');
    }

    public function test_el_pie_exige_el_prefijo_57_en_el_conmutador(): void
    {
        $pie = $this->insertar(
            "INSERT INTO cms.pie_pagina (sitio_id, entidad_id, nombre_entidad, direccion, municipio_distrito) VALUES (?, ?, 'Entidad de prueba', 'Calle 1 # 2-3', 'Santa Marta') RETURNING id",
            [$this->sitio, $this->entidad],
        );
        $conmutador = $this->idDe('tipo_contacto', 'conmutador');

        $this->debeFallar('23514', fn () => DB::insert(
            "INSERT INTO cms.pie_contacto (pie_pagina_id, tipo_contacto_id, etiqueta, valor) VALUES (?, ?, 'Conmutador', '4234567')",
            [$pie, $conmutador],
        ), 'conmutador sin +57');

        DB::insert(
            "INSERT INTO cms.pie_contacto (pie_pagina_id, tipo_contacto_id, etiqueta, valor, orden) VALUES (?, ?, 'Conmutador', '+576054234567', 1)",
            [$pie, $conmutador],
        );
        $this->assertSame(1, $this->cuenta('SELECT count(*) AS n FROM cms.pie_contacto WHERE pie_pagina_id = ?', $pie));
    }

    public function test_un_item_de_menu_necesita_destino_y_respeta_la_profundidad_maxima(): void
    {
        $menu = $this->insertar(
            "INSERT INTO cms.menu (sitio_id, ubicacion_menu_id, clave, nombre, maxima_profundidad) VALUES (?, ?, 'destacado', 'Menú destacado', 3) RETURNING id",
            [$this->sitio, $this->idDe('ubicacion_menu', 'menu_destacado')],
        );

        $this->debeFallar('23514', fn () => DB::insert("INSERT INTO cms.menu_item (menu_id, etiqueta) VALUES (?, 'Huerfano')", [$menu]), 'ítem sin destino');

        $primero = $this->insertar("INSERT INTO cms.menu_item (menu_id, etiqueta, pagina_id, orden) VALUES (?, 'Inicio', ?, 1) RETURNING id", [$menu, $this->pagina]);
        $segundo = $this->insertar("INSERT INTO cms.menu_item (menu_id, menu_item_padre_id, etiqueta, url_externa, orden) VALUES (?, ?, 'Nivel 2', 'https://ejemplo.test/2', 1) RETURNING id", [$menu, $primero]);
        $tercero = $this->insertar("INSERT INTO cms.menu_item (menu_id, menu_item_padre_id, etiqueta, url_externa, orden) VALUES (?, ?, 'Nivel 3', 'https://ejemplo.test/3', 1) RETURNING id", [$menu, $segundo]);

        $this->debeFallar('23514', fn () => DB::insert(
            "INSERT INTO cms.menu_item (menu_id, menu_item_padre_id, etiqueta, url_externa, orden) VALUES (?, ?, 'Nivel 4', 'https://ejemplo.test/4', 1)",
            [$menu, $tercero],
        ), 'cuarto nivel con máximo 3');
    }

    public function test_el_arbol_de_paginas_no_admite_ciclos_y_la_portada_es_unica(): void
    {
        $this->debeFallar('23514', fn () => DB::update('UPDATE cms.pagina SET pagina_padre_id = ? WHERE id = ?', [$this->pagina, $this->pagina]), 'página padre de sí misma');
        $this->debeFallar('23505', fn () => DB::insert(
            "INSERT INTO cms.pagina (sitio_id, tipo_pagina_id, clave, es_inicio) VALUES (?, ?, 'inicio-2', true)",
            [$this->sitio, $this->idDe('tipo_pagina', 'inicio')],
        ), 'segunda portada del mismo sitio');
    }

    public function test_la_bitacora_del_cms_registra_los_cambios_y_es_inmutable(): void
    {
        DB::insert(
            "INSERT INTO cms.pie_pagina (sitio_id, entidad_id, nombre_entidad, direccion, municipio_distrito) VALUES (?, ?, 'Entidad de prueba', 'Calle 1 # 2-3', 'Santa Marta')",
            [$this->sitio, $this->entidad],
        );

        $this->assertGreaterThanOrEqual(1, DB::table('cms.auditoria_cambio')->where('tabla_afectada', 'pie_pagina')->count());
        $this->debeFallar('23001', fn () => DB::update("UPDATE cms.auditoria_cambio SET operacion = 'UPDATE'"), 'actualizar la bitácora');
    }

    public function test_la_mediateca_apunta_a_un_archivo_existente_y_exige_texto_alternativo(): void
    {
        $imagen = $this->idDe('tipo_medio', 'imagen');

        $this->debeFallar('23503', fn () => DB::insert(
            "INSERT INTO cms.medio (sitio_id, tipo_medio_id, nombre, file_media_uuid) VALUES (?, ?, 'x', gen_random_uuid())",
            [$this->sitio, $imagen],
        ), 'ficha de un archivo que no existe en file_media');

        $archivo = FileMedia::factory()->create(['mime_type' => 'image/png']);
        $medio = $this->insertar(
            "INSERT INTO cms.medio (sitio_id, tipo_medio_id, nombre, file_media_uuid, ancho_px, alto_px, alt_defecto) VALUES (?, ?, 'Logo', ?, 200, 80, 'Logo de la entidad') RETURNING id",
            [$this->sitio, $imagen, $archivo->uuid],
        );
        $this->debeFallar('23505', fn () => DB::insert(
            "INSERT INTO cms.medio (sitio_id, tipo_medio_id, nombre, file_media_uuid) VALUES (?, ?, 'Repetido', ?)",
            [$this->sitio, $imagen, $archivo->uuid],
        ), 'dos fichas del mismo archivo en el mismo sitio');
        $bloque = $this->insertar(
            'INSERT INTO cms.bloque (pagina_version_id, tipo_bloque_id, region_id, orden) VALUES (?, ?, ?, 2) RETURNING id',
            [$this->version, $this->idDe('tipo_bloque', 'imagen'), $this->idDe('region', 'principal')],
        );

        $this->debeFallar('23514', fn () => DB::insert(
            "INSERT INTO cms.bloque_medio (bloque_id, medio_id, alt, es_decorativo) VALUES (?, ?, '', false)",
            [$bloque, $medio],
        ), 'imagen no decorativa sin alt (CC1)');
    }

    public function test_un_video_con_subtitulos_declarados_necesita_su_url(): void
    {
        $bloque = $this->insertar(
            'INSERT INTO cms.bloque (pagina_version_id, tipo_bloque_id, region_id, orden) VALUES (?, ?, ?, 3) RETURNING id',
            [$this->version, $this->idDe('tipo_bloque', 'video'), $this->idDe('region', 'principal')],
        );

        $this->debeFallar('23514', fn () => DB::insert(
            "INSERT INTO cms.bloque_video (bloque_id, url_externa, tiene_subtitulos) VALUES (?, 'https://video.test/v', true)",
            [$bloque],
        ), 'subtítulos sin URL');
    }

    public function test_un_micrositio_exige_dependencia_y_solo_hay_un_sitio_principal(): void
    {
        $dependencia = $this->insertar("INSERT INTO ent.dependencia (entidad_id, nombre, orden) VALUES (?, 'Secretaria de Movilidad', 1) RETURNING id", [$this->entidad]);
        $micrositio = $this->idDe('tipo_sitio', 'micrositio');
        $idioma = $this->idDe('idioma', 'es-CO');

        $this->debeFallar('23514', fn () => DB::insert(
            "INSERT INTO cms.sitio (entidad_id, tipo_sitio_id, nombre, idioma_principal_id, url_base) VALUES (?, ?, 'Micrositio invalido', ?, 'https://prueba.local')",
            [$this->entidad, $micrositio, $idioma],
        ), 'micrositio sin dependencia');
        $this->debeFallar('23505', fn () => DB::insert(
            "INSERT INTO cms.sitio (entidad_id, tipo_sitio_id, nombre, idioma_principal_id, url_base) VALUES (?, ?, 'Segundo principal', ?, 'https://otro.local')",
            [$this->entidad, $this->idDe('tipo_sitio', 'principal'), $idioma],
        ), 'segundo sitio principal');

        $sql = 'INSERT INTO cms.sitio (entidad_id, tipo_sitio_id, dependencia_id, sitio_padre_id, slug, nombre, idioma_principal_id, url_base) VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
        DB::insert($sql, [$this->entidad, $micrositio, $dependencia, $this->sitio, 'movilidad', 'Micrositio de Movilidad', $idioma, 'https://prueba.local/dependencias/movilidad']);

        $this->debeFallar('23505', fn () => DB::insert(
            $sql,
            [$this->entidad, $micrositio, $dependencia, $this->sitio, 'movilidad-2', 'Otro micrositio', $idioma, 'https://prueba.local/dependencias/movilidad-2'],
        ), 'segundo micrositio de la misma dependencia');
    }

    public function test_el_rol_de_lectura_ve_la_pagina_publicada_pero_no_las_tablas_base(): void
    {
        RolesBaseDeDatos::aplicar();
        $this->publicar($this->version);

        DB::statement('SET LOCAL ROLE sede_lectura');
        try {
            $this->assertSame(1, $this->cuenta('SELECT count(*) AS n FROM cms.v_pagina_publicada WHERE pagina_id = ?', $this->pagina));
            $this->debeFallar('42501', fn () => DB::select('SELECT count(*) FROM cms.pagina_version'), 'leer borradores y versiones');
        } finally {
            DB::statement('RESET ROLE');
        }
    }

    public function test_el_mapa_del_sitio_incluye_las_paginas_hijas_visibles(): void
    {
        DB::insert(
            "INSERT INTO cms.pagina (sitio_id, tipo_pagina_id, pagina_padre_id, clave, orden) VALUES (?, ?, ?, 'transparencia', 1)",
            [$this->sitio, $this->idDe('tipo_pagina', 'seccion'), $this->pagina],
        );

        $this->assertSame(2, $this->cuenta('SELECT count(*) AS n FROM cms.v_mapa_sitio'));
    }

    public function test_la_pagina_de_accesibilidad_no_cita_un_fundamento_sin_respaldo(): void
    {
        $fuente = (string) DB::table('cms.tipo_pagina')->where('codigo', 'accesibilidad')->value('fuente_legal');

        $this->assertStringContainsString('2.1.1.2.2.2', $fuente);
        $this->assertStringNotContainsString('2.1.1.2.1.4', $fuente);
    }
}
