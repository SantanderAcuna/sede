<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\Cms\Bloque;
use App\Models\Cms\PaginaVersion;
use App\Models\Cms\Sitio;
use App\Models\Dependencia;
use App\Models\FileMedia;
use App\Models\TipoDocumentoPublicable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * F7.2c · Bloques tipados de una versión de página: los doce tipos y sus diez subtipos.
 *
 * Cada tipo se guarda, se lee y vuelve a guardarse igual. Se prueban las reglas de accesibilidad (texto alternativo,
 * subtítulos, destinos seguros), que las referencias sean del sitio, que solo se edite en borrador y por un editor, el
 * orden por región y la copia de los bloques al abrir una versión nueva.
 */
final class BloquesDePaginaTest extends TestCase
{
    use ConSitioDePrueba;
    use ConVersionesDePrueba;
    use RefreshDatabase;

    private string $medio;

    private string $formulario;

    private string $documento;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararElCms();
        $this->prepararLaPagina();
        $this->medio = $this->crearMedio($this->sitio);
        $this->formulario = (string) DB::selectOne(
            "INSERT INTO cms.formulario (sitio_id, clave, nombre, accion, mensaje_exito, mensaje_error) VALUES (?, 'contacto', 'Contacto', '/contacto', 'Enviado', 'Falló') RETURNING uuid",
            [$this->sitio->id],
        )->uuid;
        $this->documento = (string) DB::selectOne(
            "INSERT INTO doc.documento (slug, titulo, tipo_id, subseccion, url_externa) VALUES ('informe', 'Informe', ?, 1, 'https://example.com/informe.pdf') RETURNING uuid",
            [(int) TipoDocumentoPublicable::query()->where('codigo', 'informe')->value('id')],
        )->uuid;
    }

    private function crearMedio(Sitio $sitio): string
    {
        $archivo = FileMedia::factory()->create(['mime_type' => 'image/png']);

        return (string) DB::selectOne(
            "INSERT INTO cms.medio (sitio_id, tipo_medio_id, nombre, file_media_uuid) VALUES (?, (SELECT id FROM cms.tipo_medio WHERE codigo = 'imagen'), 'Foto', ?) RETURNING uuid",
            [$sitio->id, $archivo->uuid],
        )->uuid;
    }

    /**
     * Lleva una versión en borrador a otro estado por los pasos que el flujo permite, con motivo en cada uno.
     */
    private function llevarA(PaginaVersion $version, string $estado): void
    {
        $camino = [
            'en_revision' => ['en_revision'],
            'aprobado' => ['en_revision', 'aprobado'],
            'programado' => ['en_revision', 'aprobado', 'programado'],
            'publicado' => ['en_revision', 'aprobado', 'publicado'],
            'retirado' => ['en_revision', 'aprobado', 'publicado', 'retirado'],
            'archivado' => ['archivado'],
        ][$estado];

        foreach ($camino as $paso) {
            DB::table('cms.pagina_version')->where('id', $version->id)->update([
                'estado_id' => DB::table('cms.estado_contenido')->where('codigo', $paso)->value('id'),
                'motivo_cambio' => 'Paso de prueba',
            ]);
        }
    }

    private function rutaBloques(string $versionUuid): string
    {
        return "/api/v1/panel/cms/versiones/{$versionUuid}/bloques";
    }

    /**
     * Un contenido válido de cada tipo de bloque.
     *
     * @return array<string, mixed>
     */
    private function contenidoDe(string $tipo): array
    {
        $imagen = ['medio_uuid' => $this->medio, 'alt' => 'Fachada de la alcaldía', 'es_decorativo' => false, 'pie' => 'Sede', 'enlace_url' => null, 'permite_control_reproduccion' => true];

        return match ($tipo) {
            'hero', 'imagen' => $imagen,
            'texto_rico' => ['html' => '<p>Hola <strong>mundo</strong></p>', 'nivel_encabezado' => 3],
            'video' => [
                'medio_uuid' => null, 'url_externa' => 'https://example.com/video', 'proveedor' => 'otro', 'tiene_subtitulos' => true,
                'subtitulos_url' => 'https://example.com/sub.vtt', 'tiene_audiodescripcion' => false, 'audiodescripcion_url' => null,
                'guion_texto' => 'Guion del video', 'lengua_senas_url' => null, 'autoplay' => false, 'duracion_seg' => 90,
            ],
            'galeria' => ['titulo' => 'Fotos', 'columnas' => 2, 'items' => [
                ['medio_uuid' => $this->medio, 'alt' => 'Primera', 'pie' => null],
                ['medio_uuid' => $this->medio, 'alt' => 'Segunda', 'pie' => 'Pie'],
            ]],
            'enlace' => [
                'tipo_enlace' => 'interno', 'etiqueta' => 'Ver transparencia', 'url' => null, 'pagina_destino_uuid' => $this->pagina->uuid,
                'target' => '_self', 'rel' => null, 'descripcion' => null,
            ],
            'acordeon' => ['titulo' => 'Preguntas', 'permite_multiples_abiertos' => false, 'items' => [
                ['titulo' => 'Uno', 'contenido_html' => '<p>Respuesta uno</p>', 'abierto_por_defecto' => true],
                ['titulo' => 'Dos', 'contenido_html' => '<p>Respuesta dos</p>', 'abierto_por_defecto' => false],
            ]],
            'lista' => ['titulo' => 'Novedades', 'tipo_pagina' => 'seccion', 'categoria_noticia' => null, 'limite' => 4, 'orden' => 'titulo', 'pagina_ver_mas_uuid' => $this->pagina->uuid],
            'aviso' => ['tipo_aviso' => 'informacion', 'mensaje' => 'Atención al público', 'vigente_desde' => null, 'vigente_hasta' => null, 'url_destino' => '/atencion'],
            'documento' => ['documento_uuid' => $this->documento, 'etiqueta' => 'Informe anual', 'formato' => 'PDF', 'peso_bytes' => 2048, 'es_accesible' => true],
            'formulario' => ['formulario_uuid' => $this->formulario],
            'tabla' => [
                'leyenda' => 'Términos de respuesta', 'columnas' => ['Petición', 'Término'], 'encabezado_de_fila' => true, 'ordenable' => true,
                'filas' => [['Información', '10 días'], ['Consulta', '']],
            ],
            default => [],
        };
    }

    public function test_un_video_externo_solo_con_guion_se_acepta_sin_subtitulos(): void
    {
        $version = $this->versionEn('borrador');
        $contenido = array_merge($this->contenidoDe('video'), ['tiene_subtitulos' => false, 'subtitulos_url' => null, 'guion_texto' => 'Transcripción completa']);

        $this->actingAs($this->personaCon(['editor']))->postJson($this->rutaBloques($version->uuid), $this->cuerpo('video', $contenido))
            ->assertCreated()->assertJsonPath('data.contenido.guion_texto', 'Transcripción completa')->assertJsonPath('data.contenido.tiene_subtitulos', false);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function tiposDeBloque(): array
    {
        $tipos = ['hero', 'texto_rico', 'imagen', 'video', 'galeria', 'enlace', 'acordeon', 'lista', 'aviso', 'documento', 'formulario', 'separador', 'tabla', 'contactos_entidad', 'criterios_accesibilidad'];

        return array_combine($tipos, array_map(static fn (string $tipo): array => [$tipo], $tipos));
    }

    /**
     * @param  array<string, mixed>  $contenido
     * @return array<string, mixed>
     */
    private function cuerpo(string $tipo, array $contenido, string $region = 'principal'): array
    {
        return ['tipo' => $tipo, 'region' => $region, 'contenido' => $contenido];
    }

    public function test_sin_permiso_no_se_ven_los_bloques_ni_los_catalogos(): void
    {
        $version = $this->versionEn('borrador');
        $sinPermisos = $this->usuarioCon([]);

        $this->actingAs($sinPermisos)->getJson($this->rutaBloques($version->uuid))->assertForbidden();
        $this->actingAs($sinPermisos)->getJson('/api/v1/panel/cms/catalogos/bloques')->assertForbidden();
    }

    public function test_los_catalogos_traen_los_quince_tipos_y_las_regiones(): void
    {
        $respuesta = $this->actingAs($this->editorDePaginas())->getJson('/api/v1/panel/cms/catalogos/bloques')->assertOk();

        $this->assertCount(15, $respuesta->json('data.tipos_bloque'));
        $this->assertContains('principal', array_column($respuesta->json('data.regiones'), 'codigo'));
        $this->assertContains('urgente', array_column($respuesta->json('data.tipos_aviso'), 'codigo'));
        $this->assertContains('correo', array_column($respuesta->json('data.tipos_enlace'), 'codigo'));
    }

    #[DataProvider('tiposDeBloque')]
    public function test_cada_tipo_se_guarda_y_se_lee_igual(string $tipo): void
    {
        $version = $this->versionEn('borrador');
        $editor = $this->personaCon(['editor']);
        $contenido = $this->contenidoDe($tipo);

        $creado = $this->actingAs($editor)->postJson($this->rutaBloques($version->uuid), $this->cuerpo($tipo, $contenido))
            ->assertCreated()->assertJsonPath('data.tipo', $tipo)->assertJsonPath('data.orden', 0);

        $leido = $this->actingAs($editor)->getJson($this->rutaBloques($version->uuid))->assertOk()->json('data.0');
        $this->assertSame($creado->json('data.uuid'), $leido['uuid']);
        $this->assertEquals($contenido, $leido['contenido']);
    }

    public function test_los_bloques_nuevos_van_al_final_de_su_region(): void
    {
        $version = $this->versionEn('borrador');
        $editor = $this->personaCon(['editor']);

        foreach (['principal', 'principal', 'lateral'] as $region) {
            $this->actingAs($editor)->postJson($this->rutaBloques($version->uuid), $this->cuerpo('separador', [], $region))->assertCreated();
        }

        $bloques = $this->actingAs($editor)->getJson($this->rutaBloques($version->uuid))->json('data');
        $ordenes = array_map(static fn (array $b): string => $b['region'].':'.$b['orden'], $bloques);
        sort($ordenes);
        $this->assertSame(['lateral:0', 'principal:0', 'principal:1'], $ordenes);
    }

    public function test_el_texto_se_sanea_al_guardar(): void
    {
        $version = $this->versionEn('borrador');

        $this->actingAs($this->personaCon(['editor']))->postJson($this->rutaBloques($version->uuid), $this->cuerpo('texto_rico', [
            'html' => '<p>Seguro</p><script>alert(1)</script><p onclick="x()">Texto</p>',
        ]))->assertCreated();

        $html = (string) DB::table('cms.bloque_texto')->value('html');
        $this->assertStringNotContainsString('script', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringContainsString('Seguro', $html);
    }

    public function test_un_texto_sin_nada_que_leer_se_rechaza(): void
    {
        $version = $this->versionEn('borrador');

        $this->actingAs($this->personaCon(['editor']))
            ->postJson($this->rutaBloques($version->uuid), $this->cuerpo('texto_rico', ['html' => '<p></p>']))
            ->assertUnprocessable()->assertJsonValidationErrors(['contenido.html']);
    }

    public function test_una_imagen_exige_texto_alternativo_o_ser_decorativa(): void
    {
        $version = $this->versionEn('borrador');
        $editor = $this->personaCon(['editor']);
        $ruta = $this->rutaBloques($version->uuid);

        $this->actingAs($editor)->postJson($ruta, $this->cuerpo('imagen', ['medio_uuid' => $this->medio]))
            ->assertUnprocessable()->assertJsonValidationErrors(['contenido.alt']);
        $this->actingAs($editor)->postJson($ruta, $this->cuerpo('imagen', ['medio_uuid' => $this->medio, 'es_decorativo' => true, 'alt' => 'Se descarta']))
            ->assertCreated()->assertJsonPath('data.contenido.alt', '');
    }

    public function test_cada_imagen_de_una_galeria_lleva_su_texto_alternativo(): void
    {
        $version = $this->versionEn('borrador');
        $contenido = $this->contenidoDe('galeria');
        $contenido['items'][1]['alt'] = '';

        $this->actingAs($this->personaCon(['editor']))->postJson($this->rutaBloques($version->uuid), $this->cuerpo('galeria', $contenido))
            ->assertUnprocessable();
        $this->assertSame(0, Bloque::query()->count());
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function videosInaccesibles(): array
    {
        return [
            'sin guion y sin subtítulos' => [['tiene_subtitulos' => false, 'guion_texto' => null], 'contenido.guion_texto'],
            'con subtítulos pero sin guion' => [['tiene_subtitulos' => true, 'guion_texto' => null], 'contenido.guion_texto'],
            'guion en blanco' => [['guion_texto' => '   '], 'contenido.guion_texto'],
            'subtítulos sin archivo' => [['tiene_subtitulos' => true, 'subtitulos_url' => null], 'contenido.subtitulos_url'],
            'reproducción automática' => [['autoplay' => true], 'contenido.autoplay'],
            'sin origen del video' => [['url_externa' => null, 'medio_uuid' => null], 'contenido.medio_uuid'],
            'subtítulos con esquema peligroso' => [['subtitulos_url' => 'javascript:alert(1)'], 'contenido.subtitulos_url'],
        ];
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    #[DataProvider('videosInaccesibles')]
    public function test_un_video_inaccesible_se_rechaza(array $cambios, string $campo): void
    {
        $version = $this->versionEn('borrador');

        $this->actingAs($this->personaCon(['editor']))
            ->postJson($this->rutaBloques($version->uuid), $this->cuerpo('video', array_merge($this->contenidoDe('video'), $cambios)))
            ->assertUnprocessable()->assertJsonValidationErrors([$campo]);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function destinosPeligrosos(): array
    {
        return ['javascript' => ['javascript:alert(1)'], 'data' => ['data:text/html,x'], 'protocolo relativo' => ['//malo.example']];
    }

    #[DataProvider('destinosPeligrosos')]
    public function test_un_enlace_no_admite_destinos_peligrosos(string $destino): void
    {
        $version = $this->versionEn('borrador');
        $contenido = array_merge($this->contenidoDe('enlace'), ['url' => $destino, 'pagina_destino_uuid' => null]);

        $this->actingAs($this->personaCon(['editor']))->postJson($this->rutaBloques($version->uuid), $this->cuerpo('enlace', $contenido))
            ->assertUnprocessable()->assertJsonValidationErrors(['contenido.url']);
    }

    public function test_un_enlace_que_abre_otra_pestana_lleva_noopener(): void
    {
        $version = $this->versionEn('borrador');
        $contenido = array_merge($this->contenidoDe('enlace'), ['tipo_enlace' => 'externo', 'url' => 'https://example.com', 'pagina_destino_uuid' => null, 'target' => '_blank']);

        $this->actingAs($this->personaCon(['editor']))->postJson($this->rutaBloques($version->uuid), $this->cuerpo('enlace', $contenido))
            ->assertCreated()->assertJsonPath('data.contenido.rel', 'noopener noreferrer');
    }

    public function test_un_enlace_sin_destino_se_rechaza(): void
    {
        $version = $this->versionEn('borrador');
        $contenido = array_merge($this->contenidoDe('enlace'), ['url' => null, 'pagina_destino_uuid' => null]);

        $this->actingAs($this->personaCon(['editor']))->postJson($this->rutaBloques($version->uuid), $this->cuerpo('enlace', $contenido))
            ->assertUnprocessable()->assertJsonValidationErrors(['contenido.url']);
    }

    public function test_un_aviso_no_termina_antes_de_empezar(): void
    {
        $version = $this->versionEn('borrador');
        $contenido = array_merge($this->contenidoDe('aviso'), ['vigente_desde' => '2026-12-10T00:00:00Z', 'vigente_hasta' => '2026-12-01T00:00:00Z']);

        $this->actingAs($this->personaCon(['editor']))->postJson($this->rutaBloques($version->uuid), $this->cuerpo('aviso', $contenido))
            ->assertUnprocessable()->assertJsonValidationErrors(['contenido.vigente_hasta']);
    }

    public function test_un_acordeon_sin_ítems_o_con_texto_vacio_se_rechaza(): void
    {
        $version = $this->versionEn('borrador');
        $editor = $this->personaCon(['editor']);
        $ruta = $this->rutaBloques($version->uuid);

        $this->actingAs($editor)->postJson($ruta, $this->cuerpo('acordeon', ['items' => []]))->assertUnprocessable();
        $this->actingAs($editor)->postJson($ruta, $this->cuerpo('acordeon', ['items' => [['titulo' => 'Uno', 'contenido_html' => '<p></p>']]]))
            ->assertUnprocessable()->assertJsonValidationErrors(['contenido.items.0.contenido_html']);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function referenciasInvalidas(): array
    {
        return [
            'medio inexistente' => ['imagen', 'medio_uuid', '00000000-0000-7000-8000-000000000000'],
            'documento inexistente' => ['documento', 'documento_uuid', '00000000-0000-7000-8000-000000000000'],
            'formulario inexistente' => ['formulario', 'formulario_uuid', '00000000-0000-7000-8000-000000000000'],
            'tipo de enlace inexistente' => ['enlace', 'tipo_enlace', 'inventado'],
            'tipo de aviso inexistente' => ['aviso', 'tipo_aviso', 'inventado'],
        ];
    }

    #[DataProvider('referenciasInvalidas')]
    public function test_una_referencia_que_no_existe_se_rechaza(string $tipo, string $campo, string $valor): void
    {
        $version = $this->versionEn('borrador');
        $contenido = array_merge($this->contenidoDe($tipo), [$campo => $valor]);

        $this->actingAs($this->personaCon(['editor']))->postJson($this->rutaBloques($version->uuid), $this->cuerpo($tipo, $contenido))
            ->assertUnprocessable()->assertJsonValidationErrors(["contenido.{$campo}"]);
        $this->assertSame(0, Bloque::query()->count());
    }

    public function test_un_medio_de_otro_sitio_no_se_puede_usar(): void
    {
        $dependencia = Dependencia::create(['uuid' => (string) Str::uuid(), 'entidad_id' => $this->sitio->entidad_id, 'nombre' => 'Oficina', 'nivel_jerarquia' => 1]);
        $otroSitio = Sitio::create([
            'entidad_id' => $this->sitio->entidad_id,
            'tipo_sitio_id' => (int) DB::table('cms.tipo_sitio')->where('codigo', 'micrositio')->value('id'),
            'dependencia_id' => $dependencia->id,
            'sitio_padre_id' => $this->sitio->id,
            'slug' => 'oficina',
            'nombre' => 'Micrositio de la oficina',
            'dominio_principal' => 'oficina.local',
            'idioma_principal_id' => $this->idiomaId('es-CO'),
            'url_base' => 'https://oficina.local',
        ]);
        $ajeno = $this->crearMedio($otroSitio);
        $version = $this->versionEn('borrador');

        $this->actingAs($this->personaCon(['editor']))
            ->postJson($this->rutaBloques($version->uuid), $this->cuerpo('imagen', array_merge($this->contenidoDe('imagen'), ['medio_uuid' => $ajeno])))
            ->assertUnprocessable()->assertJsonValidationErrors(['contenido.medio_uuid']);
    }

    public function test_tipo_y_region_desconocidos_se_rechazan(): void
    {
        $version = $this->versionEn('borrador');
        $editor = $this->personaCon(['editor']);
        $ruta = $this->rutaBloques($version->uuid);

        $this->actingAs($editor)->postJson($ruta, $this->cuerpo('inventado', []))->assertUnprocessable()->assertJsonValidationErrors(['tipo']);
        $this->actingAs($editor)->postJson($ruta, $this->cuerpo('separador', [], 'inventada'))->assertUnprocessable()->assertJsonValidationErrors(['region']);
    }

    public function test_solo_el_editor_de_la_seccion_cambia_bloques(): void
    {
        $version = $this->versionEn('borrador');
        $ruta = $this->rutaBloques($version->uuid);

        $this->actingAs($this->personaCon(['revisor', 'aprobador']))->postJson($ruta, $this->cuerpo('separador', []))->assertForbidden();
        $this->actingAs($this->personaCon([]))->postJson($ruta, $this->cuerpo('separador', []))->assertForbidden();
        $this->assertSame(0, Bloque::query()->count());
    }

    #[DataProvider('estadosFueraDelBorrador')]
    public function test_una_version_fuera_del_borrador_no_admite_cambios_de_bloques(string $estado): void
    {
        $editor = $this->personaCon(['editor']);
        $borrador = $this->versionEn('borrador');
        $bloque = $this->actingAs($editor)->postJson($this->rutaBloques($borrador->uuid), $this->cuerpo('separador', []))->json('data.uuid');
        $version = $this->versionEn($estado, $this->crearPagina('subseccion', $this->pagina));
        $this->actingAs($editor)->postJson($this->rutaBloques($version->uuid), $this->cuerpo('separador', []))->assertConflict();

        $this->llevarA($borrador, $estado);
        $this->actingAs($editor)->patchJson("/api/v1/panel/cms/bloques/{$bloque}", ['visible' => false])->assertConflict();
        $this->actingAs($editor)->deleteJson("/api/v1/panel/cms/bloques/{$bloque}")->assertConflict();
        $this->actingAs($editor)->putJson($this->rutaBloques($borrador->uuid).'/orden', ['region' => 'principal', 'bloques' => [$bloque]])->assertConflict();
        $this->assertSame(1, Bloque::query()->count());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function estadosFueraDelBorrador(): array
    {
        return array_combine(
            ['en_revision', 'aprobado', 'programado', 'publicado', 'retirado', 'archivado'],
            array_map(static fn (string $estado): array => [$estado], ['en_revision', 'aprobado', 'programado', 'publicado', 'retirado', 'archivado']),
        );
    }

    public function test_la_base_impide_cambiar_los_bloques_de_una_version_publicada(): void
    {
        $version = $this->versionEn('borrador');
        $this->actingAs($this->personaCon(['editor']))->postJson($this->rutaBloques($version->uuid), $this->cuerpo('separador', []))->assertCreated();
        $this->llevarA($version, 'publicado');

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('sus bloques no se modifican ni eliminan');
        DB::table('cms.bloque')->where('pagina_version_id', $version->id)->update(['visible' => false]);
    }

    public function test_edita_la_apariencia_y_sustituye_el_contenido(): void
    {
        $version = $this->versionEn('borrador');
        $editor = $this->personaCon(['editor']);
        $uuid = (string) $this->actingAs($editor)->postJson($this->rutaBloques($version->uuid), $this->cuerpo('texto_rico', ['html' => '<p>Antes</p>']))->json('data.uuid');

        $this->actingAs($editor)->patchJson("/api/v1/panel/cms/bloques/{$uuid}", [
            'visible' => false, 'clase_css' => 'destacado grande', 'ancla' => 'inicio', 'contenido' => ['html' => '<p>Después</p>'],
        ])->assertOk()
            ->assertJsonPath('data.visible', false)
            ->assertJsonPath('data.clase_css', 'destacado grande')
            ->assertJsonPath('data.ancla', 'inicio')
            ->assertJsonPath('data.contenido.html', '<p>Después</p>');
        $this->assertSame(1, DB::table('cms.bloque_texto')->count());
    }

    public function test_el_tipo_de_un_bloque_no_se_cambia_y_su_apariencia_se_valida(): void
    {
        $version = $this->versionEn('borrador');
        $editor = $this->personaCon(['editor']);
        $uuid = (string) $this->actingAs($editor)->postJson($this->rutaBloques($version->uuid), $this->cuerpo('separador', []))->json('data.uuid');

        $this->actingAs($editor)->patchJson("/api/v1/panel/cms/bloques/{$uuid}", ['tipo' => 'imagen'])->assertUnprocessable()->assertJsonValidationErrors(['tipo']);
        $this->actingAs($editor)->patchJson("/api/v1/panel/cms/bloques/{$uuid}", ['ancla' => 'Con Mayúsculas'])->assertUnprocessable()->assertJsonValidationErrors(['ancla']);
        $this->actingAs($editor)->patchJson("/api/v1/panel/cms/bloques/{$uuid}", ['clase_css' => '"><script>'])->assertUnprocessable()->assertJsonValidationErrors(['clase_css']);
    }

    public function test_mover_un_bloque_de_region_lo_deja_al_final_y_una_posicion_ocupada_es_422(): void
    {
        $version = $this->versionEn('borrador');
        $editor = $this->personaCon(['editor']);
        $ruta = $this->rutaBloques($version->uuid);
        $primero = (string) $this->actingAs($editor)->postJson($ruta, $this->cuerpo('separador', []))->json('data.uuid');
        $this->actingAs($editor)->postJson($ruta, $this->cuerpo('separador', [], 'lateral'))->assertCreated();

        $this->actingAs($editor)->patchJson("/api/v1/panel/cms/bloques/{$primero}", ['region' => 'lateral'])
            ->assertOk()->assertJsonPath('data.region', 'lateral')->assertJsonPath('data.orden', 1);
        $this->actingAs($editor)->patchJson("/api/v1/panel/cms/bloques/{$primero}", ['orden' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors(['orden']);
    }

    public function test_reordena_los_bloques_de_una_region(): void
    {
        $version = $this->versionEn('borrador');
        $editor = $this->personaCon(['editor']);
        $ruta = $this->rutaBloques($version->uuid);
        $uuids = [];
        foreach (['uno', 'dos', 'tres'] as $titulo) {
            $uuids[] = (string) $this->actingAs($editor)->postJson($ruta, $this->cuerpo('aviso', array_merge($this->contenidoDe('aviso'), ['mensaje' => $titulo])))->json('data.uuid');
        }

        $this->actingAs($editor)->putJson($ruta.'/orden', ['region' => 'principal', 'bloques' => [$uuids[2], $uuids[0], $uuids[1]]])
            ->assertOk()
            ->assertJsonPath('data.0.contenido.mensaje', 'tres')
            ->assertJsonPath('data.1.contenido.mensaje', 'uno')
            ->assertJsonPath('data.2.contenido.mensaje', 'dos');
    }

    public function test_reordenar_exige_exactamente_los_bloques_de_la_region(): void
    {
        $version = $this->versionEn('borrador');
        $editor = $this->personaCon(['editor']);
        $ruta = $this->rutaBloques($version->uuid);
        $a = (string) $this->actingAs($editor)->postJson($ruta, $this->cuerpo('separador', []))->json('data.uuid');
        $this->actingAs($editor)->postJson($ruta, $this->cuerpo('separador', []))->assertCreated();

        $this->actingAs($editor)->putJson($ruta.'/orden', ['region' => 'principal', 'bloques' => [$a]])->assertUnprocessable()->assertJsonValidationErrors(['bloques']);
        $this->actingAs($editor)->putJson($ruta.'/orden', ['region' => 'principal', 'bloques' => [$a, $a]])->assertUnprocessable()->assertJsonValidationErrors(['bloques']);
    }

    public function test_elimina_un_bloque_con_su_subtipo_y_sus_hijos(): void
    {
        $version = $this->versionEn('borrador');
        $editor = $this->personaCon(['editor']);
        $uuid = (string) $this->actingAs($editor)->postJson($this->rutaBloques($version->uuid), $this->cuerpo('galeria', $this->contenidoDe('galeria')))->json('data.uuid');

        $this->actingAs($editor)->deleteJson("/api/v1/panel/cms/bloques/{$uuid}")->assertOk();

        $this->assertSame(0, Bloque::query()->count());
        $this->assertSame(0, DB::table('cms.bloque_galeria')->count());
        $this->assertSame(0, DB::table('cms.galeria_item')->count());
    }

    /**
     * Cada caso rompe una sola regla del bloque de tabla: sin leyenda o sin títulos de columna un lector de pantalla no puede
     * nombrar la tabla, y una fila con otra cantidad de celdas dejaría datos bajo la columna equivocada.
     *
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function tablasInvalidas(): array
    {
        return [
            'sin leyenda' => [['leyenda' => ''], 'contenido.leyenda'],
            'una sola columna' => [['columnas' => ['A'], 'filas' => [['1']]], 'contenido.columnas'],
            'nueve columnas' => [['columnas' => array_fill(0, 9, 'C'), 'filas' => [array_fill(0, 9, '1')]], 'contenido.columnas'],
            'columna sin título' => [['columnas' => ['A', '']], 'contenido.columnas.1'],
            'sin filas' => [['filas' => []], 'contenido.filas'],
            'ciento una filas' => [['filas' => array_fill(0, 101, ['a', 'b'])], 'contenido.filas'],
            'fila con una celda de menos' => [['filas' => [['a', 'b'], ['solo']]], 'contenido.filas.1'],
            'encabezado de fila vacío' => [['filas' => [['', 'b']]], 'contenido.filas.0.0'],
        ];
    }

    /**
     * @param  array<string, mixed>  $cambio
     */
    #[DataProvider('tablasInvalidas')]
    public function test_una_tabla_mal_formada_es_422_y_no_guarda_nada(array $cambio, string $campo): void
    {
        $version = $this->versionEn('borrador');

        $this->actingAs($this->personaCon(['editor']))
            ->postJson($this->rutaBloques($version->uuid), $this->cuerpo('tabla', array_replace($this->contenidoDe('tabla'), $cambio)))
            ->assertUnprocessable()->assertJsonValidationErrors($campo);

        $this->assertSame(0, Bloque::query()->count());
    }

    public function test_una_version_nueva_puede_copiar_los_bloques_de_otra(): void
    {
        $editor = $this->personaCon(['editor']);
        $origen = $this->versionEn('borrador');
        foreach (['texto_rico', 'galeria', 'acordeon', 'enlace', 'separador'] as $tipo) {
            $this->actingAs($editor)->postJson($this->rutaBloques($origen->uuid), $this->cuerpo($tipo, $this->contenidoDe($tipo)))->assertCreated();
        }
        $esperados = $this->actingAs($editor)->getJson($this->rutaBloques($origen->uuid))->json('data');

        $nueva = $this->actingAs($editor)->postJson("/api/v1/panel/cms/paginas/{$this->pagina->uuid}/versiones", [
            'idioma' => 'es-CO', 'titulo' => 'Segunda', 'copiar_de' => $origen->uuid,
        ])->assertCreated()->json('data.uuid');

        $copiados = $this->actingAs($editor)->getJson($this->rutaBloques($nueva))->json('data');
        $this->assertCount(5, $copiados);
        $this->assertSame(array_column($esperados, 'contenido'), array_column($copiados, 'contenido'));
        $this->assertSame(array_column($esperados, 'tipo'), array_column($copiados, 'tipo'));
        $this->assertNotSame(array_column($esperados, 'uuid'), array_column($copiados, 'uuid'));
        $this->assertSame(5, Bloque::query()->where('pagina_version_id', $origen->id)->count());
    }

    public function test_copiar_de_una_version_que_no_es_de_la_pagina_es_422(): void
    {
        $otra = $this->versionEn('borrador', $this->crearPagina('contratacion'));

        $this->actingAs($this->personaCon(['editor']))
            ->postJson("/api/v1/panel/cms/paginas/{$this->pagina->uuid}/versiones", ['idioma' => 'es-CO', 'titulo' => 'Nueva', 'copiar_de' => $otra->uuid])
            ->assertUnprocessable()->assertJsonValidationErrors(['copiar_de']);
    }

    public function test_la_bitacora_guarda_quien_puso_el_bloque(): void
    {
        $version = $this->versionEn('borrador');
        $editor = $this->personaCon(['editor']);

        $uuid = (string) $this->actingAs($editor)->postJson($this->rutaBloques($version->uuid), $this->cuerpo('separador', []))->json('data.uuid');

        $id = (int) Bloque::query()->where('uuid', $uuid)->value('id');
        $registro = DB::table('cms.auditoria_cambio')->where('tabla_afectada', 'bloque')->where('registro_id', $id)->where('operacion', 'INSERT')->first();
        $this->assertNotNull($registro);
        $this->assertSame($editor->id, (int) $registro->usuario_id);
    }
}
