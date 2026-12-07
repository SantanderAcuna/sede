<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Route as RutaDeLaApi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Una dirección con un identificador mal formado es un 404 (o un 422 si antes falla la validación del cuerpo), nunca un 500.
 *
 * PostgreSQL rechaza `undefined` o `abc` como `uuid`: si la ruta no lo descarta antes, la consulta falla y la persona
 * recibe «Server Error». Se vio en staging con páginas, versiones y medios del CMS, usuarios y documentos de
 * transparencia. La prueba recorre TODAS las rutas de la API que llevan un uuid, no una lista fija, para que una ruta
 * nueva no reintroduzca el defecto.
 */
final class UuidInvalidoTest extends TestCase
{
    use RefreshDatabase;

    private const UUID_VALIDO = '00000000-0000-4000-8000-000000000000';

    /** @var list<string> Nombres de parámetro que son un entero y no un uuid. */
    private const PARAMETROS_NUMERICOS = ['permiso', 'id', 'campo'];

    private function esUuid(RutaDeLaApi $ruta, string $parametro): bool
    {
        return $parametro === 'uuid' || $ruta->bindingFieldFor($parametro) === 'uuid';
    }

    /**
     * Dirección de la ruta con `$objetivo` mal formado y el resto de parámetros bien formados, o `null` si la ruta lleva
     * un parámetro que esta prueba no sabe rellenar (por ejemplo, un slug).
     */
    private function direccionCon(RutaDeLaApi $ruta, string $objetivo): ?string
    {
        $direccion = '/'.$ruta->uri();
        foreach ($ruta->parameterNames() as $parametro) {
            if ($parametro === $objetivo) {
                $valor = 'undefined';
            } elseif ($this->esUuid($ruta, $parametro)) {
                $valor = self::UUID_VALIDO;
            } elseif (in_array($parametro, self::PARAMETROS_NUMERICOS, true)) {
                $valor = '1';
            } else {
                return null;
            }
            $direccion = (string) preg_replace('/\{'.preg_quote($parametro, '/').'\??\}/', $valor, $direccion, 1);
        }

        return $direccion;
    }

    public function test_un_uuid_mal_formado_en_cualquier_ruta_de_la_api_nunca_es_un_500(): void
    {
        $persona = User::factory()->create();
        $persona->assignRole(Role::findOrCreate('super-admin', 'web'));
        $this->actingAs($persona);
        // Recorre más rutas que el tope por minuto del limitador; un 429 no dice nada sobre el uuid mal formado.
        $this->withoutMiddleware(ThrottleRequests::class);

        $revisadas = 0;
        $fallos = [];
        foreach (Route::getRoutes()->getRoutes() as $ruta) {
            if (! str_starts_with($ruta->uri(), 'api/v1/')) {
                continue;
            }
            foreach ($ruta->parameterNames() as $parametro) {
                if (! $this->esUuid($ruta, $parametro)) {
                    continue;
                }
                $direccion = $this->direccionCon($ruta, $parametro);
                if ($direccion === null) {
                    continue;
                }
                $metodo = $ruta->methods()[0];
                // `RefreshDatabase` envuelve la prueba en una transacción y el primer error de base la deja abortada:
                // cada petición va en su propio punto de guardado, que se deshace al terminar.
                DB::beginTransaction();
                $estado = $this->json($metodo, $direccion)->getStatusCode();
                DB::rollBack();
                $revisadas++;
                // 404: no existe. 422: la validación del cuerpo va antes de buscar y también es una respuesta de cliente.
                if (! in_array($estado, [404, 422], true)) {
                    $fallos[] = "{$metodo} {$direccion} → {$estado}";
                }
            }
        }

        $this->assertGreaterThan(40, $revisadas, 'La prueba debe recorrer las rutas con uuid; ¿cambió la forma de las rutas?');
        $this->assertSame([], $fallos, "Rutas que no dan 404 (ni 422) con un uuid mal formado:\n".implode("\n", $fallos));
    }
}
