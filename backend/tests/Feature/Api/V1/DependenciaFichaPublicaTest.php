<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Contracts\Services\FilesMediaServiceInterface;
use App\Enums\TipoDependencia;
use App\Models\Contacto;
use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\FileMedia;
use App\Models\TipoContacto;
use Database\Seeders\EntidadSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * La vista individual de una dependencia: `GET /api/v1/dependencias/{uuid}`.
 *
 * El listado público es liviano a propósito (lo usan el formulario de petición, el directorio de
 * servidores y el índice del sitio); la ficha completa —misión, visión, secciones, perfil del
 * responsable, ruta de ancestros, dependencias hijas y contactos— viaja solo cuando se abre una dependencia.
 */
final class DependenciaFichaPublicaTest extends TestCase
{
    use RefreshDatabase;

    private Entidad $entidad;

    protected function setUp(): void
    {
        parent::setUp();

        $this->entidad = Entidad::create(['nombre' => 'Alcaldía Distrital', 'sigla' => 'ADSM']);
    }

    /** @param array<string, mixed> $datos */
    private function dependencia(string $nombre, array $datos = []): Dependencia
    {
        return Dependencia::create(['nombre' => $nombre, 'entidad_id' => $this->entidad->id, 'orden' => 0, ...$datos])->fresh() ?? throw new \LogicException('No se creó.');
    }

