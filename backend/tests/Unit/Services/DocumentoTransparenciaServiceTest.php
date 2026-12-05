<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Contracts\Repositories\DocumentoTransparenciaRepositoryInterface;
use App\DTOs\Transparencia\FiltrosDeDocumentos;
use App\Exceptions\DocumentoNoEncontrado;
use App\Models\DocumentoPublico;
use App\Models\FileMedia;
use App\Services\DocumentoTransparenciaService;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * La lectura pública decide qué es «no encontrado»; el repositorio se sustituye por un doble, así que
 * aquí no hay base de datos: se prueba la regla, no la consulta.
 */
final class DocumentoTransparenciaServiceTest extends TestCase
{
    /** @var MockInterface&DocumentoTransparenciaRepositoryInterface */
    private MockInterface $repositorio;

    private DocumentoTransparenciaService $servicio;

    protected function setUp(): void
    {
        parent::setUp();
        /** @var MockInterface&DocumentoTransparenciaRepositoryInterface $repositorio */
        $repositorio = Mockery::mock(DocumentoTransparenciaRepositoryInterface::class);
        $this->repositorio = $repositorio;
        $this->servicio = new DocumentoTransparenciaService($this->repositorio);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_obtener_devuelve_el_documento_publico(): void
    {
        $documento = new DocumentoPublico;
        $this->repositorio->shouldReceive('publicadoPorSlug')->once()->with('plan-anual')->andReturn($documento);

        $this->assertSame($documento, $this->servicio->obtener('plan-anual'));
    }

    public function test_obtener_lanza_no_encontrado_si_no_es_publico_o_no_existe(): void
    {
        $this->repositorio->shouldReceive('publicadoPorSlug')->once()->with('borrador')->andReturn(null);

        $this->expectException(DocumentoNoEncontrado::class);

        $this->servicio->obtener('borrador');
    }

    public function test_el_archivo_de_un_documento_externo_es_no_encontrado(): void
    {
        $externo = new DocumentoPublico;
        $externo->setRelation('archivo', null);
        $this->repositorio->shouldReceive('publicadoPorSlug')->once()->with('externo')->andReturn($externo);

        $this->expectException(DocumentoNoEncontrado::class);

        $this->servicio->archivoDe('externo');
    }

    public function test_el_archivo_de_un_documento_propio_es_el_de_la_mediateca(): void
    {
        $archivo = new FileMedia;
        $documento = new DocumentoPublico;
        $documento->setRelation('archivo', $archivo);
        $this->repositorio->shouldReceive('publicadoPorSlug')->once()->with('acta')->andReturn($documento);

        $this->assertSame($archivo, $this->servicio->archivoDe('acta'));
    }

    public function test_el_mensaje_de_la_excepcion_lleva_el_slug_para_quien_depura(): void
    {
        $this->assertStringContainsString('inventado', DocumentoNoEncontrado::porSlug('inventado')->getMessage());
    }

    public function test_listar_entrega_los_filtros_al_repositorio_sin_tocarlos(): void
    {
        $filtros = new FiltrosDeDocumentos(subseccion: 4, tipo: 'plan', vigencia: 2026, formatoAbierto: true, texto: 'anual');
        /** @var MockInterface&LengthAwarePaginator<int, DocumentoPublico> $pagina */
        $pagina = Mockery::mock(LengthAwarePaginator::class);
        $this->repositorio->shouldReceive('paginarPublicados')->once()->with($filtros, 25)->andReturn($pagina);

        $this->assertSame($pagina, $this->servicio->listar($filtros, 25));
    }
}
