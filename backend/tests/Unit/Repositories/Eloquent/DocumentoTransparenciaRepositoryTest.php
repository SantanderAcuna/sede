<?php

declare(strict_types=1);

namespace Tests\Unit\Repositories\Eloquent;

use App\DTOs\Transparencia\FiltrosDeDocumentos;
use App\Models\DocumentoTransparencia;
use App\Models\TipoDocumentoPublicable;
use App\Repositories\Eloquent\DocumentoTransparenciaRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Consultas de los documentos de transparencia: la lectura pública solo ve lo publicado y los filtros
 * se combinan; el panel ve todo. Se prueban contra la base real porque lo que importa es la vista.
 */
final class DocumentoTransparenciaRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private DocumentoTransparenciaRepository $repositorio;

    private int $contador = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repositorio = new DocumentoTransparenciaRepository;
    }

    /** @param array<string, mixed> $campos */
    private function documento(array $campos = []): DocumentoTransparencia
    {
        $this->contador++;

        return $this->repositorio->crear(array_merge([
            'slug' => 'doc-'.$this->contador,
            'titulo' => 'Documento '.$this->contador,
            'tipo_id' => (int) TipoDocumentoPublicable::query()->where('codigo', 'informe')->value('id'),
            'subseccion' => 1,
            'url_externa' => 'https://example.com/'.$this->contador,
            'fecha_publicacion' => now(),
        ], $campos));
    }

    public function test_la_lectura_publica_excluye_borradores_y_retirados(): void
    {
        $this->documento(['titulo' => 'Visible']);
        $this->documento(['fecha_publicacion' => null]);
        $this->documento(['retirado_en' => now(), 'motivo_retiro' => 'Obsoleto']);

        $pagina = $this->repositorio->paginarPublicados(new FiltrosDeDocumentos, 25);

        $this->assertSame(1, $pagina->total());
        $this->assertSame('Visible', $pagina->items()[0]->titulo);
    }

    public function test_los_filtros_se_combinan(): void
    {
        $plan = (int) TipoDocumentoPublicable::query()->where('codigo', 'plan')->value('id');
        $this->documento(['titulo' => 'Plan abierto 2025', 'subseccion' => 4, 'tipo_id' => $plan, 'fecha_documento' => '2025-03-01', 'formato_abierto' => true]);
        $this->documento(['titulo' => 'Plan cerrado 2025', 'subseccion' => 4, 'tipo_id' => $plan, 'fecha_documento' => '2025-04-01']);
        $this->documento(['titulo' => 'Informe 2024', 'subseccion' => 4, 'fecha_documento' => '2024-06-01']);

        $this->assertSame(3, $this->repositorio->paginarPublicados(new FiltrosDeDocumentos(subseccion: 4), 25)->total());
        $this->assertSame(2, $this->repositorio->paginarPublicados(new FiltrosDeDocumentos(subseccion: 4, tipo: 'plan'), 25)->total());
        $this->assertSame(1, $this->repositorio->paginarPublicados(new FiltrosDeDocumentos(subseccion: 4, tipo: 'plan', formatoAbierto: true), 25)->total());
        $this->assertSame(2, $this->repositorio->paginarPublicados(new FiltrosDeDocumentos(vigencia: 2025), 25)->total());
        $this->assertSame(1, $this->repositorio->paginarPublicados(new FiltrosDeDocumentos(texto: 'informe'), 25)->total());
    }

    public function test_el_texto_no_interpreta_comodines_de_quien_escribe(): void
    {
        $this->documento(['titulo' => 'Avance 100% del plan']);
        $this->documento(['titulo' => 'Otro documento']);

        $this->assertSame(1, $this->repositorio->paginarPublicados(new FiltrosDeDocumentos(texto: '100%'), 25)->total());
        $this->assertSame(0, $this->repositorio->paginarPublicados(new FiltrosDeDocumentos(texto: '%%%'), 25)->total());
    }

    public function test_el_listado_ordena_por_fecha_del_documento_y_deja_al_final_los_sin_fecha(): void
    {
        $this->documento(['titulo' => 'Sin fecha']);
        $this->documento(['titulo' => 'Antiguo', 'fecha_documento' => '2020-01-01']);
        $this->documento(['titulo' => 'Reciente', 'fecha_documento' => '2026-01-01']);

        $titulos = array_map(static fn ($d) => $d->titulo, $this->repositorio->paginarPublicados(new FiltrosDeDocumentos, 25)->items());

        $this->assertSame(['Reciente', 'Antiguo', 'Sin fecha'], $titulos);
    }

    public function test_el_slug_publico_no_resuelve_borradores(): void
    {
        $this->documento(['slug' => 'publico']);
        $this->documento(['slug' => 'borrador', 'fecha_publicacion' => null]);

        $this->assertNotNull($this->repositorio->publicadoPorSlug('publico'));
        $this->assertNull($this->repositorio->publicadoPorSlug('borrador'));
        $this->assertTrue($this->repositorio->slugExiste('borrador'));
        $this->assertFalse($this->repositorio->slugExiste('inexistente'));
    }

    public function test_el_panel_ve_borradores_y_retirados_y_filtra_por_subseccion(): void
    {
        $this->documento(['subseccion' => 2, 'fecha_publicacion' => null]);
        $this->documento(['subseccion' => 2, 'retirado_en' => now(), 'motivo_retiro' => 'Obsoleto']);
        $this->documento(['subseccion' => 3]);

        $this->assertSame(3, $this->repositorio->paginarParaPanel('', null, 50)->total());
        $this->assertSame(2, $this->repositorio->paginarParaPanel('', 2, 50)->total());
    }
}
