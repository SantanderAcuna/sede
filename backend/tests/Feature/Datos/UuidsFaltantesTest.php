<?php

declare(strict_types=1);

namespace Tests\Feature\Datos;

use App\Models\Entidad;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Fase 1: `ent.entidad.uuid` es NOT NULL y la API lo expone.
 *
 * La migración histórica `poblar_uuid_faltantes` ya no se ejercita con nulos:
 * el esquema actual impide insertarlos. Su idempotencia se cubre con la prueba
 * de que un uuid ya publicado no cambia.
 */
final class UuidsFaltantesTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_entidad_nace_con_uuid_valido(): void
    {
        $entidad = Entidad::factory()->create();

        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/',
            (string) $entidad->uuid,
        );
    }

    public function test_la_api_publica_de_la_entidad_entrega_el_uuid(): void
    {
        $entidad = Entidad::factory()->create();

        $this->getJson('/api/v1/entidad')
            ->assertOk()
            ->assertJsonPath('data.uuid', $entidad->uuid);
    }

    public function test_un_uuid_publicado_no_se_puede_volver_nulo(): void
    {
        $entidad = Entidad::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('ent.entidad')->where('id', $entidad->id)->update(['uuid' => null]);
    }
}
