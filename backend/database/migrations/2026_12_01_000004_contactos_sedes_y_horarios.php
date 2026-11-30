<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1, tercer incremento — contactos, sedes y horarios en `ent` y catálogos en `ref`.
 *
 * Sigue el modelo verificado: `ent.contacto`, `ent.sede`, `ent.horario_atencion`,
 * `ref.tipos_contacto` y `ref.redes_sociales`. Las redes del pie viven en el CMS (F7);
 * aquí no se duplican.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ref.tipos_contacto', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->string('nombre', 120);
            $table->text('descripcion')->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('esta_activo')->default(true);
            $table->string('fuente_legal', 240)->nullable();
            $table->timestampsTz();
        });

        Schema::create('ref.redes_sociales', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->string('nombre', 120);
            $table->text('descripcion')->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('esta_activo')->default(true);
            $table->string('fuente_legal', 240)->nullable();
            $table->timestampsTz();
        });

        $ahora = now();
        DB::table('ref.tipos_contacto')->insert([
            ['codigo' => 'telefono', 'nombre' => 'Teléfono', 'orden' => 0, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'celular', 'nombre' => 'Celular', 'orden' => 1, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'whatsapp', 'nombre' => 'WhatsApp', 'orden' => 2, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'correo', 'nombre' => 'Correo electrónico', 'orden' => 3, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'fax', 'nombre' => 'Fax', 'orden' => 4, 'created_at' => $ahora, 'updated_at' => $ahora],
        ]);

        DB::table('ref.redes_sociales')->insert([
            ['codigo' => 'facebook', 'nombre' => 'Facebook', 'orden' => 0, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'instagram', 'nombre' => 'Instagram', 'orden' => 1, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'x', 'nombre' => 'X', 'orden' => 2, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'youtube', 'nombre' => 'YouTube', 'orden' => 3, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'linkedin', 'nombre' => 'LinkedIn', 'orden' => 4, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'tiktok', 'nombre' => 'TikTok', 'orden' => 5, 'created_at' => $ahora, 'updated_at' => $ahora],
        ]);

        Schema::create('ent.sede', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('uuidv7()'));
            $table->foreignId('entidad_id')->constrained('ent.entidad')->cascadeOnDelete();
            $table->index('entidad_id');
            $table->string('nombre', 160)->nullable();
            $table->string('direccion', 240);
            $table->foreignId('departamento_id')->nullable()->constrained('ref.departamentos')->restrictOnDelete();
            $table->index('departamento_id');
            $table->foreignId('municipio_id')->nullable()->constrained('ref.municipios')->restrictOnDelete();
            $table->index('municipio_id');
            $table->string('corregimiento', 160)->nullable();
            $table->string('telefono', 40)->nullable();
            $table->string('correo', 240)->nullable();
            $table->string('codigo_postal', 20)->nullable();
            $table->boolean('es_principal')->default(false);
            $table->timestampTz('fecha_publicacion')->nullable();
            $table->timestampTz('retirado_en')->nullable();
            $table->text('motivo_retiro')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });
        DB::statement('CREATE UNIQUE INDEX sede_principal_unica ON ent.sede (entidad_id) WHERE es_principal');

        Schema::create('ent.contacto', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('uuidv7()'));
            $table->foreignId('tipo_contacto_id')->constrained('ref.tipos_contacto')->restrictOnDelete();
            $table->index('tipo_contacto_id');
            $table->string('valor', 240);
            $table->string('prefijo_pais', 6)->nullable();
            $table->string('canal', 40)->nullable();
            $table->foreignId('sede_id')->nullable()->constrained('ent.sede')->nullOnDelete();
            $table->index('sede_id');
            $table->foreignId('dependencia_id')->nullable()->constrained('ent.dependencia')->nullOnDelete();
            $table->index('dependencia_id');
            $table->timestampTz('fecha_publicacion')->nullable();
            $table->timestampTz('retirado_en')->nullable();
            $table->text('motivo_retiro')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });
        Schema::create('ent.horario_atencion', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('uuidv7()'));
            $table->foreignId('sede_id')->constrained('ent.sede')->cascadeOnDelete();
            $table->index('sede_id');
            $table->unsignedTinyInteger('dia_semana');
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->timestampTz('fecha_publicacion')->nullable();
            $table->timestampTz('retirado_en')->nullable();
            $table->text('motivo_retiro')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE ent.horario_atencion ADD CONSTRAINT ck_horario_dia_semana CHECK (dia_semana BETWEEN 1 AND 7)');
        DB::statement('ALTER TABLE ent.horario_atencion ADD CONSTRAINT ck_horario_horas CHECK (hora_inicio < hora_fin)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS ent.sede_principal_unica');

        Schema::dropIfExists('ent.horario_atencion');
        Schema::dropIfExists('ent.contacto');
        Schema::dropIfExists('ent.sede');
        Schema::dropIfExists('ref.redes_sociales');
        Schema::dropIfExists('ref.tipos_contacto');
    }
};
