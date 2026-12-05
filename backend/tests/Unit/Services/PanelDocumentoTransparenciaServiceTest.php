<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Contracts\Repositories\DocumentoTransparenciaRepositoryInterface;
use App\Contracts\Services\FilesMediaServiceInterface;
use App\DTOs\Transparencia\EntradaDeDocumento;
use App\Models\DocumentoTransparencia;
use App\Models\FileMedia;
use App\Services\PanelDocumentoTransparenciaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * Reglas de la gestión de documentos: el `slug` único, cuándo es público un documento y qué se guarda
 * al retirarlo. El repositorio y la mediateca son dobles; la transacción es la de la prueba.
 */
final class PanelDocumentoTransparenciaServiceTest extends TestCase
{
    use RefreshDatabase;

    /** @var MockInterface&DocumentoTransparenciaRepositoryInterface */
    private MockInterface $repositorio;

    /** @var MockInterface&FilesMediaServiceInterface */
    private MockInterface $archivos;

    private PanelDocumentoTransparenciaService $servicio;

    protected function setUp(): void
    {
        parent::setUp();
        /** @var MockInterface&DocumentoTransparenciaRepositoryInterface $repositorio */
        $repositorio = Mockery::mock(DocumentoTransparenciaRepositoryInterface::class);
        /** @var MockInterface&FilesMediaServiceInterface $archivos */
        $archivos = Mockery::mock(FilesMediaServiceInterface::class);
        $this->repositorio = $repositorio;
        $this->archivos = $archivos;
        $this->servicio = new PanelDocumentoTransparenciaService($this->repositorio, $this->archivos);
    }

    /** @return array<string, mixed> */
    private function campos(string $titulo = 'Plan anual 2026'): array
    {
        return ['titulo' => $titulo, 'tipo_id' => 2, 'subseccion' => 4, 'url_externa' => 'https://example.com/a'];
    }

    public function test_crear_publicado_pone_la_fecha_de_publicacion_y_la_autoria(): void
    {
        Carbon::setTestNow('2026-12-05 10:00:00');
        $this->repositorio->shouldReceive('slugExiste')->andReturn(false);
        $this->repositorio->shouldReceive('crear')->once()->withArgs(function (array $campos): bool {
            return $campos['slug'] === 'plan-anual-2026'
                && $campos['fecha_publicacion']->toDateTimeString() === '2026-12-05 10:00:00'
                && $campos['created_by'] === 7
                && $campos['archivo_uuid'] === null;
        })->andReturn(new DocumentoTransparencia);

        $this->servicio->crear(new EntradaDeDocumento($this->campos(), null, true, 7));
        Carbon::setTestNow();
    }

    public function test_crear_sin_publicar_deja_un_borrador(): void
    {
        $this->repositorio->shouldReceive('slugExiste')->andReturn(false);
        $this->repositorio->shouldReceive('crear')->once()
            ->withArgs(fn (array $campos): bool => $campos['fecha_publicacion'] === null)
            ->andReturn(new DocumentoTransparencia);

        $this->servicio->crear(new EntradaDeDocumento($this->campos(), null, false, 7));
    }

    public function test_el_slug_repetido_recibe_un_sufijo_numerico(): void
    {
        $this->repositorio->shouldReceive('slugExiste')->with('plan-anual-2026')->andReturn(true);
        $this->repositorio->shouldReceive('slugExiste')->with('plan-anual-2026-2')->andReturn(true);
        $this->repositorio->shouldReceive('slugExiste')->with('plan-anual-2026-3')->andReturn(false);
        $this->repositorio->shouldReceive('crear')->once()
            ->withArgs(fn (array $campos): bool => $campos['slug'] === 'plan-anual-2026-3')
            ->andReturn(new DocumentoTransparencia);

        $this->servicio->crear(new EntradaDeDocumento($this->campos(), null, true, null));
    }

    public function test_un_titulo_sin_letras_usa_documento_como_slug(): void
    {
        $this->repositorio->shouldReceive('slugExiste')->andReturn(false);
        $this->repositorio->shouldReceive('crear')->once()
            ->withArgs(fn (array $campos): bool => $campos['slug'] === 'documento')
            ->andReturn(new DocumentoTransparencia);

        $this->servicio->crear(new EntradaDeDocumento($this->campos('¿¿??'), null, true, null));
    }

    public function test_el_archivo_nuevo_se_guarda_en_la_mediateca_con_uso_documento(): void
    {
        $archivo = UploadedFile::fake()->create('plan.pdf', 10, 'application/pdf');
        $media = new FileMedia;
        $media->uuid = '11111111-1111-4111-8111-111111111111';
        $this->archivos->shouldReceive('upload')->once()->with($archivo, 'documento', 7)->andReturn($media);
        $this->repositorio->shouldReceive('slugExiste')->andReturn(false);
        $this->repositorio->shouldReceive('crear')->once()
            ->withArgs(fn (array $campos): bool => $campos['archivo_uuid'] === $media->uuid)
            ->andReturn(new DocumentoTransparencia);

        $this->servicio->crear(new EntradaDeDocumento($this->campos(), $archivo, true, 7));
    }

    public function test_actualizar_conserva_la_publicacion_original_y_limpia_el_retiro(): void
    {
        $original = Carbon::parse('2026-01-15 08:00:00');
        $documento = new DocumentoTransparencia;
        $documento->fecha_publicacion = $original;
        $this->repositorio->shouldReceive('actualizar')->once()->withArgs(function (DocumentoTransparencia $d, array $campos) use ($original): bool {
            return $campos['fecha_publicacion']->equalTo($original)
                && $campos['retirado_en'] === null
                && $campos['motivo_retiro'] === null
                && ! array_key_exists('slug', $campos)
                && ! array_key_exists('archivo_uuid', $campos);
        })->andReturn($documento);

        $this->servicio->actualizar($documento, new EntradaDeDocumento($this->campos(), null, true, 7));
    }

    public function test_despublicar_en_la_edicion_borra_la_fecha_de_publicacion(): void
    {
        $documento = new DocumentoTransparencia;
        $documento->fecha_publicacion = Carbon::now();
        $this->repositorio->shouldReceive('actualizar')->once()
            ->withArgs(fn (DocumentoTransparencia $d, array $campos): bool => $campos['fecha_publicacion'] === null)
            ->andReturn($documento);

        $this->servicio->actualizar($documento, new EntradaDeDocumento($this->campos(), null, false, 7));
    }

    public function test_retirar_guarda_la_fecha_el_motivo_y_quien_retira(): void
    {
        $documento = new DocumentoTransparencia;
        $this->repositorio->shouldReceive('actualizar')->once()->withArgs(function (DocumentoTransparencia $d, array $campos): bool {
            return $campos['motivo_retiro'] === 'Reemplazado por la versión 2'
                && $campos['updated_by'] === 9
                && $campos['retirado_en'] instanceof Carbon;
        })->andReturn($documento);

        $this->assertSame($documento, $this->servicio->retirar($documento, 'Reemplazado por la versión 2', 9));
    }
}
