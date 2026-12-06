<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F9 · Transparencia — documentos publicables de las diez subsecciones de la Ley 1712.
 *
 * Crea el catálogo `ref.tipos_documento_publicable` (los quince tipos de la Resolución 1519 de 2020,
 * Anexo 2, §2.4.1 y §2.4.2) y el esquema `doc` con `doc.documento`, que es el modelo del paquete
 * ampliado solo con lo que la ley exige para clasificar: `slug`, `subseccion`, `fecha_documento` y
 * `formato_abierto`. El flujo editorial de cinco estados, las versiones y los metadatos son del CMS (F7).
 *
 * El archivo no vive aquí: `file_media` centraliza todas las cargas del sistema, así que el documento lo
 * referencia por uuid con ON DELETE RESTRICT, igual que las fotos de dependencias y personas. Un documento
 * también puede apuntar a una dirección externa (`url_externa`) cuando la entidad no aloja el archivo.
 *
 * Publicación: igual que `per.*`, un documento es público cuando tiene `fecha_publicacion` y no tiene
 * `retirado_en`. El rol de lectura solo ve la vista `doc.v_documento_publico`.
 */
return new class extends Migration
{
    private const FUENTE_LEGAL = 'Res.1519/2020 Anexo 2 §2.4.1 y §2.4.2';

    /** @var array<string, string> Código del tipo → nombre visible, en el orden del paquete. */
    private const TIPOS = [
        'informe' => 'Informe',
        'plan' => 'Plan',
        'manual' => 'Manual',
        'formato' => 'Formato o formulario',
        'protocolo' => 'Protocolo',
        'acto_administrativo' => 'Acto administrativo',
        'acta' => 'Acta',
        'pliego' => 'Pliego o modelo de contrato',
        'organigrama' => 'Organigrama',
        'mapa_proceso' => 'Mapa o carta de proceso',
        'guia' => 'Guía',
        'politica' => 'Política',
        'certificado' => 'Certificado',
        'norma' => 'Norma',
        'otro' => 'Otro',
    ];

    public function up(): void
    {
        $this->crearCatalogoDeTipos();

        // `migrate:fresh` solo borra las tablas de `public`: sin este DROP, un esquema que sobrevivió a una
        // corrida anterior haría fallar el CREATE. El esquema es nuevo y aún no tiene datos que conservar.
        DB::statement('DROP SCHEMA IF EXISTS doc CASCADE');
        DB::statement('CREATE SCHEMA doc');

        Schema::create('doc.documento', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('uuidv7()'));
            $table->string('slug', 200)->unique();
            $table->string('titulo', 300);
            $table->text('descripcion')->nullable();
            $table->foreignId('tipo_id')->constrained('ref.tipos_documento_publicable')->restrictOnDelete();
            $table->index('tipo_id');
            $table->unsignedSmallInteger('subseccion');
            $table->date('fecha_documento')->nullable();
            $table->boolean('formato_abierto')->default(false);
            $table->foreignUuid('archivo_uuid')->nullable()->constrained('file_media', 'uuid')->restrictOnDelete();
            $table->string('url_externa', 2048)->nullable();
            $table->timestampTz('fecha_publicacion')->nullable();
            $table->timestampTz('retirado_en')->nullable();
            $table->text('motivo_retiro')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index('created_by');
            $table->index('updated_by');
            $table->timestampsTz();

            $table->index(['subseccion', 'fecha_publicacion']);
        });

        DB::statement('ALTER TABLE doc.documento ADD CONSTRAINT documento_subseccion_valida CHECK (subseccion BETWEEN 1 AND 10)');
        DB::statement('ALTER TABLE doc.documento ADD CONSTRAINT documento_tiene_origen CHECK (archivo_uuid IS NOT NULL OR url_externa IS NOT NULL)');

        DB::statement(<<<'SQL'
        CREATE VIEW doc.v_documento_publico WITH (security_invoker = true) AS
        SELECT d.uuid, d.slug, d.titulo, d.descripcion, t.codigo AS tipo_codigo, t.nombre AS tipo_nombre,
               d.subseccion, d.fecha_documento, EXTRACT(YEAR FROM d.fecha_documento)::int AS vigencia,
               d.formato_abierto, d.archivo_uuid, d.url_externa, d.fecha_publicacion
          FROM doc.documento d
          JOIN ref.tipos_documento_publicable t ON t.id = d.tipo_id
         WHERE d.fecha_publicacion IS NOT NULL AND d.retirado_en IS NULL
        SQL);

        $this->privilegios();
    }

    private function crearCatalogoDeTipos(): void
    {
        if (! Schema::hasTable('ref.tipos_documento_publicable')) {
            Schema::create('ref.tipos_documento_publicable', function (Blueprint $table): void {
                $table->id();
                $table->string('codigo', 40)->unique();
                $table->string('nombre', 200);
                $table->text('descripcion')->nullable();
                $table->unsignedSmallInteger('orden')->default(0);
                $table->boolean('esta_activo')->default(true);
                $table->string('fuente_legal', 300)->nullable();
            });
        }

        $orden = 0;
        foreach (self::TIPOS as $codigo => $nombre) {
            DB::table('ref.tipos_documento_publicable')->insertOrIgnore([
                'codigo' => $codigo,
                'nombre' => $nombre,
                'orden' => ++$orden,
                'fuente_legal' => self::FUENTE_LEGAL,
            ]);
        }
    }

    private function privilegios(): void
    {
        DB::unprepared(<<<'SQL'
        DO $$
        BEGIN
            IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'sede_app') THEN
                GRANT USAGE ON SCHEMA doc TO sede_app, sede_lectura;
                GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA doc TO sede_app;
                GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA doc TO sede_app;
                REVOKE ALL ON ALL TABLES IN SCHEMA doc FROM sede_lectura;
                GRANT SELECT ON doc.v_documento_publico TO sede_lectura;
                GRANT SELECT ON ref.tipos_documento_publicable TO sede_lectura;
                GRANT SELECT, INSERT, UPDATE, DELETE ON ref.tipos_documento_publicable TO sede_app;
                GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA ref TO sede_app;
            END IF;
        END $$;
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS doc.v_documento_publico');
        Schema::dropIfExists('doc.documento');
        DB::statement('DROP SCHEMA IF EXISTS doc CASCADE');
        // El catálogo `ref.tipos_documento_publicable` se conserva: otros módulos de F9 lo usan.
    }
};
