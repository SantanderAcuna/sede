<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo PQRSD, segundo incremento — lo que cuelga de una solicitud: sus anexos (guardados en
 * un disco privado; aquí sólo la ruta), la línea de eventos de estado que lee el seguimiento y
 * el acuse de recibo (matriz fila 252), con una sola fila por solicitud.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Idempotente, como la primera: `migrate:fresh` no borra el esquema `pqrsd`.
        if (Schema::hasTable('pqrsd.anexo')) {
            return;
        }

        Schema::create('pqrsd.anexo', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('solicitud_id')->constrained('pqrsd.solicitud')->cascadeOnDelete();
            $table->index('solicitud_id');
            $table->string('nombre_original', 255);
            $table->string('ruta', 255)->unique();
            $table->string('mime', 120);
            $table->unsignedInteger('tamano_bytes');
            $table->timestampsTz();
        });

        Schema::create('pqrsd.evento', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('solicitud_id')->constrained('pqrsd.solicitud')->cascadeOnDelete();
            $table->index('solicitud_id');
            $table->string('estado', 20);
            $table->timestampsTz();
        });
        DB::statement("ALTER TABLE pqrsd.evento ADD CONSTRAINT evento_estado_check CHECK (estado IN ('radicada','en_tramite','respondida','cerrada'))");

        Schema::create('pqrsd.acuse_recibo', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('solicitud_id')->unique()->constrained('pqrsd.solicitud')->cascadeOnDelete();
            $table->timestampTz('emitido_en');
            $table->boolean('enviado_por_correo')->default(false);
            $table->timestampsTz();
        });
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

        Schema::dropIfExists('pqrsd.acuse_recibo');
        Schema::dropIfExists('pqrsd.evento');
        Schema::dropIfExists('pqrsd.anexo');
    }
};
