<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Contracts\Repositories\PqrsdRepositoryInterface;
use App\Enums\EstadoPqrsd;
use App\Http\Resources\PqrsdRadicacionResource;
use App\Mail\AcuseReciboPqrsd;
use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\PqrsdSolicitud;
use Closure;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * La radicación pública de PQRSD (matriz filas 252-255 y 270) y su seguimiento en línea.
 *
 * Es una escritura abierta a internet: sin sesión, con límite propio por IP, con una trampa
 * (honeypot) contra el correo basura y con adjuntos que van a un disco privado. El seguimiento
 * entrega sólo estado y fechas: ninguna prueba de aquí admite que un dato personal salga de la API.
 */
final class PqrsdTest extends TestCase
{
    use RefreshDatabase;

    private const RUTA = '/api/v1/pqrsd';

    private const RUTA_SEGUIMIENTO = '/api/v1/pqrsd/seguimiento/';

    /** Forma del código de seguimiento: cuatro grupos de cinco, sin caracteres que se confundan. */
    private const FORMA_DEL_CODIGO = '/^[A-HJ-NP-Z2-9]{5}(-[A-HJ-NP-Z2-9]{5}){3}$/';

    /** Claves que jamás pueden aparecer en una lectura pública. */
    private const CLAVES_PERSONALES = [
        'nombre_razon_social', 'razon_social', 'primer_nombre', 'primer_apellido', 'numero_documento',
        'tipo_documento', 'correo', 'telefono', 'direccion', 'barrio_vereda', 'municipio', 'objeto',
        'descripcion', 'ip_origen',
    ];

    /** @return array<string, mixed> */
    private function cuerpoPersonal(): array
    {
        return [
            'modalidad' => 'personal',
            'tipo_solicitud' => 'peticion',
            'descripcion' => 'Solicito copia del acto administrativo de la licencia.',
            'tipo_persona' => 'natural',
            'primer_nombre' => 'Ana',
            'segundo_nombre' => 'María',
            'primer_apellido' => 'Pérez',
            'segundo_apellido' => 'Gómez',
            'tipo_documento' => 'cedula_ciudadania',
            'numero_documento' => '1234567890',
            'correo' => 'ana@example.org',
            'confirmacion_correo' => 'ana@example.org',
            'telefono' => '3001234567',
            'direccion' => 'Calle 1 # 2-3',
            'barrio_vereda' => 'El Rodadero',
            'municipio' => 'Santa Marta',
            'pais' => 'Colombia',
            'canal_respuesta' => 'correo',
            'autorizacion' => true,
        ];
    }

    /** @return array<string, mixed> */
    private function cuerpoAnonimo(): array
    {
        return [
            'modalidad' => 'anonima',
            'tipo_solicitud' => 'denuncia',
            'descripcion' => 'Hay un vertimiento ilegal junto al río Manzanares.',
            'autorizacion' => true,
        ];
    }

    public function test_radica_una_peticion_personal_y_devuelve_radicado_y_codigo(): void
    {
        Mail::fake();

        $respuesta = $this->postJson(self::RUTA, $this->cuerpoPersonal());

        $anio = (string) now()->year;
        $respuesta->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.radicado', "{$anio}-000001")
            ->assertJsonPath('data.tipo', 'peticion')
            ->assertJsonPath('data.estado', 'radicada')
            ->assertJsonPath('data.acuse.enviado_por_correo', true);
        $this->assertMatchesRegularExpression(self::FORMA_DEL_CODIGO, (string) $respuesta->json('data.codigo_seguimiento'));

        $fila = PqrsdSolicitud::query()->firstOrFail();
        $this->assertSame('Ana María Pérez Gómez', $fila->nombre_razon_social);
        $this->assertSame('1234567890', $fila->numero_documento);
        $this->assertSame('El Rodadero', $fila->barrio_vereda);
        $this->assertFalse($fila->es_anonima);
        $this->assertNotNull($fila->ip_origen);
        $this->assertNotNull($fila->aceptacion_condiciones_en);
        $this->assertDatabaseHas('pqrsd.evento', ['solicitud_id' => $fila->id, 'estado' => 'radicada']);
        $this->assertDatabaseHas('pqrsd.acuse_recibo', ['solicitud_id' => $fila->id, 'enviado_por_correo' => true]);
    }

