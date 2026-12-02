<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F3 · datos de los catálogos territoriales (1.5.2).
 *
 * F1 creó `ref.departamentos` y `ref.municipios` pero no los sembró. Sin filas,
 * los selectores del panel quedaban vacíos. Se cargan las filas del DDL objetivo
 * (DANE/DIVIPOLA) que trae el paquete de elicitación; no se inventan nombres.
 */
return new class extends Migration
{
    public function up(): void
    {
        $ahora = now();
        DB::table('ref.departamentos')->insertOrIgnore(array_map(
            static fn (array $f): array => $f + ['created_at' => $ahora, 'updated_at' => $ahora],
            [
                ['codigo' => '05', 'nombre' => 'Antioquia', 'orden' => 1, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '08', 'nombre' => 'Atlántico', 'orden' => 2, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '11', 'nombre' => 'Bogotá D.C.', 'orden' => 3, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '13', 'nombre' => 'Bolívar', 'orden' => 4, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '15', 'nombre' => 'Boyacá', 'orden' => 5, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '17', 'nombre' => 'Caldas', 'orden' => 6, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '18', 'nombre' => 'Caquetá', 'orden' => 7, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '19', 'nombre' => 'Cauca', 'orden' => 8, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '20', 'nombre' => 'Cesar', 'orden' => 9, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '23', 'nombre' => 'Córdoba', 'orden' => 10, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '25', 'nombre' => 'Cundinamarca', 'orden' => 11, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '27', 'nombre' => 'Chocó', 'orden' => 12, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '41', 'nombre' => 'Huila', 'orden' => 13, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '44', 'nombre' => 'La Guajira', 'orden' => 14, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '47', 'nombre' => 'Magdalena', 'orden' => 15, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '50', 'nombre' => 'Meta', 'orden' => 16, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '52', 'nombre' => 'Nariño', 'orden' => 17, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '54', 'nombre' => 'Norte de Santander', 'orden' => 18, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '63', 'nombre' => 'Quindío', 'orden' => 19, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '66', 'nombre' => 'Risaralda', 'orden' => 20, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '68', 'nombre' => 'Santander', 'orden' => 21, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '70', 'nombre' => 'Sucre', 'orden' => 22, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '73', 'nombre' => 'Tolima', 'orden' => 23, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '76', 'nombre' => 'Valle del Cauca', 'orden' => 24, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '81', 'nombre' => 'Arauca', 'orden' => 25, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '85', 'nombre' => 'Casanare', 'orden' => 26, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '86', 'nombre' => 'Putumayo', 'orden' => 27, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '88', 'nombre' => 'San Andrés y Providencia', 'orden' => 28, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '91', 'nombre' => 'Amazonas', 'orden' => 29, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '94', 'nombre' => 'Guainía', 'orden' => 30, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '95', 'nombre' => 'Guaviare', 'orden' => 31, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '97', 'nombre' => 'Vaupés', 'orden' => 32, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '99', 'nombre' => 'Vichada', 'orden' => 33, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
            ],
        ));
        $departamentosPorCodigo = DB::table('ref.departamentos')->pluck('id', 'codigo');
        DB::table('ref.municipios')->insertOrIgnore(array_map(
            static fn (array $f): array => $f + [
                'departamento_id' => $departamentosPorCodigo[substr((string) $f['codigo'], 0, 2)] ?? null,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                ['codigo' => '11001', 'nombre' => 'Bogotá D.C.', 'orden' => 1, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '08001', 'nombre' => 'Barranquilla', 'orden' => 2, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '47001', 'nombre' => 'Santa Marta', 'orden' => 3, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '13001', 'nombre' => 'Cartagena de Indias', 'orden' => 4, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '20001', 'nombre' => 'Valledupar', 'orden' => 5, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '44001', 'nombre' => 'Riohacha', 'orden' => 6, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '70001', 'nombre' => 'Sincelejo', 'orden' => 7, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '23001', 'nombre' => 'Montería', 'orden' => 8, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '05001', 'nombre' => 'Medellín', 'orden' => 9, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '76001', 'nombre' => 'Cali', 'orden' => 10, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '68001', 'nombre' => 'Bucaramanga', 'orden' => 11, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
                ['codigo' => '52001', 'nombre' => 'Pasto', 'orden' => 12, 'fuente_legal' => 'Ley 1712 de 2014, art. 9 lit. a); Resolución MinTIC 1519 de 2020, Anexo 2, num. 1.4 (DIVIPOLA DANE)'],
            ],
        ));

    }

    public function down(): void
    {
        DB::table('ref.municipios')->whereIn('codigo', ['05001', '08001', '11001', '13001', '20001', '23001', '44001', '47001', '52001', '68001', '70001', '76001'])->delete();
        DB::table('ref.departamentos')->whereIn('codigo', ['05', '08', '11', '13', '15', '17', '18', '19', '20', '23', '25', '27', '41', '44', '47', '50', '52', '54', '63', '66', '68', '70', '73', '76', '81', '85', '86', '88', '91', '94', '95', '97', '99'])->delete();
    }
};
