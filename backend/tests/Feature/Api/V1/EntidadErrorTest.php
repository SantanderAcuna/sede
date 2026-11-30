<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Database\Seeders\EntidadSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Casos de error de la lectura pública y la actualización de la Entidad.
 *
 * Distingue dos situaciones que antes salían iguales: «no hay entidad configurada» (404) y «la base de
 * datos falló» (500). Antes, el controlador atrapaba `\RuntimeException`, y como `QueryException`
 * hereda de ella, un fallo de la base de datos se respondía como 404 con el mensaje de la excepción:
 * la consulta SQL, el host, el puerto y el nombre de la base, en una ruta pública.
 */
final class EntidadErrorTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $clave = 'Prueba.Entidad.2026';
        config(['superadmin.password' => $clave]);
        $this->seed([PermissionSeeder::class, SuperAdminSeeder::class]);

        $this->superAdmin = User::query()->where('email', config('superadmin.email'))->firstOrFail();
    }

    /**
     * Comportamiento previo que se conserva: sin fila de entidad, la lectura pública es un 404.
     */
    public function test_sin_entidad_configurada_la_lectura_responde_404(): void
    {
        // RefreshDatabase deja la tabla vacía y aquí no se siembra EntidadSeeder.
        $this->getJson('/api/v1/entidad')
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'No se encontró la entidad configurada.');
    }

    /**
     * Comportamiento previo que se conserva: sin fila de entidad, la actualización también es un 404.
     */
    public function test_sin_entidad_configurada_la_actualizacion_responde_404(): void
    {
        $this->actingAs($this->superAdmin, 'web')
            ->patchJson('/api/v1/panel/entidad', ['nombre' => 'Otra'])
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'No existe la entidad configurada.');
    }

    /**
     * Un fallo real de la base de datos en la lectura pública es un 500 genérico, sin detalles internos.
     */
    public function test_un_fallo_de_la_base_al_leer_responde_500_sin_detalles(): void
    {
        $this->seed(EntidadSeeder::class);

        // Borrar la tabla provoca una QueryException auténtica. En PostgreSQL el DDL es transaccional,
        // así que RefreshDatabase la restaura al terminar la prueba.
        Schema::drop('entidads');

        $respuesta = $this->getJson('/api/v1/entidad');

        $respuesta->assertStatus(500)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Error interno al obtener los datos de la entidad.');
        $this->assertSinDetallesInternos($respuesta);
    }

    /**
     * Lo mismo al actualizar desde el panel: 500 genérico y nada de la consulta en la respuesta.
     */
    public function test_un_fallo_de_la_base_al_actualizar_responde_500_sin_detalles(): void
    {
        $this->seed(EntidadSeeder::class);
        Schema::drop('entidads');

        $respuesta = $this->actingAs($this->superAdmin, 'web')
            ->patchJson('/api/v1/panel/entidad', ['nombre' => 'Otra']);

        $respuesta->assertStatus(500)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Error interno al actualizar la entidad.');
        $this->assertSinDetallesInternos($respuesta);
    }

    /**
     * Comprueba que el cuerpo no lleve rastros de la excepción de la base de datos.
     *
     * @param  TestResponse<Response>  $respuesta  Respuesta JSON del endpoint.
     */
    private function assertSinDetallesInternos(TestResponse $respuesta): void
    {
        $cuerpo = (string) $respuesta->getContent();

        foreach (['SQLSTATE', 'SQL:', 'entidads', 'Connection:', 'Host:', 'Database:'] as $rastro) {
            $this->assertStringNotContainsString($rastro, $cuerpo);
        }
    }
}
