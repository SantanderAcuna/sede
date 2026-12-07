<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1, segundo incremento — `public.dependencias` → `ent.dependencia`.
 *
 * - Jerarquía: entidad, padre, código, nivel, funciones, responsable.
 * - Trigger: misma entidad, anticiclos y profundidad ≤ 5.
 * - `uuid` NOT NULL, publicación y auditoría.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE public.dependencias SET SCHEMA ent');
        DB::statement('ALTER TABLE ent.dependencias RENAME TO dependencia');

        Schema::table('ent.dependencia', function (Blueprint $table): void {
            $table->uuid('uuid')->nullable()->after('id');
            $table->foreignId('entidad_id')->nullable()->after('uuid')
                ->constrained('ent.entidad')->restrictOnDelete();
            $table->index('entidad_id');
            $table->foreignId('dependencia_padre_id')->nullable()->after('entidad_id')
                ->constrained('ent.dependencia')->restrictOnDelete();
            $table->index('dependencia_padre_id');

            $table->string('codigo', 40)->nullable();
            $table->unsignedSmallInteger('nivel_jerarquia')->default(1);
            $table->string('extension', 20)->nullable();
            $table->string('correo', 240)->nullable();
            $table->text('funciones')->nullable();
            $table->string('responsable_nombre', 200)->nullable();
            $table->string('responsable_cargo', 200)->nullable();
            $table->timestampTz('fecha_publicacion')->nullable();
            $table->timestampTz('retirado_en')->nullable();
            $table->text('motivo_retiro')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
        });

        DB::statement('UPDATE ent.dependencia SET uuid = gen_random_uuid() WHERE uuid IS NULL');
        DB::statement('ALTER TABLE ent.dependencia ALTER COLUMN uuid SET NOT NULL');
        DB::statement('ALTER TABLE ent.dependencia ALTER COLUMN uuid SET DEFAULT uuidv7()');
        DB::statement('UPDATE ent.dependencia SET entidad_id = (SELECT id FROM ent.entidad ORDER BY id LIMIT 1) WHERE entidad_id IS NULL');
        DB::statement('ALTER TABLE ent.dependencia ADD CONSTRAINT ck_dependencia_no_autopadre CHECK (id <> dependencia_padre_id)');

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION ent.validar_dependencia() RETURNS trigger AS $$
            DECLARE
                entidad_padre bigint;
                actual bigint;
                nivel smallint := 1;
            BEGIN
                IF NEW.dependencia_padre_id IS NULL THEN
                    RETURN NEW;
                END IF;

                SELECT entidad_id INTO entidad_padre FROM ent.dependencia WHERE id = NEW.dependencia_padre_id;
                IF NOT FOUND THEN
                    RETURN NEW;
                END IF;

                IF NEW.entidad_id IS NOT NULL AND entidad_padre IS NOT NULL AND entidad_padre <> NEW.entidad_id THEN
                    RAISE EXCEPTION 'La dependencia y su padre deben pertenecer a la misma entidad';
                END IF;

                actual := NEW.dependencia_padre_id;
                WHILE actual IS NOT NULL LOOP
                    IF actual = NEW.id THEN
                        RAISE EXCEPTION 'Ciclo detectado en la jerarquía de dependencias';
                    END IF;
                    nivel := nivel + 1;
                    IF nivel > 5 THEN
                        RAISE EXCEPTION 'La jerarquía de dependencias no puede superar 5 niveles';
                    END IF;
                    SELECT dependencia_padre_id INTO actual FROM ent.dependencia WHERE id = actual;
                END LOOP;

                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER trg_dependencia_jerarquia
                BEFORE INSERT OR UPDATE OF dependencia_padre_id, entidad_id ON ent.dependencia
                FOR EACH ROW EXECUTE FUNCTION ent.validar_dependencia();
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS trg_dependencia_jerarquia ON ent.dependencia');
        DB::statement('DROP FUNCTION IF EXISTS ent.validar_dependencia()');
        DB::statement('ALTER TABLE ent.dependencia DROP CONSTRAINT IF EXISTS ck_dependencia_no_autopadre');

        Schema::table('ent.dependencia', function (Blueprint $table): void {
            $table->dropForeign(['entidad_id']);
            $table->dropIndex(['entidad_id']);
            $table->dropForeign(['dependencia_padre_id']);
            $table->dropIndex(['dependencia_padre_id']);
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropColumn([
                'uuid', 'entidad_id', 'dependencia_padre_id', 'codigo', 'nivel_jerarquia',
                'extension', 'correo', 'funciones', 'responsable_nombre', 'responsable_cargo',
                'fecha_publicacion', 'retirado_en', 'motivo_retiro', 'created_by', 'updated_by',
            ]);
        });

        DB::statement('ALTER TABLE ent.dependencia SET SCHEMA public');
        DB::statement('ALTER TABLE public.dependencia RENAME TO dependencias');
    }
};
