<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * El directorio de servidores identifica la dependencia por su `uuid`: el nombre se repite entre
 * secretarías. `CREATE OR REPLACE` añade la columna al final y conserva los privilegios.
 *
 * El `down` recrea la vista sin la columna y vuelve a conceder la lectura, porque PostgreSQL no
 * permite quitar una columna reemplazando la vista.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE OR REPLACE VIEW per.v_servidor_publico WITH (security_invoker = true) AS '.$this->consulta(', d.uuid AS dependencia_uuid'));
    }

    public function down(): void
    {
        DB::statement('DROP VIEW per.v_servidor_publico');
        DB::statement('CREATE VIEW per.v_servidor_publico WITH (security_invoker = true) AS '.$this->consulta(''));
        DB::unprepared(<<<'SQL'
        DO $$ BEGIN
            IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'sede_lectura') THEN
                GRANT SELECT ON per.v_servidor_publico TO sede_lectura;
            END IF;
        END $$
        SQL);
    }

    /**
     * La consulta de la vista, con las columnas que se añadan al final.
     */
    private function consulta(string $columnasFinales): string
    {
        return <<<SQL
        SELECT p.uuid, p.nombres_apellidos, v.cargo, d.nombre AS dependencia,
               tv.nombre AS tipo_vinculacion, v.correo_institucional,
               v.telefono_institucional, v.desde, e.categoria, e.grado, e.codigo, e.valor{$columnasFinales}
          FROM per.persona p
          JOIN per.vinculacion v ON v.persona_id = p.id
          JOIN ent.dependencia d ON d.id = v.dependencia_id
          JOIN ref.tipos_vinculacion tv ON tv.id = v.tipo_vinculacion_id
          LEFT JOIN per.escala_salarial e ON e.id = v.escala_salarial_id
         WHERE p.fecha_publicacion IS NOT NULL AND p.retirado_en IS NULL
           AND v.fecha_publicacion IS NOT NULL AND v.retirado_en IS NULL
           AND (v.hasta IS NULL OR v.hasta >= CURRENT_DATE)
           AND d.retirado_en IS NULL
        SQL;
    }
};