    public function test_el_acuse_por_correo_se_encola_cuando_hay_correo(): void
    {
        Mail::fake();

        $this->postJson(self::RUTA, $this->cuerpoPersonal())->assertCreated();

        Mail::assertQueued(AcuseReciboPqrsd::class, fn (AcuseReciboPqrsd $acuse): bool => $acuse->hasTo('ana@example.org'));
    }

    public function test_sin_correo_no_se_envia_acuse_pero_si_se_registra_en_pantalla(): void
    {
        Mail::fake();
        $cuerpo = $this->cuerpoPersonal();
        unset($cuerpo['correo'], $cuerpo['confirmacion_correo']);
        $cuerpo['canal_respuesta'] = 'fisico';

        $this->postJson(self::RUTA, $cuerpo)
            ->assertCreated()
            ->assertJsonPath('data.acuse.enviado_por_correo', false);

        Mail::assertNothingQueued();
        $this->assertDatabaseHas('pqrsd.acuse_recibo', ['enviado_por_correo' => false]);
    }

    public function test_radica_de_forma_anonima_sin_guardar_datos_de_identidad(): void
    {
        Mail::fake();
        // Aunque el cliente mande identidad, una solicitud anónima no la conserva.
        $cuerpo = $this->cuerpoAnonimo() + ['primer_nombre' => 'Intruso', 'correo' => 'intruso@example.org'];

        $this->postJson(self::RUTA, $cuerpo)->assertCreated()->assertJsonPath('data.tipo', 'denuncia');

        $fila = PqrsdSolicitud::query()->firstOrFail();
        $this->assertTrue($fila->es_anonima);
        $this->assertNull($fila->nombre_razon_social);
        $this->assertNull($fila->correo);
        $this->assertNull($fila->canal_respuesta);
        // «Anónima significa anónima»: ni siquiera la IP se conserva.
        $this->assertNull($fila->ip_origen);
        Mail::assertNothingQueued();
    }

    public function test_una_persona_juridica_se_guarda_con_su_razon_social(): void
    {
        Mail::fake();
        $cuerpo = $this->cuerpoPersonal();
        $cuerpo['tipo_persona'] = 'juridica';
        $cuerpo['razon_social'] = 'Hotelera del Caribe S.A.S.';
        $cuerpo['tipo_documento'] = 'nit';
        unset($cuerpo['primer_nombre'], $cuerpo['segundo_nombre'], $cuerpo['primer_apellido'], $cuerpo['segundo_apellido']);

        $this->postJson(self::RUTA, $cuerpo)->assertCreated();

        $this->assertSame('Hotelera del Caribe S.A.S.', PqrsdSolicitud::query()->firstOrFail()->nombre_razon_social);
    }

    public function test_el_pais_por_defecto_es_colombia(): void
    {
        Mail::fake();
        $cuerpo = $this->cuerpoPersonal();
        unset($cuerpo['pais']);

        $this->postJson(self::RUTA, $cuerpo)->assertCreated();

        $this->assertSame('Colombia', PqrsdSolicitud::query()->firstOrFail()->pais);
    }

    /**
     * La matriz ITA (fila 261) nombra «Solicitud de Información» entre las opciones que el
     * formulario debe ofrecer; sin ella, quien pide acceso a información pública tendría que
     * disfrazar su solicitud de petición general.
     */
    public function test_radica_una_solicitud_de_informacion(): void
    {
        Mail::fake();
        $cuerpo = $this->cuerpoPersonal();
        $cuerpo['tipo_solicitud'] = 'solicitud_informacion';

        $this->postJson(self::RUTA, $cuerpo)
            ->assertCreated()
            ->assertJsonPath('data.tipo', 'solicitud_informacion');

        $this->assertSame('solicitud_informacion', PqrsdSolicitud::query()->firstOrFail()->tipo->value);
    }

