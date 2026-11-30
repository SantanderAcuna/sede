<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1, primer incremento — arquitectura D-10: 24 esquemas en migraciones Laravel.
 *
 * - Crea los esquemas `ent` y `ref`.
 * - Mueve `entidads` (public) a `ent.entidad`, con jerarquía, publicación y auditoría.
 * - Crea los catálogos `ref.departamentos` y `ref.municipios` (DANE, códigos como texto).
 * - Deja `uuid` NOT NULL y una sola raíz.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Idempotencia: una corrida fallida anterior puede dejar objetos en los esquemas.
        DB::statement('DROP SCHEMA IF EXISTS ent CASCADE');
        DB::statement('DROP SCHEMA IF EXISTS ref CASCADE');
        DB::statement('CREATE SCHEMA ent');
        DB::statement('CREATE SCHEMA ref');

        if (Schema::hasTable('entidads')) {
            DB::statement('ALTER TABLE public.entidads SET SCHEMA ent');
            DB::statement('ALTER TABLE ent.entidads RENAME TO entidad');
        } elseif (Schema::hasTable('public.entidades')) {
            DB::statement('ALTER TABLE public.entidades SET SCHEMA ent');
            DB::statement('ALTER TABLE ent.entidades RENAME TO entidad');
        }

        Schema::table('ent.entidad', function (Blueprint $table): void {
            $table->foreignId('entidad_padre_id')->nullable()->after('id')
                ->constrained('ent.entidad')->restrictOnDelete();
            $table->index('entidad_padre_id');

            $table->text('mision')->nullable()->after('dominio');
            $table->text('vision')->nullable()->after('mision');
            $table->timestampTz('fecha_publicacion')->nullable();
            $table->timestampTz('retirado_en')->nullable();
            $table->text('motivo_retiro')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
        });

        DB::statement('UPDATE ent.entidad SET uuid = gen_random_uuid() WHERE uuid IS NULL');
        DB::statement('ALTER TABLE ent.entidad ALTER COLUMN uuid SET NOT NULL');
        // Una sola entidad raíz (la Alcaldía).
        DB::statement('CREATE UNIQUE INDEX entidad_raiz_unica ON ent.entidad ((1)) WHERE entidad_padre_id IS NULL');

        Schema::create('ref.departamentos', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 2)->unique();
            $table->string('nombre', 120);
            $table->text('descripcion')->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('esta_activo')->default(true);
            $table->string('fuente_legal', 240)->nullable();
            $table->timestampsTz();
        });

        Schema::create('ref.municipios', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 5)->unique();
            $table->string('nombre', 120);
            $table->text('descripcion')->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('esta_activo')->default(true);
            $table->string('fuente_legal', 240)->nullable();
            $table->foreignId('departamento_id')->constrained('ref.departamentos')->restrictOnDelete();
            $table->index('departamento_id');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ref.municipios');
        Schema::dropIfExists('ref.departamentos');

        DB::statement('DROP INDEX IF EXISTS entidad_raiz_unica');

        Schema::table('ent.entidad', function (Blueprint $table): void {
            $table->dropForeign(['entidad_padre_id']);
            $table->dropIndex(['entidad_padre_id']);
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropColumn([
                'entidad_padre_id', 'mision', 'vision',
                'fecha_publicacion', 'retirado_en', 'motivo_retiro', 'created_by', 'updated_by',
            ]);
        });

        DB::statement('ALTER TABLE ent.entidad SET SCHEMA public');
        DB::statement('ALTER TABLE public.entidad RENAME TO entidads');

        DB::statement('DROP SCHEMA IF EXISTS ent');
        DB::statement('DROP SCHEMA IF EXISTS ref');
    }
};
