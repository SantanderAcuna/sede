<?php

declare(strict_types=1);

namespace Tests\Feature\Operacion;

use App\Services\Monitoreo\LectorRedis;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\Support\LectorRedisFalso;
use Tests\TestCase;

/**
 * DISP-01, señales internas de Redis (ADR-0009): `monitoreo:redis` vigila lo que la sonda de fuera no ve.
 *
 *  1. las claves `sitio:*` pasan del 10 % de `maxmemory` (umbral de José, estimación sin datos de la Entidad);
 *  2. `evicted_keys` crece (daño real: una sesión del panel o una copia expulsadas);
 *  3. el usuario ACL `sitio` recibe rechazos nuevos en `ACL LOG`.
 *
 * Con token avisa con una incidencia de GitHub asignada al dueño del repositorio, como la sonda de fuera: la
 * etiqueta `alerta-redis` se crea si falta, y si ya hay una incidencia abierta con ella se comenta en vez de abrir
 * otra. El repositorio es público: la incidencia solo dice QUÉ tipo de señal saltó y remite al registro del servidor;
 * las cifras y los mensajes de error se quedan en el registro (decisión de José, 2026-11-29). Sin token, o si GitHub
 * falla, solo deja el error en el registro, y el comando termina con error igual.
 * La API de GitHub nunca se llama de verdad: `Http::fake()` responde como ella.
 */
final class VigilarRedisTest extends TestCase
{
    private const REPOSITORIO = 'dueno-de-prueba/sede';

    private const API = 'https://api.github.com/repos/dueno-de-prueba/sede';