    public function test_el_honeypot_lleno_es_422_y_no_guarda_nada(): void
    {
        Mail::fake();

        $respuesta = $this->postJson(self::RUTA, $this->cuerpoPersonal() + ['sitio_web' => 'https://spam.example']);
        $respuesta->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonMissingValidationErrors(['sitio_web'])
            ->assertJsonPath('errors', null);
        $this->assertStringNotContainsString('sitio_web', (string) $respuesta->getContent());

        $this->assertSame(0, PqrsdSolicitud::query()->count());
        $this->assertSame(0, DB::table('pqrsd.evento')->count());
        Mail::assertNothingQueued();
    }

    public function test_el_honeypot_vacio_no_estorba(): void
    {
        Mail::fake();

        $this->postJson(self::RUTA, $this->cuerpoPersonal() + ['sitio_web' => ''])->assertCreated();
    }

    /** @return array<string, array{0: string, 1: mixed}> */
    public static function camposInvalidos(): array
    {
        return [
            'tipo de solicitud desconocido' => ['tipo_solicitud', 'chisme'],
            'modalidad desconocida' => ['modalidad', 'secreta'],
            'descripcion demasiado corta' => ['descripcion', 'corta'],
            'descripcion de mas de 2000 caracteres' => ['descripcion', str_repeat('a', 2001)],
            'correo mal formado' => ['correo', 'esto-no-es-un-correo'],
            'confirmacion de correo distinta' => ['confirmacion_correo', 'otro@example.org'],
            'tipo de documento desconocido' => ['tipo_documento', 'libreta'],
            'numero de documento con simbolos' => ['numero_documento', '12<script>'],
            'canal de respuesta desconocido' => ['canal_respuesta', 'paloma'],
            'sin autorizacion' => ['autorizacion', false],
            'barrio demasiado largo' => ['barrio_vereda', str_repeat('a', 161)],
            'pais demasiado largo' => ['pais', str_repeat('a', 81)],
            'dependencia que no existe' => ['dependencia_uuid', '01900000-0000-7000-8000-000000000000'],
        ];
    }

