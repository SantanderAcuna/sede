<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 3 — modelo mínimo de personas, vínculos y servidores públicos.
 *
 * Crea el esquema `per` con las tablas que necesita el directorio 1.5 y las hojas
 * de vida 1.14, más el vínculo con `users` y el responsable de dependencia.
 *
 * Privacidad: el número de documento se guarda cifrado y su hash permite buscar
 * sin descifrar. Las vistas públicas solo exponen columnas de lista blanca.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Incremento nuevo: se parte de un esquema limpio. En una base existente `per` aún no
        // tiene datos; el `DROP` evita dejar tablas huérfanas si una corrida anterior falló.
        DB::statement('DROP SCHEMA IF EXISTS per CASCADE');
        DB::statement('CREATE SCHEMA per');

        // Columnas puente que una corrida fallida pudo dejar fuera del esquema `per`.
        if (Schema::hasColumn('users', 'persona_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropForeign(['persona_id']);
                $table->dropUnique(['persona_id']);
                $table->dropIndex(['persona_id']);
                $table->dropColumn('persona_id');
            });
        }
        if (Schema::hasColumn('ent.dependencia', 'responsable_id')) {
            Schema::table('ent.dependencia', function (Blueprint $table): void {
                $table->dropForeign(['responsable_id']);
                $table->dropIndex(['responsable_id']);
                $table->dropColumn('responsable_id');
            });
        }
        DB::statement('DROP INDEX IF EXISTS dependencia_responsable_activo_unico');

        // Catálogos mínimos que el modelo objetivo tiene en `ref` y F1 aún no creó.
        if (! Schema::hasTable('ref.tipos_documento_identidad')) {
            Schema::create('ref.tipos_documento_identidad', function (Blueprint $table): void {
                $table->id();
                $table->string('codigo', 20)->unique();
                $table->string('nombre', 80);
                $table->unsignedSmallInteger('orden')->default(0);
                $table->boolean('esta_activo')->default(true);
                $table->timestampsTz();
            });
        }
        if (! Schema::hasTable('ref.tipos_vinculacion')) {
            Schema::create('ref.tipos_vinculacion', function (Blueprint $table): void {
                $table->id();
                $table->string('codigo', 40)->unique();
                $table->string('nombre', 120);
                $table->unsignedSmallInteger('orden')->default(0);
                $table->boolean('esta_activo')->default(true);
                $table->timestampsTz();
            });
        }
        if (! Schema::hasTable('ref.niveles_educativos')) {
            Schema::create('ref.niveles_educativos', function (Blueprint $table): void {
                $table->id();
                $table->string('codigo', 40)->unique();
                $table->string('nombre', 120);
                $table->unsignedSmallInteger('orden')->default(0);
                $table->boolean('esta_activo')->default(true);
                $table->timestampsTz();
            });
        }

        $ahora = now();
        DB::table('ref.tipos_documento_identidad')->insertOrIgnore([
            ['codigo' => 'CC', 'nombre' => 'Cédula de ciudadanía', 'orden' => 1, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'CE', 'nombre' => 'Cédula de extranjería', 'orden' => 2, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'NIT', 'nombre' => 'NIT', 'orden' => 3, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'PA', 'nombre' => 'Pasaporte', 'orden' => 4, 'created_at' => $ahora, 'updated_at' => $ahora],
        ]);
        DB::table('ref.tipos_vinculacion')->insertOrIgnore([
            ['codigo' => 'servidor_publico', 'nombre' => 'Servidor público', 'orden' => 1, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'contratista_prestacion_servicios', 'nombre' => 'Contratista de prestación de servicios', 'orden' => 2, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'trabajador_oficial', 'nombre' => 'Trabajador oficial', 'orden' => 3, 'created_at' => $ahora, 'updated_at' => $ahora],
        ]);
        DB::table('ref.niveles_educativos')->insertOrIgnore([
            ['codigo' => 'primaria', 'nombre' => 'Primaria', 'orden' => 1, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'bachillerato', 'nombre' => 'Bachillerato', 'orden' => 2, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'tecnico', 'nombre' => 'Técnico', 'orden' => 3, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'tecnologo', 'nombre' => 'Tecnólogo', 'orden' => 4, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'profesional', 'nombre' => 'Profesional', 'orden' => 5, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'especializacion', 'nombre' => 'Especialización', 'orden' => 6, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'maestria', 'nombre' => 'Maestría', 'orden' => 7, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'doctorado', 'nombre' => 'Doctorado', 'orden' => 8, 'created_at' => $ahora, 'updated_at' => $ahora],
        ]);

        Schema::create('per.persona', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('uuidv7()'));
            $table->foreignId('tipo_documento_id')->constrained('ref.tipos_documento_identidad')->restrictOnDelete();
            $table->index('tipo_documento_id');
            $table->text('numero_documento_cifrado');
            $table->char('documento_hash', 64)->unique();
            $table->string('nombres_apellidos', 250);
            $table->foreignId('departamento_nacimiento_id')->nullable()->constrained('ref.departamentos')->restrictOnDelete();
            $table->index('departamento_nacimiento_id');
            $table->string('ciudad_nacimiento', 120)->nullable();
            $table->boolean('es_pep')->default(false);
            $table->string('url_hoja_de_vida', 2048)->nullable();
            $table->timestampTz('fecha_publicacion')->nullable();
            $table->timestampTz('retirado_en')->nullable();
            $table->text('motivo_retiro')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index('created_by');
            $table->index('updated_by');
            $table->timestampsTz();
        });

        Schema::create('per.escala_salarial', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('uuidv7()'));
            $table->string('codigo', 40)->unique();
            $table->string('grado', 20)->nullable();
            $table->string('categoria', 60)->nullable();
            $table->decimal('valor', 14, 2)->nullable();
            $table->timestampTz('fecha_publicacion')->nullable();
            $table->timestampTz('retirado_en')->nullable();
            $table->text('motivo_retiro')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index('created_by');
            $table->index('updated_by');
            $table->timestampsTz();
        });

        Schema::create('per.vinculacion', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('uuidv7()'));
            $table->foreignId('persona_id')->constrained('per.persona')->restrictOnDelete();
            $table->index('persona_id');
            $table->foreignId('dependencia_id')->constrained('ent.dependencia')->restrictOnDelete();
            $table->index('dependencia_id');
            $table->foreignId('tipo_vinculacion_id')->constrained('ref.tipos_vinculacion')->restrictOnDelete();
            $table->index('tipo_vinculacion_id');
            $table->string('cargo', 200);
            $table->string('correo_institucional', 254)->nullable();
            $table->string('telefono_institucional', 30)->nullable();
            $table->foreignId('escala_salarial_id')->nullable()->constrained('per.escala_salarial')->restrictOnDelete();
            $table->index('escala_salarial_id');
            $table->date('desde');
            $table->date('hasta')->nullable();
            $table->string('acto', 200)->nullable();
            $table->timestampTz('fecha_publicacion')->nullable();
            $table->timestampTz('retirado_en')->nullable();
            $table->text('motivo_retiro')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index('created_by');
            $table->index('updated_by');
            $table->timestampsTz();
            $table->unique(['persona_id', 'cargo', 'desde']);
        });

        DB::statement('ALTER TABLE per.vinculacion ADD CONSTRAINT ck_vinculacion_fechas CHECK (hasta IS NULL OR hasta >= desde)');

        Schema::create('per.formacion_academica', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('uuidv7()'));
            $table->foreignId('persona_id')->constrained('per.persona')->cascadeOnDelete();
            $table->index('persona_id');
            $table->foreignId('nivel_educativo_id')->constrained('ref.niveles_educativos')->restrictOnDelete();
            $table->index('nivel_educativo_id');
            $table->string('titulo', 250)->nullable();
            $table->string('institucion', 250)->nullable();
            $table->unsignedSmallInteger('anio')->nullable();
            $table->timestampTz('fecha_publicacion')->nullable();
            $table->timestampTz('retirado_en')->nullable();
            $table->text('motivo_retiro')->nullable();
            $table->timestampsTz();
        });

        Schema::create('per.experiencia_laboral', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('uuidv7()'));
            $table->foreignId('persona_id')->constrained('per.persona')->cascadeOnDelete();
            $table->index('persona_id');
            $table->string('entidad', 250)->nullable();
            $table->string('cargo', 200)->nullable();
            $table->date('desde')->nullable();
            $table->date('hasta')->nullable();
            $table->timestampTz('fecha_publicacion')->nullable();
            $table->timestampTz('retirado_en')->nullable();
            $table->text('motivo_retiro')->nullable();
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE per.experiencia_laboral ADD CONSTRAINT ck_experiencia_fechas CHECK (hasta IS NULL OR desde IS NULL OR hasta >= desde)');

        Schema::create('per.vinculacion_contrato', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('uuidv7()'));
            $table->foreignId('vinculacion_id')->unique()->constrained('per.vinculacion')->cascadeOnDelete();
            $table->text('objeto');
            $table->decimal('valor_total', 14, 2)->nullable();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->timestampTz('fecha_publicacion')->nullable();
            $table->timestampTz('retirado_en')->nullable();
            $table->text('motivo_retiro')->nullable();
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE per.vinculacion_contrato ADD CONSTRAINT ck_contrato_fechas CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio)');
        DB::statement('ALTER TABLE per.vinculacion_contrato ADD CONSTRAINT ck_contrato_valor CHECK (valor_total IS NULL OR valor_total >= 0)');

        Schema::create('per.hoja_vida_publicada', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('uuidv7()'));
            $table->foreignId('persona_id')->constrained('per.persona')->restrictOnDelete();
            $table->index('persona_id');
            $table->string('cargo_aspirado', 200);
            $table->string('proceso', 250)->nullable();
            $table->string('documento_url', 2048)->nullable();
            $table->string('correo_comentarios', 254);
            $table->timestampTz('fecha_publicacion')->nullable();
            $table->timestampTz('fecha_retiro')->nullable();
            $table->timestampsTz();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('persona_id')->nullable()->unique()->after('id')->constrained('per.persona')->nullOnDelete();
            $table->index('persona_id');
        });

        Schema::table('ent.dependencia', function (Blueprint $table): void {
            $table->foreignId('responsable_id')->nullable()->after('responsable_cargo')->constrained('users')->nullOnDelete();
            $table->index('responsable_id');
        });
        DB::statement('CREATE UNIQUE INDEX dependencia_responsable_activo_unico ON ent.dependencia (responsable_id) WHERE responsable_id IS NOT NULL AND retirado_en IS NULL');

        // Vistas públicas con lista blanca. `security_invoker` respeta los privilegios base.
        DB::statement(<<<'SQL'
        CREATE VIEW per.v_servidor_publico WITH (security_invoker = true) AS
        SELECT p.uuid, p.nombres_apellidos, v.cargo, d.nombre AS dependencia,
               tv.nombre AS tipo_vinculacion, v.correo_institucional,
               v.telefono_institucional, v.desde, e.categoria, e.grado, e.codigo, e.valor
          FROM per.persona p
          JOIN per.vinculacion v ON v.persona_id = p.id
          JOIN ent.dependencia d ON d.id = v.dependencia_id
          JOIN ref.tipos_vinculacion tv ON tv.id = v.tipo_vinculacion_id
          LEFT JOIN per.escala_salarial e ON e.id = v.escala_salarial_id
         WHERE p.fecha_publicacion IS NOT NULL AND p.retirado_en IS NULL
           AND v.fecha_publicacion IS NOT NULL AND v.retirado_en IS NULL
           AND (v.hasta IS NULL OR v.hasta >= CURRENT_DATE)
           AND d.retirado_en IS NULL
        SQL);
        DB::statement(<<<'SQL'
        CREATE VIEW per.v_hoja_vida_publica WITH (security_invoker = true) AS
        SELECT h.uuid, p.nombres_apellidos, h.cargo_aspirado, h.proceso,
               h.fecha_publicacion, h.documento_url, h.correo_comentarios
          FROM per.hoja_vida_publicada h
          JOIN per.persona p ON p.id = h.persona_id
         WHERE h.fecha_publicacion IS NOT NULL
           AND (h.fecha_retiro IS NULL OR h.fecha_retiro >= CURRENT_DATE)
           AND p.retirado_en IS NULL
        SQL);

        $this->privilegios();
    }

    private function privilegios(): void
    {
        DB::unprepared(<<<'SQL'
        DO $$
        BEGIN
            IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'sede_app') THEN
                GRANT USAGE ON SCHEMA per TO sede_app, sede_lectura;
                GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA per TO sede_app;
                GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA per TO sede_app;
                REVOKE ALL ON ALL TABLES IN SCHEMA per FROM sede_lectura;
                GRANT SELECT ON per.v_servidor_publico, per.v_hoja_vida_publica TO sede_lectura;
            END IF;
        END $$;
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS per.v_hoja_vida_publica');
        DB::statement('DROP VIEW IF EXISTS per.v_servidor_publico');
        DB::statement('DROP INDEX IF EXISTS dependencia_responsable_activo_unico');

        Schema::table('ent.dependencia', function (Blueprint $table): void {
            $table->dropForeign(['responsable_id']);
            $table->dropIndex(['responsable_id']);
            $table->dropColumn('responsable_id');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['persona_id']);
            $table->dropUnique(['persona_id']);
            $table->dropIndex(['persona_id']);
            $table->dropColumn('persona_id');
        });

        Schema::dropIfExists('per.hoja_vida_publicada');
        Schema::dropIfExists('per.vinculacion_contrato');
        Schema::dropIfExists('per.experiencia_laboral');
        Schema::dropIfExists('per.formacion_academica');
        Schema::dropIfExists('per.vinculacion');
        Schema::dropIfExists('per.escala_salarial');
        Schema::dropIfExists('per.persona');
        DB::statement('DROP SCHEMA IF EXISTS per CASCADE');
        // Los catálogos `ref` nuevos se conservan: otros incrementos pueden usarlos.
    }
};
