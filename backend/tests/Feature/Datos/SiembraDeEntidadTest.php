<?php

declare(strict_types=1);

namespace Tests\Feature\Datos;

use App\Models\Entidad;
use Database\Seeders\EntidadSeeder;
use Database\Seeders\SedeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La siembra de la Entidad en cada despliegue no pisa lo que se editó desde el panel.
 *
 * El despliegue ejecuta `db:seed --class=SedeSeeder` en cada corrida (`deploy/droplet/despliegue-remoto.sh`),
 * y `SedeSeeder` llama a `EntidadSeeder`. Antes, `EntidadSeeder` hacía `updateOrCreate` con todos los campos,
 * así que cada despliegue devolvía la Entidad a los valores del sembrador. La Entidad se gestiona desde el
 * panel, de modo que el sembrador solo debe crearla cuando no existe.
 */
final class SiembraDeEntidadTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Comportamiento previo que se conserva: en una base vacía, la siembra crea la Entidad con id 1.
     */
    public function test_la_siembra_crea_la_entidad_cuando_no_existe(): void
    {
        $this->seed(EntidadSeeder::class);

        $this->assertSame(1, Entidad::query()->count());
        $this->assertSame('Alcaldía Distrital de Santa Marta', Entidad::query()->whereKey(1)->value('nombre'));
    }

    /**
     * Volver a sembrar, como hace cada despliegue, conserva lo editado y no duplica la fila.
     */
    public function test_volver_a_sembrar_conserva_lo_editado_en_el_panel(): void
    {
        $this->seed(EntidadSeeder::class);

        // Simula dos ediciones del panel: un campo de texto y uno JSON.
        Entidad::query()->whereKey(1)->firstOrFail()->update([
            'telefono' => '(+57) 605 000 0000',
            'redes' => [['red' => 'facebook', 'url' => 'https://www.facebook.com/otra']],
        ]);

        $this->seed(EntidadSeeder::class);

        $entidad = Entidad::query()->whereKey(1)->firstOrFail();
        $this->assertSame(1, Entidad::query()->count());
        $this->assertSame('(+57) 605 000 0000', $entidad->telefono);
        $this->assertSame([['red' => 'facebook', 'url' => 'https://www.facebook.com/otra']], $entidad->redes);
    }

    /**
     * El sembrador que corre el despliegue, no solo el de la Entidad, conserva la edición.
     */
    public function test_el_sembrador_del_despliegue_conserva_lo_editado(): void
    {
        $clave = 'Prueba.Entidad.2026';
        config(['superadmin.password' => $clave]);
        $this->seed(SedeSeeder::class);
        Entidad::query()->whereKey(1)->firstOrFail()->update(['nombre' => 'Nombre editado en el panel']);

        $this->seed(SedeSeeder::class);

        $this->assertSame('Nombre editado en el panel', Entidad::query()->whereKey(1)->value('nombre'));
    }
}
