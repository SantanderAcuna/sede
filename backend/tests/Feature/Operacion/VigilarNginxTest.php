<?php

declare(strict_types=1);

namespace Tests\Feature\Operacion;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\Support\AlmacenCacheCaido;
use Tests\TestCase;

/**
 * DISP-01 (ADR-0010, D6 de `docs/plan-pendientes-fase-0.md`): `monitoreo:nginx` vigila dos señales que la caché de
 * nginx esconde a la sonda de fuera.
 *
 *  1. una línea `[crit]` en el registro de errores (por ejemplo, el `unlink() failed` del barrido);
 *  2. copias `STALE` servidas en cada uno de los últimos 5 minutos completos: PHP caído o lento, tapado por la caché.
 *
 * nginx escribe esas dos cosas en `crit.log` y `stale.log` de un volumen que el `scheduler` monta en solo lectura.
 * Las pruebas escriben esos archivos a mano en un directorio temporal, con el formato de nginx, y simulan GitHub.
 * El aviso es genérico, como el de Redis: el repositorio es público.
 */
final class VigilarNginxTest extends TestCase
{
    private const API = 'https://api.github.com/repos/dueno-de-prueba/sede';

    private string $directorio;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->directorio = sys_get_temp_dir().'/registros-nginx-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($this->directorio);
        config([
            'monitoreo.nginx.registros' => $this->directorio,
            'monitoreo.nginx.almacen' => 'array',
            'monitoreo.github.token' => 'token-de-prueba',
            'monitoreo.github.repositorio' => 'dueno-de-prueba/sede',
        ]);
        Http::fake([
            self::API.'/labels' => Http::response(['name' => 'alerta-nginx'], 201),
            self::API.'/issues?*' => Http::response([], 200),
            self::API.'/issues' => Http::response(['number' => 5], 201),
        ]);
        // 10:30:20 de Bogotá: los «últimos 5 minutos completos» son 10:25 a 10:29.
        Carbon::setTestNow(Carbon::parse('2026-11-29 10:30:20', 'America/Bogota'));
    }

    protected function tearDown(): void
    {
        if (is_file($this->directorio.'/crit.log')) {
            chmod($this->directorio.'/crit.log', 0644);
        }
        File::deleteDirectory($this->directorio);
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Corre `monitoreo:nginx` una vez y devuelve su código de salida.
     *
     * @phpstan-impure Cada corrida lee los registros y guarda estado: dos llamadas seguidas pueden dar distinto.
     */
    private function correr(): int
    {
        return Artisan::call('monitoreo:nginx');
    }

    /** Añade líneas a un registro, como hace nginx (los archivos solo crecen; al arrancar nginx se vacían). */
    private function anadir(string $archivo, string ...$lineas): void
    {
        file_put_contents($this->directorio.'/'.$archivo, implode("\n", $lineas)."\n", FILE_APPEND);
    }

    /** Línea de `stale.log` con el formato `senal` de nginx.conf: `$time_iso8601 cache=STALE $uri`. */
    private function stale(string $horaMinuto): string
    {
        return "2026-11-29T{$horaMinuto}:07-05:00 cache=STALE /api/v1/noticias/una/imagen";
    }

    /**
     * Varias líneas de `stale.log`, una por minuto.
     *
     * @return list<string>
     */
    private function staleEn(string ...$minutos): array
    {
        return array_values(array_map(fn (string $m): string => $this->stale($m), $minutos));
    }

    /** @return list<Request> */
    private function incidencias(): array
    {
        return array_values(
            Http::recorded(fn (Request $r): bool => $r->method() === 'POST' && $r->url() === self::API.'/issues')
                ->map(fn (array $par): Request => $par[0])
                ->all(),
        );
    }

    public function test_sin_registros_termina_bien_y_no_llama_a_github(): void
    {
        File::deleteDirectory($this->directorio);

        $this->assertSame(0, $this->correr());
        Http::assertNothingSent();
    }

    /** Instala como caché por omisión un almacén que lanza siempre, como Redis caído en el servidor. */
    private function romperCachePorOmision(): void
    {
        Cache::extend('caido', fn (): Repository => Cache::repository(new AlmacenCacheCaido));
        config(['cache.stores.caido' => ['driver' => 'caido'], 'cache.default' => 'caido']);
        Cache::forgetDriver();
        $this->app->forgetInstance('cache.store');
        Facade::clearResolvedInstance('cache.store');
    }

    public function test_con_redis_caido_sigue_vigilando(): void
    {
        // En el servidor la caché por omisión es Redis. Cuando Redis cae, PHP suele fallar y nginx sirve copias
        // viejas: es justo cuando esta vigilancia hace falta, así que su estado no puede vivir en Redis.
        $this->romperCachePorOmision();
        $this->anadir('crit.log', '2026/11/29 10:29:58 [crit] 31#31: algo');

        $this->assertSame(1, $this->correr());
        $this->assertCount(1, $this->incidencias());
    }

    public function test_sin_el_directorio_montado_no_toca_la_cache(): void
    {
        // `schedule:run` lanza este comando cada minuto también en las pruebas de la agenda (AgendaSinRedisTest),
        // donde no hay registros de nginx: ahí no debe leer ni escribir estado en ningún almacén.
        File::deleteDirectory($this->directorio);
        $this->romperCachePorOmision();
        config(['monitoreo.nginx.almacen' => 'caido']);

        $this->assertSame(0, $this->correr());
    }

    public function test_registros_vacios_terminan_bien(): void
    {
        touch($this->directorio.'/crit.log');
        touch($this->directorio.'/stale.log');

        $this->assertSame(0, $this->correr());
        Http::assertNothingSent();
    }

    public function test_una_linea_crit_abre_una_incidencia_generica(): void
    {
        $this->anadir(
            'crit.log',
            '2026/11/29 10:29:58 [crit] 31#31: *9 unlink() "/var/cache/sede/imagenes/a/1b/c" failed '
            .'(2: No such file or directory)',
        );

        $this->assertSame(1, $this->correr());

        $incidencia = $this->incidencias()[0] ?? null;
        $this->assertNotNull($incidencia, 'no se abrió ninguna incidencia');
        $this->assertSame(['alerta-nginx'], $incidencia['labels']);
        $this->assertStringContainsString('[crit]', $incidencia['body']);
        // Ni rutas internas ni el texto de nginx: el repositorio es público.
        $this->assertStringNotContainsString('/var/cache', $incidencia['body']);
        $this->assertStringNotContainsString('unlink', $incidencia['body']);
        $this->assertStringContainsString('monitoreo:nginx', $incidencia['body']);
    }

    public function test_lo_ya_leido_no_vuelve_a_avisar(): void
    {
        $this->anadir('crit.log', '2026/11/29 10:29:58 [crit] 31#31: algo');
        $this->correr();

        $this->assertSame(0, $this->correr(), 'la misma línea no avisa dos veces');
        $this->assertCount(1, $this->incidencias());
    }

    public function test_lineas_de_otro_nivel_no_avisan(): void
    {
        // El archivo solo debería tener [crit] y peores, pero si llega otra cosa no se toma por crítica.
        $this->anadir('crit.log', '2026/11/29 10:29:58 [warn] 31#31: an upstream response is buffered');

        $this->assertSame(0, $this->correr());
    }

    public function test_si_nginx_vacia_el_archivo_al_arrancar_se_vuelve_a_leer_desde_el_principio(): void
    {
        $this->anadir('crit.log', '2026/11/29 10:20:00 [crit] 31#31: una línea larga que ocupa más que la nueva');
        $this->correr();

        // nginx arrancó de nuevo (despliegue): el archivo se vació y empieza con una línea nueva y más corta.
        file_put_contents($this->directorio.'/crit.log', "2026/11/29 10:29:00 [crit] 7#7: otra\n");

        $this->assertSame(1, $this->correr(), 'el archivo encogió: hay que leerlo desde el principio');
    }

    public function test_cuatro_minutos_seguidos_de_stale_no_avisan(): void
    {
        $this->anadir('stale.log', ...$this->staleEn('10:26', '10:27', '10:28', '10:29'));

        $this->assertSame(0, $this->correr());
        Http::assertNothingSent();
    }

    public function test_cinco_minutos_seguidos_de_stale_avisan(): void
    {
        $this->anadir(
            'stale.log',
            $this->stale('10:25'), $this->stale('10:26'), $this->stale('10:26'),
            $this->stale('10:27'), $this->stale('10:28'), $this->stale('10:29'),
        );

        $this->assertSame(1, $this->correr());

        $cuerpo = (string) ($this->incidencias()[0] ?? null)?->offsetGet('body');
        $this->assertStringContainsString('copias viejas', $cuerpo);
        $this->assertStringNotContainsString('/api/v1', $cuerpo);
    }

    public function test_un_minuto_sin_stale_corta_la_racha(): void
    {
        $this->anadir('stale.log', ...$this->staleEn('10:25', '10:26', '10:28', '10:29'));

        $this->assertSame(0, $this->correr(), 'a las 10:27 no hubo copias viejas');
    }

    public function test_la_racha_se_arma_con_varias_corridas(): void
    {
        // El comando corre cada minuto y lee solo lo nuevo: los minutos se recuerdan entre corridas.
        $this->anadir('stale.log', $this->stale('10:25'), $this->stale('10:26'), $this->stale('10:27'));
        $this->assertSame(0, $this->correr());

        $this->anadir('stale.log', $this->stale('10:28'), $this->stale('10:29'));
        $this->assertSame(1, $this->correr());
    }

    public function test_la_misma_racha_avisa_una_sola_vez(): void
    {
        $this->anadir('stale.log', ...$this->staleEn('10:25', '10:26', '10:27', '10:28', '10:29'));
        $this->correr();

        Carbon::setTestNow(Carbon::parse('2026-11-29 10:31:20', 'America/Bogota'));
        $this->anadir('stale.log', $this->stale('10:30'));

        $this->assertSame(0, $this->correr(), 'la caída sigue, pero ya se avisó: no se repite cada minuto');
        $this->assertCount(1, $this->incidencias());
    }

    public function test_tras_un_minuto_sano_una_racha_nueva_vuelve_a_avisar(): void
    {
        $this->anadir('stale.log', ...$this->staleEn('10:25', '10:26', '10:27', '10:28', '10:29'));
        $this->correr();

        // 10:30 sin copias viejas (PHP volvió) y, después, otra caída de 5 minutos: 10:31 a 10:35.
        Carbon::setTestNow(Carbon::parse('2026-11-29 10:31:20', 'America/Bogota'));
        $this->assertSame(0, $this->correr());

        Carbon::setTestNow(Carbon::parse('2026-11-29 10:36:20', 'America/Bogota'));
        $this->anadir('stale.log', ...$this->staleEn('10:31', '10:32', '10:33', '10:34', '10:35'));

        $this->assertSame(1, $this->correr());
        $this->assertCount(2, $this->incidencias());
    }

    public function test_alert_y_emerg_tambien_avisan_porque_crit_log_guarda_crit_y_peores(): void
    {
        // `error_log … crit` escribe [crit], [alert] y [emerg]: un [emerg] no puede quedar sin aviso.
        $this->anadir('crit.log', '2026/11/29 10:29:58 [emerg] 1#1: bind() to 0.0.0.0:443 failed');
        $this->assertSame(1, $this->correr());
        // El código de salida 1 también sale si el canal falla: lo que prueba el aviso es la incidencia abierta.
        $this->assertCount(1, $this->incidencias());

        $this->anadir('crit.log', '2026/11/29 10:29:59 [alert] 31#31: worker process exited on signal 9');
        $this->assertSame(1, $this->correr());
        $this->assertCount(2, $this->incidencias());
    }

    public function test_si_github_falla_la_linea_crit_se_avisa_en_la_corrida_siguiente(): void
    {
        // El canal falla (aquí, sin token). La línea no puede darse por avisada: la corrida siguiente la reintenta.
        config(['monitoreo.github.token' => '']);
        $this->anadir('crit.log', '2026/11/29 10:29:58 [crit] 31#31: algo');
        $this->assertSame(1, $this->correr());

        config(['monitoreo.github.token' => 'token-de-prueba']);
        $this->assertSame(1, $this->correr());
        $this->assertCount(1, $this->incidencias());
    }

    public function test_si_github_falla_la_racha_se_avisa_en_la_corrida_siguiente(): void
    {
        config(['monitoreo.github.token' => '']);
        $this->anadir('stale.log', ...$this->staleEn('10:25', '10:26', '10:27', '10:28', '10:29'));
        $this->assertSame(1, $this->correr());

        // Un minuto después la caída sigue y GitHub ya responde: el aviso que no salió sale ahora.
        config(['monitoreo.github.token' => 'token-de-prueba']);
        Carbon::setTestNow(Carbon::parse('2026-11-29 10:31:20', 'America/Bogota'));
        $this->anadir('stale.log', $this->stale('10:30'));
        $this->assertSame(1, $this->correr());
        $this->assertCount(1, $this->incidencias());
    }

    public function test_un_archivo_vaciado_que_vuelve_a_crecer_se_lee_desde_el_principio(): void
    {
        $this->anadir('crit.log', '2026/11/29 10:20:00 [warn] 31#31: corta');
        $this->correr();

        // nginx arrancó de nuevo y, antes de la corrida siguiente, el archivo nuevo ya superó la posición vieja.
        // Sin reconocer que es otro archivo, la lectura empezaría a mitad y se saltaría la línea [crit] del principio.
        file_put_contents(
            $this->directorio.'/crit.log',
            "2026/11/29 10:29:00 [crit] 7#7: tras el arranque\n"
            .str_repeat("2026/11/29 10:29:01 [warn] 7#7: relleno\n", 3),
        );

        $this->assertSame(1, $this->correr());
        $this->assertStringContainsString('tras el arranque', Artisan::output());
    }

    public function test_un_registro_que_no_se_puede_leer_avisa(): void
    {
        // Con permisos rotos en el volumen, la vigilancia quedaría ciega en silencio: eso también es una señal.
        $this->anadir('crit.log', '2026/11/29 10:29:58 [crit] 31#31: algo');
        chmod($this->directorio.'/crit.log', 0000);
        if (is_readable($this->directorio.'/crit.log')) {
            $this->markTestSkipped('quien corre las pruebas lee cualquier archivo (root)');
        }

        $this->assertSame(1, $this->correr());
        $incidencia = $this->incidencias()[0] ?? null;
        $this->assertNotNull($incidencia);
        $this->assertStringContainsString('No se pudieron leer', $incidencia['body']);
    }

    public function test_sin_token_avisa_solo_en_el_registro_y_termina_con_error(): void
    {
        config(['monitoreo.github.token' => '']);
        $this->anadir('crit.log', '2026/11/29 10:29:58 [crit] 31#31: algo');

        $this->assertSame(1, $this->correr());
        Http::assertNothingSent();
        $this->assertStringContainsString('No se pudo avisar por GitHub', Artisan::output());
    }

    public function test_el_estado_se_guarda_en_disco_y_no_en_la_cache_por_omision(): void
    {
        // Las demás pruebas usan `array` por comodidad; en el servidor tiene que ser el almacén en disco.
        $configuracion = require config_path('monitoreo.php');

        $this->assertSame('file', $configuracion['nginx']['almacen']);
    }

    public function test_esta_en_la_agenda_cada_minuto(): void
    {
        Artisan::call('schedule:list');

        /** @var Event|null $tarea */
        $tarea = collect(app(Schedule::class)->events())
            ->first(fn (Event $e): bool => str_contains((string) $e->command, 'monitoreo:nginx'));

        $this->assertNotNull($tarea, 'monitoreo:nginx no está en la agenda');
        $this->assertSame('* * * * *', $tarea->expression);
        // Sin `withoutOverlapping()`: solo lee dos archivos pequeños y termina en un segundo, y un candado de menos de
        // un minuto no cabe en las reglas de AgendaCandadosTest.
        $this->assertFalse($tarea->withoutOverlapping);
    }
}
