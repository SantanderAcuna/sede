<?php

declare(strict_types=1);

namespace Tests\Feature\Mediateca;

use App\Contracts\Services\FilesMediaServiceInterface;
use App\Models\FileMedia;
use App\Models\TipoDocumentoPublicable;
use App\Models\User;
use App\Support\Archivos\FormatoAbierto;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * F7.3a · Datos abiertos (CSV, JSON y XML) como archivos de documentos de transparencia.
 *
 * La Ley 1712 pide publicar datos en formatos abiertos. El detector de tipos de PHP los ve como texto, así que el
 * sistema los guardaba como `.bin` o los rechazaba. Se prueba que se acepten por su contenido, que un archivo que dice
 * ser de un formato y no lo es se rechace, y que se entreguen como descarga y no dentro de la página.
 */
final class FormatosAbiertosTest extends TestCase
{
    use RefreshDatabase;

    private const RUTA = '/api/v1/panel/transparencia/documentos';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        Storage::fake((string) config('filesystems.default'));
    }

    /**
     * Un archivo real en disco: el detector de tipos mira sus bytes, como en producción. `UploadedFile::fake()` deduce el
     * tipo del nombre y taparía justo lo que se quiere probar.
     */
    private function archivoReal(string $nombre, string $contenido): UploadedFile
    {
        $ruta = (string) tempnam(sys_get_temp_dir(), 'fa');
        file_put_contents($ruta, $contenido);

        return new UploadedFile($ruta, $nombre, null, null, true);
    }

    private function editor(): User
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(['documentos.ver', 'documentos.crear', 'documentos.editar', 'documentos.eliminar']);

        return $usuario;
    }

    /**
     * @return array<string, mixed>
     */
    private function datos(UploadedFile $archivo): array
    {
        return [
            'titulo' => 'Datos abiertos de contratación',
            'tipo_id' => (int) TipoDocumentoPublicable::query()->where('codigo', 'informe')->value('id'),
            'subseccion' => 3,
            'formato_abierto' => true,
            'archivo' => $archivo,
            'publicar' => true,
        ];
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function archivosValidos(): array
    {
        return [
            'csv' => ['contratos.csv', "id,valor\n1,100\n2,250\n", 'csv'],
            'json' => ['contratos.json', '{"contratos":[{"id":1,"valor":100}]}', 'json'],
            'xml' => ['contratos.xml', '<?xml version="1.0" encoding="UTF-8"?><contratos><contrato id="1"/></contratos>', 'xml'],
        ];
    }

    #[DataProvider('archivosValidos')]
    public function test_los_datos_abiertos_validos_se_guardan_con_su_extension_y_se_descargan(string $nombre, string $contenido, string $extension): void
    {
        $alta = $this->actingAs($this->editor())
            ->post(self::RUTA, $this->datos($this->archivoReal($nombre, $contenido)), ['Accept' => 'application/json'])
            ->assertCreated();

        $archivo = FileMedia::query()->where('uuid', $alta->json('data.archivo.uuid'))->firstOrFail();
        $this->assertStringEndsWith('.'.$extension, $archivo->filename);
        $this->assertSame(hash('sha256', $contenido), $archivo->hash_sha256);

        $descarga = $this->get('/api/v1/transparencia/documentos/'.$alta->json('data.slug').'/archivo')->assertOk();
        $this->assertStringStartsWith('attachment', (string) $descarga->headers->get('Content-Disposition'));
        $descarga->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function archivosInvalidos(): array
    {
        return [
            'JSON mal formado' => ['datos.json', '{"contratos": [1, 2'],
            'XML mal formado' => ['datos.xml', '<contratos><contrato></contratos>'],
            'XML con tipo de documento' => ['datos.xml', '<?xml version="1.0"?><!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]><x>&e;</x>'],
            'CSV vacío' => ['datos.csv', "  \n"],
            'binario que dice ser CSV' => ['datos.csv', "id,valor\0\x01\x02"],
            'no es UTF-8' => ['datos.csv', "id,valor\n\xff\xfe,1"],
        ];
    }

    #[DataProvider('archivosInvalidos')]
    public function test_un_archivo_que_dice_ser_de_datos_abiertos_y_no_lo_es_se_rechaza(string $nombre, string $contenido): void
    {
        $this->actingAs($this->editor())
            ->post(self::RUTA, $this->datos($this->archivoReal($nombre, $contenido)), ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors(['archivo']);

        $this->assertSame(0, FileMedia::query()->count());
    }

    public function test_un_pdf_se_sigue_mostrando_en_linea(): void
    {
        $alta = $this->actingAs($this->editor())
            ->post(self::RUTA, $this->datos($this->archivoReal('informe.pdf', "%PDF-1.4\n%contenido")), ['Accept' => 'application/json'])
            ->assertCreated();

        $descarga = $this->get('/api/v1/transparencia/documentos/'.$alta->json('data.slug').'/archivo')->assertOk();
        $this->assertStringStartsWith('inline', (string) $descarga->headers->get('Content-Disposition'));
    }

    public function test_un_tipo_que_no_es_de_la_lista_sigue_rechazado(): void
    {
        $this->actingAs($this->editor())
            ->post(self::RUTA, $this->datos($this->archivoReal('dato.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>x</script></svg>')), ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors(['archivo']);
    }

    public function test_el_servicio_no_confia_en_el_nombre_y_guarda_como_bin_lo_que_no_es_del_formato(): void
    {
        $archivo = app(FilesMediaServiceInterface::class)
            ->upload($this->archivoReal('falso.json', 'esto no es json'), FileMedia::USO_DOCUMENTO);

        $this->assertStringEndsWith('.bin', $archivo->filename);
    }

    public function test_el_validador_de_contenido_distingue_los_tres_formatos(): void
    {
        $this->assertNull(FormatoAbierto::problema('csv', "a,b\n1,2"));
        $this->assertNull(FormatoAbierto::problema('json', '[1,2,3]'));
        $this->assertNull(FormatoAbierto::problema('xml', '<a><b/></a>'));
        $this->assertNotNull(FormatoAbierto::problema('json', 'no es json'));
        $this->assertNotNull(FormatoAbierto::problema('xml', '<a>'));
        $this->assertNotNull(FormatoAbierto::problema('otro', 'x'));
    }
}
