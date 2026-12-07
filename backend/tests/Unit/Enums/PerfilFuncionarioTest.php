<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\PerfilFuncionario;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * El perfil público se deduce del cargo con una sola regla. Estas pruebas fijan los cargos reales
 * del organigrama (Secretario, Directora de Contratación, Jefe Oficina Despacho...) y el caso que
 * engaña: un nombre de entidad («Alcaldía Distrital») no es un Alcalde.
 */
final class PerfilFuncionarioTest extends TestCase
{
    /** @return array<string, array{0: string|null, 1: PerfilFuncionario}> */
    public static function cargos(): array
    {
        return [
            'alcalde' => ['Alcalde Distrital', PerfilFuncionario::ALCALDE],
            'alcaldesa' => ['Alcaldesa Distrital', PerfilFuncionario::ALCALDE],
            'nombre de entidad no es alcalde' => ['Alcaldía Distrital de Santa Marta', PerfilFuncionario::FUNCIONARIO],
            'secretario' => ['Secretario', PerfilFuncionario::SECRETARIO],
            'secretaria con tilde y mayúsculas' => ['SECRETARIA DE HACIENDA', PerfilFuncionario::SECRETARIO],
            'subsecretario es directivo' => ['Subsecretario de Desarrollo Rural', PerfilFuncionario::DIRECTIVO],
            'directora' => ['Directora de Contratación', PerfilFuncionario::DIRECTIVO],
            'gerente' => ['Gerente de la EDUS', PerfilFuncionario::DIRECTIVO],
            'jefe de oficina' => ['Jefe Oficina Despacho', PerfilFuncionario::DIRECTIVO],
            'alta consejera' => ['Alta Consejera para la Paz', PerfilFuncionario::DIRECTIVO],
            'tecnico operativo' => ['Técnico Operativo', PerfilFuncionario::FUNCIONARIO],
            'secretaria ejecutiva no es secretario' => ['Auxiliar secretarial', PerfilFuncionario::FUNCIONARIO],
            'vacío' => ['', PerfilFuncionario::FUNCIONARIO],
            'nulo' => [null, PerfilFuncionario::FUNCIONARIO],
        ];
    }

    #[DataProvider('cargos')]
    public function test_deduce_el_perfil_del_cargo(?string $cargo, PerfilFuncionario $esperado): void
    {
        $this->assertSame($esperado, PerfilFuncionario::desdeCargo($cargo));
    }

    public function test_los_valores_siguen_el_orden_de_presentacion(): void
    {
        $this->assertSame(['alcalde', 'secretario', 'directivo', 'funcionario'], PerfilFuncionario::valores());
    }
}
