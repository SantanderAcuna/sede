<?php

declare(strict_types=1);

namespace Tests\Feature\Transparencia;

use App\Models\DocumentoTransparencia;
use App\Models\FileMedia;
use App\Models\TipoDocumentoPublicable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Lectura pública de los documentos de transparencia.
 *
 * Los documentos se crean directamente en la base: aquí se prueba qué ve el ciudadano, no cómo los
 * carga el panel (eso lo cubre `PanelDocumentoTransparenciaTest`).
 */
final class DocumentosTransparenciaPublicosTest extends TestCase
{
    use RefreshDatabase;

    private int $contador = 0;

    /**
     * @param  array<string, mixed>  $campos  Valores que sustituyen a los de un documento publicado hoy.
     */
    private function documento(array $campos = []): DocumentoTransparencia
    {
        $this->contador++;

        return DocumentoTransparencia::create(array_merge([
            'slug' => 'documento-'.$this->contador,
            'titulo' => 'Documento '.$this->contador,
            'tipo_id' => (int) TipoDocumentoPublicable::query()->where('codigo', 'informe')->value('id'),
            'subseccion' => 1,
            'url_externa' => 'https://example.com/documento-'.$this->contador.'.pdf',
            'fecha_publicacion' => now()->subDay(),
        ], $campos));
    }

    public function test_el_catalogo_trae_los_quince_tipos_de_la_resolucion_1519(): void
    {
        $this->assertSame(15, TipoDocumentoPublicable::query()->count());
    }

    public function test_el_listado_muestra_solo_lo_publicado_y_no_retirado(): void
    {
        $this->documento(['titulo' => 'Visible']);
        $this->documento(['titulo' => 'Borrador', 'fecha_publicacion' => null]);
        $this->documento(['titulo' => 'Retirado', 'retirado_en' => now(), 'motivo_retiro' => 'Reemplazado']);

        $respuesta = $this->getJson('/api/v1/transparencia/documentos')->assertOk()->assertJsonPath('meta.total', 1);

        $this->assertSame('Visible', $respuesta->json('data.0.titulo'));
    }

    public function test_filtra_por_subseccion_tipo_vigencia_y_formato_abierto(): void
    {
        $this->documento(['titulo' => 'Plan 2025', 'subseccion' => 4, 'fecha_documento' => '2025-03-01', 'formato_abierto' => true,
            'tipo_id' => (int) TipoDocumentoPublicable::query()->where('codigo', 'plan')->value('id')]);
        $this->documento(['titulo' => 'Informe 2024', 'subseccion' => 4, 'fecha_documento' => '2024-06-01']);
        $this->documento(['titulo' => 'Otra sección', 'subseccion' => 2, 'fecha_documento' => '2025-01-01']);

        $this->getJson('/api/v1/transparencia/documentos?subseccion=planeacion')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/transparencia/documentos?subseccion=planeacion&tipo=plan')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/transparencia/documentos?vigencia=2025')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/transparencia/documentos?formato_abierto=1')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/transparencia/documentos?q=informe')->assertJsonPath('meta.total', 1);
    }

    public function test_un_filtro_invalido_se_rechaza_con_422(): void
    {
        $this->getJson('/api/v1/transparencia/documentos?subseccion=inventada')->assertStatus(422);
        $this->getJson('/api/v1/transparencia/documentos?vigencia=1999')->assertStatus(422);
    }

    public function test_el_detalle_devuelve_la_subseccion_y_el_tipo(): void
    {
        $this->documento(['slug' => 'plan-anual', 'titulo' => 'Plan anual', 'subseccion' => 4, 'fecha_documento' => '2025-01-31']);

        $this->getJson('/api/v1/transparencia/documentos/plan-anual')
            ->assertOk()
            ->assertJsonPath('data.slug', 'plan-anual')
            ->assertJsonPath('data.tipo.codigo', 'informe')
            ->assertJsonPath('data.subseccion.codigo', 'planeacion')
            ->assertJsonPath('data.vigencia', 2025)
            ->assertJsonPath('data.archivo', null);
    }

    public function test_lo_que_no_es_publico_responde_404_en_el_detalle(): void
    {
        $this->documento(['slug' => 'borrador', 'fecha_publicacion' => null]);
        $this->documento(['slug' => 'retirado', 'retirado_en' => now(), 'motivo_retiro' => 'Obsoleto']);

        $this->getJson('/api/v1/transparencia/documentos/borrador')->assertNotFound();
        $this->getJson('/api/v1/transparencia/documentos/retirado')->assertNotFound();
        $this->getJson('/api/v1/transparencia/documentos/no-existe')->assertNotFound();
    }

    public function test_el_archivo_se_descarga_con_su_nombre_y_sin_exponer_la_ruta_interna(): void
    {
        Storage::fake((string) config('filesystems.default'));
        $disco = (string) config('filesystems.default');
        Storage::disk($disco)->put('file_media/documento/acta.pdf', '%PDF-1.4 contenido');
        $media = FileMedia::create([
            'uso' => 'documento', 'filename' => 'acta.pdf', 'original_filename' => 'Acta de junio.pdf',
            'mime_type' => 'application/pdf', 'size' => 18, 'disk' => $disco, 'path' => 'file_media/documento/acta.pdf',
            'hash_sha256' => hash('sha256', '%PDF-1.4 contenido'),
        ]);
        $this->documento(['slug' => 'acta-junio', 'archivo_uuid' => $media->uuid, 'url_externa' => null]);

        $detalle = $this->getJson('/api/v1/transparencia/documentos/acta-junio')->assertOk();
        $detalle->assertJsonPath('data.archivo.url', '/api/v1/transparencia/documentos/acta-junio/archivo');
        $detalle->assertJsonPath('data.archivo.hash_sha256', hash('sha256', '%PDF-1.4 contenido'));
        $this->assertStringNotContainsString('file_media/documento', (string) json_encode($detalle->json()));

        $descarga = $this->get('/api/v1/transparencia/documentos/acta-junio/archivo')->assertOk();
        $descarga->assertHeader('Content-Type', 'application/pdf');
        $disposicion = (string) $descarga->headers->get('Content-Disposition');
        $this->assertStringContainsString('filename="Acta de junio.pdf"', $disposicion);
    }

    public function test_un_documento_con_direccion_externa_no_tiene_archivo_que_descargar(): void
    {
        $this->documento(['slug' => 'externo']);

        $this->get('/api/v1/transparencia/documentos/externo/archivo')->assertNotFound();
    }

    public function test_la_base_exige_un_archivo_o_una_direccion(): void
    {
        $this->expectException(QueryException::class);

        $this->documento(['url_externa' => null, 'archivo_uuid' => null]);
    }
}