    #[DataProvider('camposInvalidos')]
    public function test_un_campo_invalido_es_422_y_no_guarda(string $campo, mixed $valor): void
    {
        Mail::fake();
        $cuerpo = $this->cuerpoPersonal();
        $cuerpo[$campo] = $valor;

        $this->postJson(self::RUTA, $cuerpo)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$campo]);

        $this->assertSame(0, PqrsdSolicitud::query()->count());
    }

    public function test_sin_tipo_ni_descripcion_es_422(): void
    {
        $this->postJson(self::RUTA, ['modalidad' => 'anonima', 'autorizacion' => true])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['tipo_solicitud', 'descripcion']);
    }

    public function test_una_persona_natural_necesita_nombre_y_apellido(): void
    {
        $cuerpo = $this->cuerpoPersonal();
        unset($cuerpo['primer_nombre'], $cuerpo['primer_apellido']);

        $this->postJson(self::RUTA, $cuerpo)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['primer_nombre', 'primer_apellido']);
    }

    public function test_si_el_canal_es_correo_el_correo_es_obligatorio(): void
    {
        $cuerpo = $this->cuerpoPersonal();
        unset($cuerpo['correo'], $cuerpo['confirmacion_correo']);

        $this->postJson(self::RUTA, $cuerpo)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['correo']);
    }

    public function test_no_acepta_dependencias_de_una_entidad_adscrita(): void
    {
        // Las adscritas son otras personas jurídicas, con su propio canal de peticiones.
        $alcaldia = Entidad::query()->raiz()->first() ?? Entidad::create(['nombre' => 'Alcaldía']);
        $adscrita = Entidad::create(['nombre' => 'Instituto adscrito', 'entidad_padre_id' => $alcaldia->id]);
        $ajena = Dependencia::create(['entidad_id' => $adscrita->id, 'nombre' => 'INSTITUTO', 'orden' => 1, 'nivel_jerarquia' => 1]);

        $this->postJson('/api/v1/pqrsd', $this->cuerpoPersonal() + ['dependencia_uuid' => $ajena->refresh()->uuid])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['dependencia_uuid']);
    }

    public function test_asigna_la_dependencia_elegida_aunque_otra_se_llame_igual(): void
    {
        Mail::fake();
        $entidad = Entidad::factory()->create();
        $padre = Dependencia::create(['entidad_id' => $entidad->id, 'nombre' => 'Secretaría de Salud de prueba', 'orden' => 1, 'nivel_jerarquia' => 1]);
        // Dos oficinas con el mismo nombre: la petición debe ir a la elegida, no a la primera.
        Dependencia::create(['entidad_id' => $entidad->id, 'nombre' => 'Oficina de Apoyo', 'orden' => 1, 'nivel_jerarquia' => 1]);
        $dependencia = Dependencia::create(['entidad_id' => $entidad->id, 'nombre' => 'Oficina de Apoyo', 'dependencia_padre_id' => $padre->id, 'orden' => 1, 'nivel_jerarquia' => 2]);
        $cuerpo = $this->cuerpoPersonal() + ['dependencia_uuid' => $dependencia->refresh()->uuid];

        $this->postJson(self::RUTA, $cuerpo)->assertCreated();

        $this->assertSame($dependencia->id, PqrsdSolicitud::query()->firstOrFail()->dependencia_id);
    }

    public function test_guarda_los_adjuntos_en_un_disco_privado_y_cuenta_cuantos(): void
    {
        Mail::fake();
        Storage::fake('local');
        $cuerpo = $this->cuerpoPersonal() + [
            'anexos' => [
                UploadedFile::fake()->create('soporte.pdf', 200, 'application/pdf'),
                UploadedFile::fake()->image('foto.png'),
            ],
        ];

        $this->post(self::RUTA, $cuerpo, ['Accept' => 'application/json'])->assertCreated();

        $fila = PqrsdSolicitud::query()->firstOrFail();
        $this->assertSame(2, $fila->anexos_count);
        $anexos = DB::table('pqrsd.anexo')->where('solicitud_id', $fila->id)->get();
        $this->assertCount(2, $anexos);
        foreach ($anexos as $anexo) {
            Storage::disk('local')->assertExists($anexo->ruta);
            $this->assertStringStartsWith('pqrsd/', $anexo->ruta);
        }
        // El nombre original sólo se anota; en el disco el archivo lleva un nombre al azar.
        $this->assertEqualsCanonicalizing(['soporte.pdf', 'foto.png'], $anexos->pluck('nombre_original')->all());
    }

    public function test_un_adjunto_mas_grande_que_el_limite_fisico_del_servidor_es_422(): void
    {
        Storage::fake('local');
        $cuerpo = $this->cuerpoPersonal() + [
            'anexos' => [UploadedFile::fake()->create('enorme.pdf', PqrsdSolicitud::ANEXO_MAXIMO_KB + 1, 'application/pdf')],
        ];

        $this->post(self::RUTA, $cuerpo, ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['anexos.0']);

        $this->assertSame(0, PqrsdSolicitud::query()->count());
    }

    /** RN-B1-010: el formulario no restringe formatos ni cantidad; sólo cae el límite físico del servidor. */
    public function test_acepta_cualquier_formato_y_mas_de_cinco_adjuntos(): void
    {
        Mail::fake();
        Storage::fake('local');
        $archivos = [
            UploadedFile::fake()->create('foto.heic', 10, 'image/heic'),
            UploadedFile::fake()->create('todo.zip', 10, 'application/zip'),
            UploadedFile::fake()->create('programa.exe', 10, 'application/x-msdownload'),
        ];
        for ($i = 0; $i < 4; $i++) {
            $archivos[] = UploadedFile::fake()->create("doc{$i}.pdf", 10, 'application/pdf');
        }

        $this->post(self::RUTA, $this->cuerpoPersonal() + ['anexos' => $archivos], ['Accept' => 'application/json'])
            ->assertCreated();

        $this->assertSame(7, PqrsdSolicitud::query()->firstOrFail()->anexos_count);
    }

    public function test_la_ruta_del_adjunto_lleva_el_uuid_de_la_solicitud_y_no_dobles_barras(): void
    {
        Mail::fake();
        Storage::fake('local');
        $cuerpo = $this->cuerpoPersonal() + ['anexos' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]];

        $this->post(self::RUTA, $cuerpo, ['Accept' => 'application/json'])->assertCreated();

        $solicitud = PqrsdSolicitud::query()->firstOrFail();
        $ruta = (string) DB::table('pqrsd.anexo')->value('ruta');
        $this->assertNotEmpty($solicitud->uuid);
        $this->assertStringContainsString($solicitud->uuid, $ruta);
        $this->assertStringNotContainsString('//', $ruta);
    }

    public function test_un_nombre_de_adjunto_de_300_caracteres_no_da_500_y_se_guarda_recortado(): void
    {
        Mail::fake();
        Storage::fake('local');
        $nombre = str_repeat('a', 296).'.pdf';
        $cuerpo = $this->cuerpoPersonal() + ['anexos' => [UploadedFile::fake()->create($nombre, 10, 'application/pdf')]];

        $this->post(self::RUTA, $cuerpo, ['Accept' => 'application/json'])->assertCreated();

        $guardado = (string) DB::table('pqrsd.anexo')->value('nombre_original');
        $this->assertLessThanOrEqual(255, mb_strlen($guardado));
        $this->assertStringEndsWith('.pdf', $guardado);
    }

    public function test_si_el_disco_no_guarda_el_adjunto_no_queda_solicitud(): void
    {
        Mail::fake();
        $disco = \Mockery::mock(Filesystem::class);
        $disco->shouldReceive('putFileAs')->andReturn(false);
        $disco->shouldReceive('delete')->andReturn(true);
        Storage::shouldReceive('disk')->with(PqrsdSolicitud::ANEXO_DISCO)->andReturn($disco);
        $cuerpo = $this->cuerpoPersonal() + ['anexos' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]];

        $this->post(self::RUTA, $cuerpo, ['Accept' => 'application/json'])->assertStatus(500);

        $this->assertSame(0, PqrsdSolicitud::query()->count());
        $this->assertSame(0, DB::table('pqrsd.evento')->count());
    }

    public function test_el_consecutivo_sube_dentro_del_anio_y_reinicia_en_otro(): void
    {
        Mail::fake();
        $anio = (string) now()->year;

        $this->postJson(self::RUTA, $this->cuerpoPersonal())->assertJsonPath('data.radicado', "{$anio}-000001");
        $this->postJson(self::RUTA, $this->cuerpoPersonal())->assertJsonPath('data.radicado', "{$anio}-000002");

        // Un contador de otro año no interfiere: cada año cuenta desde uno.
        DB::table('pqrsd.radicado_contador')->updateOrInsert(['anio' => 2020], ['ultimo' => 41]);
        $this->travelTo(now()->setYear(2020)->setMonth(6));
        $this->postJson(self::RUTA, $this->cuerpoPersonal())->assertJsonPath('data.radicado', '2020-000042');
    }

    public function test_dos_radicados_nunca_comparten_codigo_de_seguimiento(): void
    {
        Mail::fake();

        $primero = $this->postJson(self::RUTA, $this->cuerpoPersonal())->json('data.codigo_seguimiento');
        $segundo = $this->postJson(self::RUTA, $this->cuerpoPersonal())->json('data.codigo_seguimiento');

        $this->assertNotSame($primero, $segundo);
    }

    public function test_tiene_su_propio_limite_por_ip(): void
    {
        Mail::fake();
        config(['pqrsd.radicacion_por_minuto' => 2]);

        $this->postJson(self::RUTA, $this->cuerpoPersonal())->assertCreated();
        $this->postJson(self::RUTA, $this->cuerpoPersonal())->assertCreated();
        $this->postJson(self::RUTA, $this->cuerpoPersonal())->assertStatus(429);
    }

    public function test_el_seguimiento_devuelve_solo_estado_y_fechas(): void
    {
        Mail::fake();
        $codigo = (string) $this->postJson(self::RUTA, $this->cuerpoPersonal())->json('data.codigo_seguimiento');

        $respuesta = $this->getJson(self::RUTA_SEGUIMIENTO.$codigo)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.radicado', now()->year.'-000001')
            ->assertJsonPath('data.tipo', 'peticion')
            ->assertJsonPath('data.estado', 'radicada')
            ->assertJsonCount(1, 'data.eventos')
            ->assertJsonPath('data.eventos.0.estado', 'radicada');

        $datos = (array) $respuesta->json('data');
        $this->assertEqualsCanonicalizing(['radicado', 'tipo', 'estado', 'fecha_radicacion', 'eventos'], array_keys($datos));
        $this->assertEqualsCanonicalizing(['estado', 'fecha'], array_keys((array) $datos['eventos'][0]));
        $crudo = (string) $respuesta->getContent();
        foreach (self::CLAVES_PERSONALES as $clave) {
            $this->assertArrayNotHasKey($clave, $datos);
        }
        $this->assertStringNotContainsString('ana@example.org', $crudo);
        $this->assertStringNotContainsString('1234567890', $crudo);
        $this->assertStringNotContainsString('Pérez', $crudo);
    }

    public function test_el_seguimiento_acepta_el_codigo_en_minusculas_y_sin_guiones(): void
    {
        Mail::fake();
        $codigo = (string) $this->postJson(self::RUTA, $this->cuerpoPersonal())->json('data.codigo_seguimiento');

        $this->getJson(self::RUTA_SEGUIMIENTO.strtolower(str_replace('-', '', $codigo)))->assertOk();
    }

    public function test_un_codigo_desconocido_o_mal_formado_da_la_misma_respuesta_404(): void
    {
        $desconocido = $this->getJson(self::RUTA_SEGUIMIENTO.'AAAAA-AAAAA-AAAAA-AAAAA');
        $malFormado = $this->getJson(self::RUTA_SEGUIMIENTO.'x');

        $desconocido->assertNotFound()->assertJsonPath('success', false)->assertJsonPath('data', null);
        $malFormado->assertNotFound();
        $this->assertSame($desconocido->getContent(), $malFormado->getContent());
    }

    public function test_el_seguimiento_tiene_su_propio_limite_por_ip(): void
    {
        config(['pqrsd.seguimiento_por_minuto' => 2]);

        $this->getJson(self::RUTA_SEGUIMIENTO.'AAAAA-AAAAA-AAAAA-AAAAA')->assertNotFound();
        $this->getJson(self::RUTA_SEGUIMIENTO.'AAAAA-AAAAA-AAAAA-AAAAA')->assertNotFound();
        $this->getJson(self::RUTA_SEGUIMIENTO.'AAAAA-AAAAA-AAAAA-AAAAA')->assertStatus(429);
    }

    /**
     * Sustituye el repositorio por uno que delega en el real salvo en el método indicado, donde
     * corre `$gancho` antes: así se provoca un fallo de base de datos en un punto exacto de la
     * radicación sin tocar el código de producción.
     *
     * @param  Closure  $gancho  Recibe los argumentos de la llamada y corre antes de delegar; si lanza, la llamada falla.
     */
    private function repositorioCon(string $metodo, Closure $gancho): void
    {
        $real = $this->app->make(PqrsdRepositoryInterface::class);
        $this->app->instance(PqrsdRepositoryInterface::class, new class($real, $metodo, $gancho) implements PqrsdRepositoryInterface
        {
            public function __construct(
                private readonly PqrsdRepositoryInterface $real,
                private readonly string $metodo,
                private readonly Closure $gancho,
            ) {}

            private function antes(string $metodo, mixed ...$argumentos): void
            {
                if ($metodo === $this->metodo) {
                    ($this->gancho)(...$argumentos);
                }
            }

            public function reservarConsecutivo(int $anio): int
            {
                $this->antes(__FUNCTION__, $anio);

                return $this->real->reservarConsecutivo($anio);
            }

            public function crear(array $atributos): PqrsdSolicitud
            {
                $this->antes(__FUNCTION__, $atributos);

                return $this->real->crear($atributos);
            }

            public function registrarEvento(PqrsdSolicitud $solicitud, EstadoPqrsd $estado): void
            {
                $this->antes(__FUNCTION__, $solicitud, $estado);
                $this->real->registrarEvento($solicitud, $estado);
            }

            public function registrarAnexo(PqrsdSolicitud $solicitud, string $nombreOriginal, string $ruta, string $mime, int $tamanoBytes): void
            {
                $this->antes(__FUNCTION__, $solicitud, $nombreOriginal, $ruta, $mime, $tamanoBytes);
                $this->real->registrarAnexo($solicitud, $nombreOriginal, $ruta, $mime, $tamanoBytes);
            }

            public function registrarAcuse(PqrsdSolicitud $solicitud, bool $porCorreo): void
            {
                $this->antes(__FUNCTION__, $solicitud, $porCorreo);
                $this->real->registrarAcuse($solicitud, $porCorreo);
            }

            public function buscarPorCodigo(string $codigo): ?PqrsdSolicitud
            {
                return $this->real->buscarPorCodigo($codigo);
            }

            public function buscarIdDeDependencia(string $nombre): ?int
            {
                return $this->real->buscarIdDeDependencia($nombre);
            }
        });
    }

    /**
     * Si la cola de correo falla y también falla anotar que el acuse no salió por correo, la
     * solicitud ya está guardada: el ciudadano debe recibir su radicado y no un error, porque si
     * reintenta crearía una solicitud duplicada que no podría seguir.
     */
    public function test_si_falla_la_cola_y_su_respaldo_igual_devuelve_el_radicado(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('cola caída'));
        $this->repositorioCon('registrarAcuse', function (PqrsdSolicitud $solicitud, bool $porCorreo): void {
            if ($porCorreo === false) {
                throw new RuntimeException('base caída');
            }
        });

        $this->postJson(self::RUTA, $this->cuerpoPersonal())->assertCreated()->assertJsonStructure(['data' => ['radicado', 'codigo_seguimiento']]);

        $this->assertSame(1, PqrsdSolicitud::query()->count());
    }

    /**
     * Si falla el registro del adjunto en la base, el archivo ya escrito —que puede tener datos
     * personales— no puede quedar huérfano en el disco.
     */
    public function test_si_falla_registrar_el_adjunto_no_queda_el_archivo_en_disco(): void
    {
        Mail::fake();
        Storage::fake('local');
        $this->repositorioCon('registrarAnexo', function (): void {
            throw new RuntimeException('base caída');
        });
        $cuerpo = $this->cuerpoPersonal() + ['anexos' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]];

        $this->post(self::RUTA, $cuerpo, ['Accept' => 'application/json'])->assertStatus(500);

        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(0, PqrsdSolicitud::query()->count());
    }

    /**
     * El contador del año se bloquea al reservar el consecutivo y no se suelta hasta el commit.
     * Los adjuntos se escriben antes de reservarlo: una subida lenta no hace esperar a las demás
     * radicaciones del año.
     */
    public function test_los_adjuntos_se_escriben_antes_de_reservar_el_consecutivo(): void
    {
        Mail::fake();
        Storage::fake('local');
        $archivosAlReservar = -1;
        $this->repositorioCon('reservarConsecutivo', function () use (&$archivosAlReservar): void {
            $archivosAlReservar = count(Storage::disk('local')->allFiles());
        });
        $cuerpo = $this->cuerpoPersonal() + ['anexos' => [
            UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->create('b.pdf', 10, 'application/pdf'),
        ]];

        $this->post(self::RUTA, $cuerpo, ['Accept' => 'application/json'])->assertCreated();

        $this->assertSame(2, $archivosAlReservar);
    }

    /**
     * Un valor de configuración vacío llega como 0. Laravel deja pasar la primera petición y
     * contesta 429 a todas las demás, así que el endpoint quedaría cerrado sin decir por qué. Con
     * un valor no positivo se usa el límite por omisión (5 radicaciones y 20 consultas por minuto).
     */
    public function test_un_limite_configurado_en_cero_no_bloquea_la_radicacion(): void
    {
        Mail::fake();
        config(['pqrsd.radicacion_por_minuto' => 0, 'pqrsd.seguimiento_por_minuto' => 0]);

        $this->postJson(self::RUTA, $this->cuerpoPersonal())->assertCreated();
        $codigo = $this->postJson(self::RUTA, $this->cuerpoPersonal())->assertCreated()->json('data.codigo_seguimiento');
        $this->getJson("/api/v1/pqrsd/seguimiento/{$codigo}")->assertOk();
        $this->getJson("/api/v1/pqrsd/seguimiento/{$codigo}")->assertOk();
    }

    /** Las actuaciones del seguimiento salen en orden cronológico, no en orden de inserción. */
    public function test_el_seguimiento_ordena_las_actuaciones_por_fecha(): void
    {
        Mail::fake();
        $codigo = $this->postJson(self::RUTA, $this->cuerpoPersonal())->json('data.codigo_seguimiento');
        $solicitud = PqrsdSolicitud::query()->firstOrFail();
        // Insertada después, pero con fecha anterior a la radicación.
        DB::table('pqrsd.evento')->insert([
            'solicitud_id' => $solicitud->id, 'estado' => EstadoPqrsd::EN_TRAMITE->value,
            'created_at' => Carbon::now()->subDay(), 'updated_at' => Carbon::now()->subDay(),
        ]);

        $eventos = $this->getJson("/api/v1/pqrsd/seguimiento/{$codigo}")->assertOk()->json('data.eventos');

        $this->assertSame(['en_tramite', 'radicada'], array_column($eventos, 'estado'));
    }

    /**
     * Si un adjunto ya escrito no se puede borrar tras una radicación fallida, queda en el disco un
     * archivo con datos personales sin fila que lo explique: se deja constancia de su ruta.
     */
    public function test_un_adjunto_que_no_se_puede_borrar_deja_constancia_de_su_ruta(): void
    {
        Mail::fake();
        $registro = Log::spy();
        $disco = \Mockery::mock(Filesystem::class);
        $disco->shouldReceive('putFileAs')->andReturn('pqrsd/2026/x/archivo.pdf');
        $disco->shouldReceive('delete')->andReturn(false);
        Storage::shouldReceive('disk')->with(PqrsdSolicitud::ANEXO_DISCO)->andReturn($disco);
        $this->repositorioCon('registrarAnexo', function (): void {
            throw new RuntimeException('base caída');
        });
        $cuerpo = $this->cuerpoPersonal() + ['anexos' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]];

        $this->post(self::RUTA, $cuerpo, ['Accept' => 'application/json'])->assertStatus(500);

        $registro->shouldHaveReceived('error')->withArgs(
            static fn (string $mensaje, array $contexto): bool => $mensaje === 'pqrsd.anexos_huerfanos'
                && $contexto === ['rutas' => ['pqrsd/2026/x/archivo.pdf']],
        )->once();
    }

    /**
     * El contrato declara `acuse.emitido_en` obligatorio. Si la constancia no viniera cargada, la
     * respuesta no puede romperlo con un `null`: el acuse se emite al radicar.
     */
    public function test_la_constancia_siempre_trae_la_fecha_del_acuse(): void
    {
        Mail::fake();
        $this->postJson(self::RUTA, $this->cuerpoPersonal())->assertCreated();
        $solicitud = PqrsdSolicitud::query()->firstOrFail();
        $solicitud->setRelation('acuse', null);

        $datos = (new PqrsdRadicacionResource($solicitud))->toArray(Request::create('/'));

        $this->assertSame($solicitud->created_at->toIso8601String(), $datos['acuse']['emitido_en']);
        $this->assertFalse($datos['acuse']['enviado_por_correo']);
    }
}
