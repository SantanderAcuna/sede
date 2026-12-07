<?php

declare(strict_types=1);

namespace Tests\Feature\Datos;

use App\Support\Rutas\RegistroRutasPublicas;
use Tests\TestCase;

final class RegistroRutasPublicasTest extends TestCase
{
    public function test_el_registro_incluye_las_rutas_principales(): void
    {
        $rutas = RegistroRutasPublicas::todas();

        $this->assertContains('/', $rutas);
        $this->assertContains('/tramites', $rutas);
        $this->assertContains('/dependencias', $rutas);
        $this->assertTrue(RegistroRutasPublicas::existe('/transparencia'));
    }

    public function test_rechaza_una_ruta_inexistente(): void
    {
        $this->assertFalse(RegistroRutasPublicas::existe('/esta-ruta-no-existe'));
    }
}
