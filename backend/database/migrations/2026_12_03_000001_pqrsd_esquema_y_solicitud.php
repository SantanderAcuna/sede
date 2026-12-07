<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo PQRSD, primer incremento — el esquema `pqrsd`, el contador de radicados y la solicitud.
 *
 * Sigue el modelo verificado (`pqrsd.solicitud`) con las convenciones de la sede: fechas con
 * zona, claves foráneas con índice y un CHECK en cada enumeración (guarda del esquema, archivo
 * 0007). El radicado es año + consecutivo; el contador por año se incrementa con un solo
 * `INSERT … ON CONFLICT … RETURNING`, que serializa las radicaciones concurrentes del mismo año
 * sin dejar huecos ni repetidos.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Fuera de desarrollo y pruebas no hay DROP: las solicitudes se conservan por ley y un `up()`
        // repetido no puede borrarlas. En local y en pruebas sí se rehace, porque `migrate:fresh`
        // solo limpia `public` y, sin esto, un cambio de forma obligaría a borrar `pqrsd` a mano.
        if (app()->environment(['local', 'testing'])) {
            DB::statement('DROP SCHEMA IF EXISTS pqrsd CASCADE');
        }
        DB::statement('CREATE SCHEMA IF NOT EXISTS pqrsd');

        if (Schema::hasTable('pqrsd.solicitud')) {
            return;
        }

        Schema::create('pqrsd.radicado_contador', function (Blueprint $table): void {
            $table->unsignedSmallInteger('anio')->primary();
            $table->unsignedInteger('ultimo')->default(0);
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();
        });

        Schema::create('pqrsd.solicitud', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('uuidv7()'));
            $table->unsignedSmallInteger('radicado_anio');
            $table->unsignedInteger('radicado_consecutivo');
            $table->unique(['radicado_anio', 'radicado_consecutivo']);
            $table->string('codigo_seguimiento', 24)->unique();
            $table->string('tipo', 30);
            $table->string('estado', 20)->default('radicada');
            $table->boolean('es_anonima')->default(false);
            $table->string('tipo_persona', 10)->nullable();
            $table->string('nombre_razon_social', 240)->nullable();
            $table->string('tipo_documento', 30)->nullable();
            $table->string('numero_documento', 30)->nullable();
            $table->string('correo', 240)->nullable();
            $table->string('telefono', 40)->nullable();
            $table->string('direccion', 240)->nullable();
            $table->string('barrio_vereda', 160)->nullable();
            $table->string('municipio', 160)->nullable();
            $table->string('pais', 80)->default('Colombia');
            $table->string('canal_respuesta', 15)->nullable();
            $table->foreignId('dependencia_id')->nullable()->constrained('ent.dependencia')->restrictOnDelete();
            $table->index('dependencia_id');
            $table->text('objeto');
            $table->unsignedSmallInteger('anexos_count')->default(0);
            $table->timestampTz('aceptacion_condiciones_en');
            $table->string('ip_origen', 45)->nullable();
            $table->timestampsTz();
            $table->index(['estado', 'created_at']);
        });

        DB::statement("ALTER TABLE pqrsd.solicitud ADD CONSTRAINT solicitud_tipo_check CHECK (tipo IN ('peticion','queja','reclamo','solicitud_informacion','sugerencia','denuncia','felicitacion'))");
        DB::statement("ALTER TABLE pqrsd.solicitud ADD CONSTRAINT solicitud_estado_check CHECK (estado IN ('radicada','en_tramite','respondida','cerrada'))");
        DB::statement("ALTER TABLE pqrsd.solicitud ADD CONSTRAINT solicitud_tipo_persona_check CHECK (tipo_persona IN ('natural','juridica'))");
        DB::statement("ALTER TABLE pqrsd.solicitud ADD CONSTRAINT solicitud_tipo_documento_check CHECK (tipo_documento IN ('cedula_ciudadania','cedula_extranjeria','nit','pasaporte','tarjeta_identidad'))");
        DB::statement("ALTER TABLE pqrsd.solicitud ADD CONSTRAINT solicitud_canal_respuesta_check CHECK (canal_respuesta IN ('correo','sms','certificado','aviso','fisico'))");
    }

    public function down(): void
    {
        // Fuera de local y pruebas el rollback no borra: las solicitudes se conservan por ley. El
        // `up()` es idempotente, así que volver a migrar después no falla.
        if (! app()->environment(['local', 'testing'])) {
            // Sin aviso, quien deshace un despliegue creería que el esquema se fue.
            Log::warning('pqrsd.rollback_conserva_datos', ['migracion' => basename(__FILE__)]);
            if (app()->runningInConsole()) {
                fwrite(STDERR, 'pqrsd: el rollback conserva las tablas y los datos fuera de local y pruebas ('.basename(__FILE__).').'.PHP_EOL);
            }

            return;
        }

        Schema::dropIfExists('pqrsd.solicitud');
        Schema::dropIfExists('pqrsd.radicado_contador');
        DB::statement('DROP SCHEMA IF EXISTS pqrsd');
    }
};
