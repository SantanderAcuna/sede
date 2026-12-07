<?php

declare(strict_types=1);

namespace Tests\Feature\Datos;

use App\Contracts\Services\FilesMediaServiceInterface;
use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\FileMedia;
use App\Services\CargaDeContenidoOficial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\PendingCommand;
use Tests\TestCase;

/**
 * La carga del contenido que la Alcaldía publica en su portal oficial: fotos, logos propios,
 * organigramas de procedimientos y perfiles.
 *
 * Lo que se protege: que cada archivo quede en la mediateca y asignado a su dependencia, que solo se
 * llene lo vacío (lo que cargó la Entidad no se pisa), que correrla dos veces no duplique archivos y
 * que el manifiesto que viaja con el repositorio sea coherente con la estructura sembrada.
 */
final class ContenidoOficialTest extends TestCase
{
    use RefreshDatabase;

    private const DIRECTORIO = 'seeders/data/oficial';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake((string) config('filesystems.default'));
    }

    /** @param  array<string, mixed>  $extra  Atributos adicionales de la dependencia. */
    private function dependencia(string $nombre, array $extra = []): Dependencia
    {
        $entidad = Entidad::query()->first() ?? Entidad::create(['uuid' => (string) Str::uuid(), 'nombre' => 'Alcaldía Distrital de Santa Marta']);

        return Dependencia::create([
            'uuid' => (string) Str::uuid(),
            'entidad_id' => $entidad->id,
            'nombre' => $nombre,
            'nivel_jerarquia' => 1,
            'fecha_publicacion' => now(),
            ...$extra,
        ]);
    }

    /** @return array{imagenes: int, perfiles: int, omitidas: int} */
    private function cargar(): array
    {
        return app(CargaDeContenidoOficial::class)->cargar(database_path(self::DIRECTORIO));
    }

    /** @return array<string, array<string, mixed>> */
    private function manifiesto(): array
    {
        return json_decode((string) file_get_contents(database_path(self::DIRECTORIO.'/oficial.json')), true, 512, JSON_THROW_ON_ERROR)['dependencias'];
    }

    public function test_guarda_foto_logo_organigrama_y_perfil_en_la_mediateca(): void
    {
        $turismo = $this->dependencia('Dirección del Instituto Distrital de Turismo - INDETUR');

        $cuenta = $this->cargar();

        $turismo->refresh();
        $this->assertNotNull($turismo->responsable_foto_uuid);
        $this->assertNotNull($turismo->imagen_uuid);
        $this->assertNotNull($turismo->organigrama_uuid);
        $this->assertSame(3, $cuenta['imagenes']);
        $this->assertSame('image/jpeg', FileMedia::query()->where('uuid', $turismo->responsable_foto_uuid)->value('mime_type'));
        $this->assertSame('image/png', FileMedia::query()->where('uuid', $turismo->organigrama_uuid)->value('mime_type'));
        $this->assertSame(FileMedia::USO_IMAGEN, FileMedia::query()->where('uuid', $turismo->imagen_uuid)->value('uso'));
    }

    public function test_completa_el_perfil_del_responsable_con_formacion_y_experiencia(): void
    {
        $gobierno = $this->dependencia('Secretaría de Gobierno');

        $cuenta = $this->cargar();

        $perfil = $gobierno->refresh()->perfilDelResponsable();
        $this->assertSame(1, $cuenta['perfiles']);
        $this->assertStringStartsWith('Abogada egresada de la Universidad Sergio Arboleda', $perfil['formacion'][0]);
        $this->assertCount(2, $perfil['experiencia']);
    }

    public function test_el_alcalde_queda_con_su_foto_y_su_resena(): void
    {
        $despacho = $this->dependencia('Despacho del Alcalde', [
            'responsable_nombre' => 'Carlos Pinedo Cuello',
            'responsable_cargo' => 'Alcalde Distrital',
        ]);

        $this->cargar();

        $despacho->refresh();
        $this->assertNotNull($despacho->responsable_foto_uuid);
        $this->assertStringStartsWith('Soy un samario', $despacho->perfilDelResponsable()['resumen'][0]);
    }

    public function test_correrla_dos_veces_no_duplica_archivos(): void
    {
        $this->dependencia('Secretaría de Cultura');

        $this->cargar();
        $archivos = FileMedia::query()->count();
        $segunda = $this->cargar();

        $this->assertSame($archivos, FileMedia::query()->count());
        $this->assertSame(0, $segunda['imagenes']);
        $this->assertSame(0, $segunda['perfiles']);
    }

    public function test_no_pisa_lo_que_la_entidad_ya_cargo(): void
    {
        $propio = app(FilesMediaServiceInterface::class)->upload(UploadedFile::fake()->image('propia.png', 50, 50), FileMedia::USO_IMAGEN);
        $cultura = $this->dependencia('Secretaría de Cultura', [
            'responsable_foto_uuid' => $propio->uuid,
            'responsable_perfil' => ['formacion' => ['Texto propio de la Entidad.']],
        ]);

        $this->cargar();

        $cultura->refresh();
        $this->assertSame($propio->uuid, $cultura->responsable_foto_uuid);
        $this->assertSame(['Texto propio de la Entidad.'], $cultura->perfilDelResponsable()['formacion']);
        $this->assertNotNull($cultura->organigrama_uuid, 'Lo que seguía vacío sí se llena.');
    }

    public function test_una_dependencia_del_manifiesto_que_no_existe_se_cuenta_como_omitida(): void
    {
        $cuenta = $this->cargar();

        $this->assertSame(0, $cuenta['imagenes']);
        $this->assertSame(count($this->manifiesto()), $cuenta['omitidas']);
    }

    public function test_no_toca_una_dependencia_retirada(): void
    {
        $retirada = $this->dependencia('Secretaría de Cultura', ['retirado_en' => now(), 'motivo_retiro' => 'Reestructuración']);

        $this->cargar();

        $this->assertNull($retirada->refresh()->organigrama_uuid);
    }

    public function test_el_manifiesto_es_coherente_con_la_estructura_sembrada_y_con_sus_archivos(): void
    {
        $estructura = json_decode((string) file_get_contents(database_path('seeders/data/estructura_organizacional.json')), true, 512, JSON_THROW_ON_ERROR);
        $nombres = array_column($estructura['dependencias'], 'nombre');
        foreach ($estructura['entidades_adscritas'] as $adscrita) {
            $nombres[] = $adscrita['dependencia']['nombre'];
        }

        foreach ($this->manifiesto() as $nombre => $contenido) {
            $this->assertContains($nombre, $nombres, "«{$nombre}» no está en la estructura sembrada.");
            foreach (['foto', 'logo', 'organigrama'] as $clave) {
                if (! isset($contenido[$clave])) {
                    continue;
                }
                $ruta = database_path(self::DIRECTORIO.'/'.$contenido[$clave]);
                $this->assertFileExists($ruta);
                $this->assertMatchesRegularExpression('/\.(jpg|png|webp)$/', $ruta, 'La mediateca no admite SVG (H-13).');
                $this->assertLessThanOrEqual(5 * 1024 * 1024, filesize($ruta), "{$contenido[$clave]} supera los 5 MB del panel.");
                $this->assertNotFalse(getimagesize($ruta), "{$contenido[$clave]} no es una imagen válida.");
            }
        }
    }

    public function test_el_comando_carga_el_contenido_e_informa(): void
    {
        $this->dependencia('Secretaría de Gobierno');

        $orden = $this->artisan('dependencias:cargar-contenido-oficial');
        $this->assertInstanceOf(PendingCommand::class, $orden);

        $orden->expectsOutputToContain('Imágenes guardadas: 2.')->assertSuccessful();
    }
}
