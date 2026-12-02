<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F3 · lugar de nacimiento completo (1.5.2).
 *
 * El diseño 1.5 exige país, departamento y ciudad; la migración inicial de F3
 * solo traía departamento y ciudad. Se agrega el catálogo de países del DDL
 * objetivo y la columna `per.persona.pais_nacimiento_id`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ref.paises')) {
            Schema::create('ref.paises', function (Blueprint $table): void {
                $table->id();
                $table->string('codigo', 40)->unique();
                $table->string('nombre', 200);
                $table->text('descripcion')->nullable();
                $table->unsignedSmallInteger('orden')->default(0);
                $table->boolean('esta_activo')->default(true);
                $table->string('fuente_legal', 300)->nullable();
            });
        }

        $ahora = now();
        DB::table('ref.paises')->insertOrIgnore([
            ['codigo' => 'CO', 'nombre' => 'Colombia', 'orden' => 1, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'AR', 'nombre' => 'Argentina', 'orden' => 2, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'BO', 'nombre' => 'Bolivia', 'orden' => 3, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'BR', 'nombre' => 'Brasil', 'orden' => 4, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'CA', 'nombre' => 'Canadá', 'orden' => 5, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'CL', 'nombre' => 'Chile', 'orden' => 6, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'CN', 'nombre' => 'China', 'orden' => 7, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'CR', 'nombre' => 'Costa Rica', 'orden' => 8, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'CU', 'nombre' => 'Cuba', 'orden' => 9, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'DE', 'nombre' => 'Alemania', 'orden' => 10, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'DO', 'nombre' => 'República Dominicana', 'orden' => 11, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'EC', 'nombre' => 'Ecuador', 'orden' => 12, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'ES', 'nombre' => 'España', 'orden' => 13, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'FR', 'nombre' => 'Francia', 'orden' => 14, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'GB', 'nombre' => 'Reino Unido', 'orden' => 15, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'GT', 'nombre' => 'Guatemala', 'orden' => 16, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'HN', 'nombre' => 'Honduras', 'orden' => 17, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'HT', 'nombre' => 'Haití', 'orden' => 18, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'IT', 'nombre' => 'Italia', 'orden' => 19, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'JP', 'nombre' => 'Japón', 'orden' => 20, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'KR', 'nombre' => 'Corea del Sur', 'orden' => 21, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'MX', 'nombre' => 'México', 'orden' => 22, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'NI', 'nombre' => 'Nicaragua', 'orden' => 23, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'PA', 'nombre' => 'Panamá', 'orden' => 24, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'PE', 'nombre' => 'Perú', 'orden' => 25, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'PY', 'nombre' => 'Paraguay', 'orden' => 26, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'SV', 'nombre' => 'El Salvador', 'orden' => 27, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'US', 'nombre' => 'Estados Unidos', 'orden' => 28, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'UY', 'nombre' => 'Uruguay', 'orden' => 29, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
            ['codigo' => 'VE', 'nombre' => 'Venezuela', 'orden' => 30, 'fuente_legal' => 'Decreto 1081 de 2015, art. 2.1.1.2.1.5 num. 2'],
        ]);

        if (! Schema::hasColumn('per.persona', 'pais_nacimiento_id')) {
            Schema::table('per.persona', function (Blueprint $table): void {
                $table->foreignId('pais_nacimiento_id')->nullable()->after('nombres_apellidos')
                    ->constrained('ref.paises')->restrictOnDelete();
                $table->index('pais_nacimiento_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('per.persona', 'pais_nacimiento_id')) {
            Schema::table('per.persona', function (Blueprint $table): void {
                $table->dropForeign(['pais_nacimiento_id']);
                $table->dropIndex(['pais_nacimiento_id']);
                $table->dropColumn('pais_nacimiento_id');
            });
        }
        Schema::dropIfExists('ref.paises');
    }
};
