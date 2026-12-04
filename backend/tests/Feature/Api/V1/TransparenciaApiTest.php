<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Tramite;
use Database\Seeders\MenuTransparenciaSeeder;
use Database\Seeders\MenuUbicacionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Los dos primeros endpoints públicos de transparencia.
 *
 * `subsecciones` se apoya en el menú lateral administrado; `buscar` reutiliza el índice de
 * trámites y políticas. Las secciones sin documentos indexados devuelven una página vacía.
 */
final class TransparenciaApiTest extends TestCase
{
    use RefreshDatabase;

    private function sembrarMenu(): void
    {
        $this->seed(MenuUbicacionSeeder::class);
        $this->seed(MenuTransparenciaSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $cambios  Atributos que sustituyen a los de la fábrica.
     */
    private function publicarTramite(array $cambios = []): Tramite
    {
        return Tramite::factory()->published()->create(array_merge([
            'nombre' => 'Licencia de exhumación',
            'slug' => 'licencia-de-exhumacion',
            'resumen' => 'Sirve para comprobar la búsqueda de transparencia.',
            'modalidad' => 'parcialmente_en_linea',
            'tiene_costo' => 'gratuito',
            'costo' => null,
            'tiempo_solucion_dias' => 15,
            'canal_inicio' => 'propio',
            'url_inicio' => null,
            'consulta_estado' => '/seguimiento?radicado=…',
        ], $cambios));
    }

    public function test_subsecciones_devuelve_las_diez_con_codigo_y_numero_ley(): void
    {
        $this->sembrarMenu();

        $this->getJson('/api/v1/transparencia/subsecciones')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('data.0.type', 'subseccion-transparencia')
            ->assertJsonPath('data.0.codigo', 'informacion-entidad')
            ->assertJsonPath('data.0.nombre', 'Información de la Entidad')
            ->assertJsonPath('data.0.orden', 1)
            ->assertJsonPath('data.0.numero_ley', 1)
            ->assertJsonPath('data.9.codigo', 'tributaria')
            ->assertJsonPath('data.9.orden', 10)
            ->assertJsonPath('data.9.numero_ley', 10);
    }

    public function test_buscar_devuelve_documentos_con_el_contrato(): void
    {
        $this->publicarTramite();

        $this->getJson('/api/v1/transparencia/buscar?q=licencia')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.type', 'documento')
            ->assertJsonPath('data.0.titulo', 'Licencia de exhumación')
            ->assertJsonPath('data.0.estado', 'publicado')
            ->assertJsonPath('data.0.subseccion.codigo', 'tramites')
            ->assertJsonPath('meta.termino', 'licencia')
            ->assertJsonPath('meta.total', 1);
    }

    public function test_buscar_filtra_por_subseccion_soportada(): void
    {
        $this->publicarTramite();

        $this->getJson('/api/v1/transparencia/buscar?q=licencia&subseccion=tramites')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.subseccion.codigo', 'tramites');
    }

    public function test_una_subseccion_sin_documentos_devuelve_pagina_vacia(): void
    {
        $this->publicarTramite();

        $this->getJson('/api/v1/transparencia/buscar?q=licencia&subseccion=normativa')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('meta.termino', 'licencia');
    }

    public function test_un_texto_de_menos_de_tres_caracteres_responde_400(): void
    {
        $this->getJson('/api/v1/transparencia/buscar?q=ab')
            ->assertStatus(400)
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.q.0', 'Escriba al menos 3 caracteres para buscar.');
    }
}