    public function test_devuelve_la_ficha_completa_de_una_dependencia(): void
    {
        $salud = $this->dependencia('Secretaría de Salud', [
            'tipo' => TipoDependencia::SECRETARIA,
            'mision' => 'Garantizar la salud pública.',
            'vision' => 'Ser referente.',
            'funciones' => "Formular políticas\nVigilar la salud pública",
            'responsable_nombre' => 'Silvana Correa Padilla',
            'responsable_cargo' => 'Secretaria de Salud',
            'responsable_perfil' => ['formacion' => ['Médica.'], 'experiencia' => ['Sector público.']],
            'secciones' => [['titulo' => 'Programas', 'parrafos' => ['Salud pública.']]],
            'fuente_url' => 'https://www.santamarta.gov.co/secretaria-de-salud-0',
            'correo' => 'saluddistrital@santamarta.gov.co',
        ]);

        $this->getJson("/api/v1/dependencias/{$salud->uuid}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.uuid', $salud->uuid)
            ->assertJsonPath('data.nombre', 'Secretaría de Salud')
            ->assertJsonPath('data.tipo', 'secretaria')
            ->assertJsonPath('data.tipo_etiqueta', 'Secretaría')
            ->assertJsonPath('data.mision', 'Garantizar la salud pública.')
            ->assertJsonPath('data.vision', 'Ser referente.')
            ->assertJsonPath('data.funciones', "Formular políticas\nVigilar la salud pública")
            ->assertJsonPath('data.responsable_perfil.formacion.0', 'Médica.')
            ->assertJsonPath('data.secciones.0.titulo', 'Programas')
            ->assertJsonPath('data.fuente_url', 'https://www.santamarta.gov.co/secretaria-de-salud-0')
            ->assertJsonPath('data.entidad.nombre', 'Alcaldía Distrital')
            ->assertJsonPath('data.entidad.sigla', 'ADSM');
    }

    public function test_el_organigrama_trae_la_descripcion_textual_que_dio_la_entidad(): void
    {
        Storage::fake((string) config('filesystems.default'));
        $imagen = app(FilesMediaServiceInterface::class)->upload(UploadedFile::fake()->image('organigrama.png', 80, 40), FileMedia::USO_IMAGEN);
        $descrita = $this->dependencia('Secretaría Descrita', [
            'organigrama_uuid' => $imagen->uuid,
            'organigrama_descripcion' => 'El despacho coordina tres procesos.',
        ]);
        $muda = $this->dependencia('Secretaría Muda', ['organigrama_uuid' => $imagen->uuid]);

        $this->getJson("/api/v1/dependencias/{$descrita->uuid}")
            ->assertOk()
            ->assertJsonPath('data.organigrama.descripcion', 'El despacho coordina tres procesos.')
            ->assertJsonPath('data.organigrama.alt', 'Organigrama de procedimientos de Secretaría Descrita');

        $this->getJson("/api/v1/dependencias/{$muda->uuid}")
            ->assertOk()
            ->assertJsonPath('data.organigrama.descripcion', null);
    }

    public function test_incluye_la_ruta_de_ancestros_desde_la_raiz(): void
    {
        $despacho = $this->dependencia('Despacho', ['tipo' => TipoDependencia::DESPACHO]);
        $sector = $this->dependencia('Sector Salud', ['tipo' => TipoDependencia::SECTOR, 'dependencia_padre_id' => $despacho->id]);
        $salud = $this->dependencia('Secretaría de Salud', ['tipo' => TipoDependencia::SECRETARIA, 'dependencia_padre_id' => $sector->id]);
        $oficina = $this->dependencia('Oficina de Apoyo a la Gestión', ['tipo' => TipoDependencia::OFICINA, 'dependencia_padre_id' => $salud->id]);

        $respuesta = $this->getJson("/api/v1/dependencias/{$oficina->uuid}")->assertOk();

        $this->assertSame(['Despacho', 'Sector Salud', 'Secretaría de Salud'], array_column($respuesta->json('data.ruta'), 'nombre'));
        $this->assertSame(['despacho', 'sector', 'secretaria'], array_column($respuesta->json('data.ruta'), 'tipo'));
        $this->assertSame($despacho->uuid, $respuesta->json('data.ruta.0.uuid'));
    }

    public function test_una_dependencia_de_primer_nivel_tiene_la_ruta_vacia(): void
    {
        $despacho = $this->dependencia('Despacho');

        $this->getJson("/api/v1/dependencias/{$despacho->uuid}")->assertOk()->assertJsonPath('data.ruta', []);
    }

    public function test_lista_las_dependencias_hijas_activas_en_su_orden(): void
    {
        $salud = $this->dependencia('Secretaría de Salud');
        $this->dependencia('Dirección de Salud Pública', ['dependencia_padre_id' => $salud->id, 'orden' => 2, 'tipo' => TipoDependencia::DIRECCION, 'responsable_nombre' => 'Ana Pérez']);
        $this->dependencia('Oficina de Apoyo a la Gestión', ['dependencia_padre_id' => $salud->id, 'orden' => 1, 'tipo' => TipoDependencia::OFICINA]);
        $this->dependencia('Oficina retirada', ['dependencia_padre_id' => $salud->id, 'orden' => 0, 'retirado_en' => now()]);

        $hijas = $this->getJson("/api/v1/dependencias/{$salud->uuid}")->assertOk()->json('data.hijas');

        $this->assertSame(['Oficina de Apoyo a la Gestión', 'Dirección de Salud Pública'], array_column($hijas, 'nombre'));
        $this->assertSame('Ana Pérez', $hijas[1]['responsable_nombre']);
        $this->assertSame('Dirección', $hijas[1]['tipo_etiqueta']);
    }

    public function test_incluye_los_contactos_de_la_dependencia_con_su_tipo_y_sin_los_retirados(): void
    {
        $salud = $this->dependencia('Secretaría de Salud');
        $telefono = TipoContacto::query()->where('codigo', 'telefono')->firstOrFail();
        $direccion = TipoContacto::query()->where('codigo', 'direccion')->firstOrFail();
        Contacto::create(['tipo_contacto_id' => $telefono->id, 'valor' => '605 420 9600', 'prefijo_pais' => '+57', 'canal' => 'dependencia', 'dependencia_id' => $salud->id]);
        Contacto::create(['tipo_contacto_id' => $direccion->id, 'valor' => 'Calle 14 # 2 - 49', 'canal' => 'dependencia', 'dependencia_id' => $salud->id]);
        Contacto::create(['tipo_contacto_id' => $telefono->id, 'valor' => '000 000 0000', 'canal' => 'dependencia', 'dependencia_id' => $salud->id, 'retirado_en' => now()]);

        $contactos = $this->getJson("/api/v1/dependencias/{$salud->uuid}")->assertOk()->json('data.contactos');

        $this->assertSame(['telefono', 'direccion'], array_column(array_column($contactos, 'tipo'), 'codigo'));
        $this->assertSame('+57', $contactos[0]['prefijo_pais']);
        $this->assertNotContains('000 000 0000', array_column($contactos, 'valor'));
    }

    public function test_una_dependencia_retirada_o_inexistente_responde_404(): void
    {
        $retirada = $this->dependencia('Alcaldía Local 1', ['retirado_en' => now()]);

        $this->getJson("/api/v1/dependencias/{$retirada->uuid}")->assertNotFound()->assertJsonPath('success', false);
        $this->getJson('/api/v1/dependencias/0190a1b2-c3d4-7e5f-8a9b-0c1d2e3f4a5b')->assertNotFound();
    }

    public function test_un_identificador_que_no_es_uuid_responde_404_sin_tocar_la_base(): void
    {
        $this->getJson('/api/v1/dependencias/no-es-un-uuid')->assertNotFound();
    }

    /**
     * La migración de trámites ya siembra las dependencias heredadas del SUIT, así que las pruebas del
     * listado buscan sus filas por nombre en lugar de suponer que son las únicas.
     *
     * @return array<string, mixed>|null
     */
    private function filaPublica(string $nombre): ?array
    {
        $filas = $this->getJson('/api/v1/dependencias?per_page=100')->assertOk()->json('data');
        $this->assertIsArray($filas);

        foreach ($filas as $fila) {
            $this->assertIsArray($fila);
            if (($fila['nombre'] ?? null) === $nombre) {
                return $fila;
            }
        }

        return null;
    }

    public function test_sin_telefono_propio_ofrece_el_conmutador_de_la_alcaldia(): void
    {
        // Decisión D8: las dependencias sin línea propia publican el fijo de la Alcaldía, sin copiarlo en cada fila.
        $this->seed(EntidadSeeder::class);
        $alcaldia = Entidad::query()->raiz()->firstOrFail();
        $salud = $this->dependencia('Secretaría de Salud', ['entidad_id' => $alcaldia->id]);

        $this->getJson("/api/v1/dependencias/{$salud->uuid}")
            ->assertOk()
            ->assertJsonPath('data.telefono_entidad', '(+57) 605 420 9600');
    }

    public function test_el_listado_y_la_entidad_traen_el_telefono_propio(): void
    {
        $this->seed(EntidadSeeder::class);
        $alcaldia = Entidad::query()->raiz()->firstOrFail();
        $salud = $this->dependencia('Secretaría de Salud', ['entidad_id' => $alcaldia->id]);
        $tipo = TipoContacto::query()->where('codigo', 'telefono')->value('id');
        Contacto::create(['tipo_contacto_id' => $tipo, 'valor' => '605 420 9632', 'prefijo_pais' => '+57', 'dependencia_id' => $salud->id]);

        $this->assertSame(['+57 605 420 9632'], $this->filaPublica('Secretaría de Salud')['telefonos'] ?? null);

        $enEntidad = collect((array) $this->getJson('/api/v1/entidad')->json('data.dependencias'));
        $this->assertSame(['+57 605 420 9632'], $enEntidad->firstWhere('nombre', 'Secretaría de Salud')['telefonos'] ?? null);
    }

    public function test_el_listado_publico_es_liviano_y_trae_el_tipo(): void
    {
        $this->dependencia('Secretaría de prueba liviana', [
            'tipo' => TipoDependencia::SECRETARIA,
            'mision' => 'Texto largo de misión.',
            'secciones' => [['titulo' => 'Programas', 'parrafos' => ['x']]],
        ]);

        $fila = $this->filaPublica('Secretaría de prueba liviana');

        $this->assertNotNull($fila);
        $this->assertSame('secretaria', $fila['tipo']);
        $this->assertSame('Secretaría', $fila['tipo_etiqueta']);
        $this->assertArrayNotHasKey('mision', $fila);
        $this->assertArrayNotHasKey('secciones', $fila);
        $this->assertArrayNotHasKey('responsable_perfil', $fila);
    }

    public function test_el_listado_publico_omite_las_retiradas(): void
    {
        $this->dependencia('Oficina activa de prueba');
        $this->dependencia('Oficina retirada de prueba', ['retirado_en' => now()]);

        $this->assertNotNull($this->filaPublica('Oficina activa de prueba'));
        $this->assertNull($this->filaPublica('Oficina retirada de prueba'));
    }
}