    private LectorRedisFalso $lector;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->lector = new LectorRedisFalso;
        $this->app->instance(LectorRedis::class, $this->lector);
        config([
            'monitoreo.github.token' => 'token-de-prueba',
            'monitoreo.github.repositorio' => self::REPOSITORIO,
        ]);
    }

    private function correr(): int
    {
        return Artisan::call('monitoreo:redis');
    }

    /**
     * Respuestas de GitHub para un repositorio con o sin incidencias abiertas con la etiqueta.
     *
     * @param  list<array<string, mixed>>  $abiertas  Lo que devuelve la lista de incidencias abiertas.
     */
    private function github(array $abiertas = []): void
    {
        Http::fake([
            self::API.'/labels' => Http::response(['name' => 'alerta-redis'], 201),
            self::API.'/issues?*' => Http::response($abiertas, 200),
            self::API.'/issues/*/comments' => Http::response(['id' => 1], 201),
            self::API.'/issues' => Http::response(['number' => 42], 201),
        ]);
    }

    /** La petición que abrió la incidencia, o null si no se abrió ninguna. */
    private function incidenciaCreada(): ?Request
    {
        return Http::recorded(fn (Request $r): bool => $r->method() === 'POST' && $r->url() === self::API.'/issues')
            ->first()[0] ?? null;
    }

    public function test_todo_normal_termina_bien_y_no_llama_a_github(): void
    {
        $this->github();

        $this->assertSame(0, $this->correr());
        Http::assertNothingSent();
        $this->assertStringContainsString('sin novedades', Artisan::output());
    }

    public function test_sitio_por_encima_del_umbral_abre_una_incidencia_asignada_al_dueno(): void
    {
        $this->github();
        $this->lector->bytesSitio = (int) (448 * 1024 * 1024 * 0.11);

        $this->assertSame(1, $this->correr());

        $incidencia = $this->incidenciaCreada();
        $this->assertNotNull($incidencia, 'no se abrió ninguna incidencia');
        $this->assertSame(['alerta-redis'], $incidencia['labels']);
        // El dueño es lo que va antes de la barra: GitHub le avisa porque la incidencia queda asignada a él.
        $this->assertSame(['dueno-de-prueba'], $incidencia['assignees']);
        $this->assertStringContainsString('memoria de las claves sitio:*', $incidencia['body']);
        // Sin cifras: el repositorio es público y la ocupación de Redis es información interna.
        $this->assertStringNotContainsString('MiB', $incidencia['body']);
        $this->assertStringNotContainsString('%', $incidencia['body']);
        $this->assertStringContainsString('registro del servidor', $incidencia['body']);
        $this->assertSame('Bearer token-de-prueba', $incidencia->header('Authorization')[0]);
        $this->assertSame('2022-11-28', $incidencia->header('X-GitHub-Api-Version')[0]);
        // La etiqueta se crea antes, como en `sonda.yml`: la documentación de GitHub no dice que se cree sola.
        Http::assertSent(fn (Request $r): bool => $r->url() === self::API.'/labels' && $r['name'] === 'alerta-redis');
    }

    public function test_si_ya_hay_una_incidencia_abierta_comenta_en_ella_y_no_abre_otra(): void
    {
        $this->github([['number' => 7, 'title' => 'Redis: señales internas']]);
        $this->lector->bytesSitio = (int) (448 * 1024 * 1024 * 0.2);

        $this->assertSame(1, $this->correr());

        $this->assertNull($this->incidenciaCreada(), 'abrió una incidencia nueva habiendo una abierta');
        Http::assertSent(fn (Request $r): bool => $r->method() === 'POST'
            && $r->url() === self::API.'/issues/7/comments'
            && str_contains($r['body'], 'memoria de las claves sitio:*'));
    }

    public function test_un_pr_abierto_con_la_etiqueta_no_cuenta_como_incidencia(): void
    {
        // La lista de incidencias de GitHub también devuelve PR (llevan la clave `pull_request`).
        $this->github([['number' => 3, 'pull_request' => ['url' => 'https://example.test/pr/3']]]);
        $this->lector->bytesSitio = (int) (448 * 1024 * 1024 * 0.2);

        $this->assertSame(1, $this->correr());

        $this->assertNotNull($this->incidenciaCreada());
        Http::assertNotSent(fn (Request $r): bool => str_contains($r->url(), '/issues/3/comments'));
    }

    public function test_justo_en_el_umbral_no_avisa(): void
    {
        $this->github();
        $this->lector->bytesSitio = (int) (448 * 1024 * 1024 * 0.10);

        $this->assertSame(0, $this->correr());
        Http::assertNothingSent();
    }

    public function test_el_umbral_se_lee_de_la_configuracion(): void
    {
        $this->github();
        config(['monitoreo.umbral_sitio' => 0.5]);
        $this->lector->bytesSitio = (int) (448 * 1024 * 1024 * 0.4);

        $this->assertSame(0, $this->correr());
    }

    public function test_sin_tope_de_memoria_no_divide_por_cero_ni_avisa_por_porcentaje(): void
    {
        $this->github();
        $this->lector->maxima = 0;
        $this->lector->bytesSitio = 10_000_000;

        $this->assertSame(0, $this->correr());
    }

    public function test_la_alarma_de_memoria_no_se_repite_en_cada_corrida(): void
    {
        $this->github();
        $this->lector->bytesSitio = (int) (448 * 1024 * 1024 * 0.2);

        $this->assertSame(1, $this->correr());
        $this->assertSame(0, $this->correr(), 'la condición sigue, pero el aviso ya salió: no se repite hasta pasadas 6 h');
        $this->assertCount(1, Http::recorded(fn (Request $r): bool => $r->url() === self::API.'/issues'));
    }

    public function test_la_primera_corrida_solo_toma_la_medida_de_expulsadas(): void
    {
        $this->github();
        $this->lector->expulsadas = 500;

        $this->assertSame(0, $this->correr());
        Http::assertNothingSent();
    }

    public function test_expulsadas_que_crecen_avisan_y_cada_aumento_vuelve_a_avisar(): void
    {
        $this->github();
        $this->correr();
        $this->lector->expulsadas = 3;
        $this->assertSame(1, $this->correr());

        $this->assertSame(0, $this->correr(), 'sin aumento nuevo no hay aviso');

        $this->lector->expulsadas = 4;
        $this->assertSame(1, $this->correr());
        // Dos avisos: `Http::fake` no guarda estado, así que la segunda vez también ve la lista vacía y abre otra.
        $this->assertCount(2, Http::recorded(fn (Request $r): bool => $r->url() === self::API.'/issues'));
    }

    public function test_si_redis_se_reinicia_y_el_contador_baja_no_avisa_y_se_re_toma(): void
    {
        $this->github();
        $this->lector->expulsadas = 50;
        $this->correr();
        $this->lector->expulsadas = 0;

        $this->assertSame(0, $this->correr());

        $this->lector->expulsadas = 1;
        $this->assertSame(1, $this->correr());
    }

    public function test_rechazos_nuevos_del_usuario_sitio_avisan(): void
    {
        $this->github();
        $this->correr();
        $this->lector->rechazos = 2;

        $this->assertSame(1, $this->correr());
        $this->assertSame(0, $this->correr(), 'los mismos rechazos no avisan otra vez');
    }

    public function test_si_el_registro_de_rechazos_se_vacia_no_avisa(): void
    {
        $this->github();
        $this->lector->rechazos = 5;
        $this->correr();
        $this->lector->rechazos = 0;

        $this->assertSame(0, $this->correr());
    }

    public function test_varias_senales_juntas_van_en_un_solo_aviso(): void
    {
        $this->github();
        $this->correr();
        $this->lector->expulsadas = 9;
        $this->lector->rechazos = 3;
        $this->lector->bytesSitio = (int) (448 * 1024 * 1024 * 0.3);

        $this->assertSame(1, $this->correr());
        $this->assertCount(1, Http::recorded(fn (Request $r): bool => $r->url() === self::API.'/issues'));
        $cuerpo = (string) $this->incidenciaCreada()?->offsetGet('body');
        $this->assertStringContainsString('memoria de las claves sitio:*', $cuerpo);
        $this->assertStringContainsString('expulsó claves', $cuerpo);
        $this->assertStringContainsString('rechazos nuevos del usuario ACL', $cuerpo);
        // Las cifras (de cuántas a cuántas claves, cuántos rechazos) solo van al registro.
        $this->assertDoesNotMatchRegularExpression('/\d+ a \d+/', $cuerpo);
    }

    public function test_sin_token_deja_el_error_en_el_registro_y_no_llama_a_github(): void
    {
        $this->github();
        config(['monitoreo.github.token' => '']);
        $this->lector->bytesSitio = (int) (448 * 1024 * 1024 * 0.3);
        $registro = Log::spy();

        $this->assertSame(1, $this->correr());
        Http::assertNothingSent();
        $registro->shouldHaveReceived('error')->atLeast()->twice();
    }

    public function test_si_redis_no_responde_avisa_y_termina_con_error(): void
    {
        $this->github();
        $this->lector->caido = true;

        $this->assertSame(1, $this->correr());
        $cuerpo = (string) $this->incidenciaCreada()?->offsetGet('body');
        $this->assertStringContainsString('No se pudo leer Redis', $cuerpo);
        // El texto de la excepción puede llevar nombres o puertos internos: se queda en el registro.
        $this->assertStringNotContainsString(LectorRedisFalso::MENSAJE_CAIDO, $cuerpo);
    }

    public function test_si_github_falla_el_comando_termina_con_error_y_lo_registra(): void
    {
        Http::fake([self::API.'/*' => Http::response(['message' => 'Server Error'], 500)]);
        $this->lector->bytesSitio = (int) (448 * 1024 * 1024 * 0.3);
        $registro = Log::spy();

        $this->assertSame(1, $this->correr());
        $registro->shouldHaveReceived('error')->atLeast()->twice();
        $this->assertStringContainsString('No se pudo avisar por GitHub', Artisan::output());
    }

    public function test_si_github_no_responde_el_comando_termina_con_error_y_lo_registra(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection timed out'));
        $this->lector->bytesSitio = (int) (448 * 1024 * 1024 * 0.3);
        $registro = Log::spy();

        $this->assertSame(1, $this->correr());
        $registro->shouldHaveReceived('error')->atLeast()->twice();
        $this->assertStringContainsString('No se pudo avisar por GitHub', Artisan::output());
    }

    public function test_un_fallo_inesperado_del_aviso_tambien_se_registra(): void
    {
        // Cualquier fallo del canal, no solo los previstos, debe dejar su línea en el registro y en la consola.
        Http::fake(fn () => throw new \RuntimeException('respuesta imposible'));
        $this->lector->bytesSitio = (int) (448 * 1024 * 1024 * 0.3);

        $this->assertSame(1, $this->correr());
        $this->assertStringContainsString('No se pudo avisar por GitHub', Artisan::output());
    }

    public function test_sin_repositorio_valido_no_llama_a_github(): void
    {
        $this->github();
        $this->lector->bytesSitio = (int) (448 * 1024 * 1024 * 0.3);

        foreach (['', 'sin-barra', '/nombre', 'dueno/', 'dueno/nombre/extra'] as $repositorio) {
            config(['monitoreo.github.repositorio' => $repositorio]);
            Cache::flush();
            $this->assertSame(1, $this->correr(), "repositorio «{$repositorio}»");
            $this->assertStringContainsString('MONITOREO_GITHUB_REPOSITORIO', Artisan::output(), "repositorio «{$repositorio}»");
        }
        Http::assertNothingSent();
    }

    public function test_esta_en_la_agenda_cada_15_minutos_sin_solaparse(): void
    {
        Artisan::call('schedule:list');

        /** @var Event|null $tarea */
        $tarea = collect(app(Schedule::class)->events())
            ->first(fn (Event $e): bool => str_contains((string) $e->command, 'monitoreo:redis'));

        $this->assertNotNull($tarea, 'monitoreo:redis no está en la agenda');
        $this->assertSame('*/15 * * * *', $tarea->expression);
        $this->assertTrue($tarea->withoutOverlapping);
        // El candado caduca antes de la corrida siguiente. Con `pcntl` se suelta al recibir SIGTERM, pero un
        // SIGKILL (falta de memoria en el contenedor de 256 MB, `docker kill`) lo deja puesto: con los 1440
        // minutos por omisión de Laravel, la vigilancia de Redis quedaría muda un día entero.
        $this->assertSame(10, $tarea->expiresAt);
    }
}
