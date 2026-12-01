<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Mail\AcuseReciboPqrsd;
use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\PqrsdSolicitud;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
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
            'dependencia que no existe' => ['dependencia', 'Dependencia Fantasma'],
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

    public function test_acepta_una_dependencia_publicada_por_su_nombre(): void
    {
        Mail::fake();
        $entidad = Entidad::factory()->create();
        $dependencia = Dependencia::create(['entidad_id' => $entidad->id, 'nombre' => 'Secretaría de Hacienda', 'orden' => 1, 'nivel_jerarquia' => 1]);
        $cuerpo = $this->cuerpoPersonal() + ['dependencia' => 'Secretaría de Hacienda'];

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
        $disco->shouldReceive('putFile')->andReturn(false);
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
}
