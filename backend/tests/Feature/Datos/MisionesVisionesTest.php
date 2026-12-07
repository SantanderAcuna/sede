<?php

declare(strict_types=1);

namespace Tests\Feature\Datos;

use App\Models\Dependencia;
use App\Models\Entidad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * La migración de datos que completa misión, visión y el Alcalde en una base ya sembrada.
 *
 * Lo que se protege: que los textos oficiales lleguen a las dependencias vacías, que lo que la
 * Entidad ya escribió desde el panel no se pise, que una dependencia retirada no se toque y que
 * correrla dos veces deje lo mismo.
 */
final class MisionesVisionesTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRACION = 'migrations/2026_12_07_000003_completar_misiones_visiones_y_alcalde.php';

    /** @param  array<string, mixed>  $extra  Atributos adicionales de la dependencia. */
    private function dependencia(string $nombre, array $extra = []): Dependencia
    {
        $entidad = Entidad::query()->first() ?? Entidad::create(['uuid' => (string) Str::uuid(), 'nombre' => 'Alcaldía Distrital de Santa Marta']);

        return Dependencia::create([
            'uuid' => (string) Str::uuid(),
            'entidad_id' => $entidad->id,
            'nombre' => $nombre,
            'nivel_jerarquia' => 1,
            'fecha_publicacion' => now(),
            ...$extra,
        ]);
    }

    private function migrar(): void
    {
        (require database_path(self::MIGRACION))->up();
    }

    public function test_completa_la_mision_y_la_vision_oficiales_de_las_dependencias_vacias(): void
    {
        $gobierno = $this->dependencia('Secretaría de Gobierno');

        $this->migrar();

        $this->assertStringStartsWith('La secretaría de Gobierno es una entidad pública', (string) $gobierno->refresh()->mision);
        $this->assertStringStartsWith('La Secretaría de Gobierno será en el 2023', (string) $gobierno->vision);
    }

    public function test_no_pisa_lo_que_la_entidad_ya_escribio(): void
    {
        $salud = $this->dependencia('Secretaría de Salud', ['mision' => 'Texto propio de la Entidad.']);

        $this->migrar();

        $this->assertSame('Texto propio de la Entidad.', $salud->refresh()->mision);
    }

    public function test_no_inventa_una_vision_donde_la_pagina_oficial_no_la_tiene(): void
    {
        $salud = $this->dependencia('Secretaría de Salud');

        $this->migrar();

        $this->assertNotNull($salud->refresh()->mision);
        $this->assertNull($salud->vision);
    }

    public function test_no_toca_una_dependencia_retirada(): void
    {
        $retirada = $this->dependencia('Secretaría de Cultura', ['retirado_en' => now(), 'motivo_retiro' => 'Reestructuración']);

        $this->migrar();

        $this->assertNull($retirada->refresh()->mision);
    }

    public function test_pone_al_alcalde_en_el_despacho_solo_si_no_tenia_responsable(): void
    {
        $despacho = $this->dependencia('Despacho del Alcalde');

        $this->migrar();

        $this->assertSame('Carlos Pinedo Cuello', $despacho->refresh()->responsable_nombre);
        $this->assertSame('Alcalde Distrital', $despacho->responsable_cargo);

        $despacho->forceFill(['responsable_nombre' => 'Otra Persona'])->save();
        $this->migrar();
        $this->assertSame('Otra Persona', $despacho->refresh()->responsable_nombre);
    }

    public function test_correrla_dos_veces_deja_lo_mismo(): void
    {
        $gobierno = $this->dependencia('Secretaría de Gobierno');

        $this->migrar();
        $primera = $gobierno->refresh()->mision;
        $this->migrar();

        $this->assertSame($primera, $gobierno->refresh()->mision);
    }
}
