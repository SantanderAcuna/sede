<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2: normaliza el menú.
 *
 * - `menu_ubicaciones` replica el catálogo de `cms.ubicacion_menu` (F7).
 * - `menus` gana ámbito, ubicación, estado, flags de publicación y auditoría.
 * - `menu_role` sustituye el JSON `menus.roles`, con los roles de Spatie.
 *
 * La conversión del JSON se hace aquí para las bases que ya tienen menús; en una
 * base limpia el sembrador crea los registros ya normalizados. El JSON no se
 * elimina: la contracción queda para F7, cuando exista `cms.menu_item`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_ubicaciones', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->string('nombre', 120);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestampsTz();
        });

        foreach ([
            ['principal', 'Menú principal del encabezado', 1],
            ['topbar', 'Barra superior con enlace a GOV.CO', 2],
            ['menu_destacado', 'Menú destacado del encabezado', 3],
            ['lateral', 'Menú lateral de la sección', 4],
            ['migas', 'Migas de pan', 5],
            ['mapa_sitio', 'Índice del mapa del sitio', 6],
            ['pie', 'Enlaces del pie de página', 7],
        ] as [$codigo, $nombre, $orden]) {
            DB::table('menu_ubicaciones')->insert([
                'codigo' => $codigo,
                'nombre' => $nombre,
                'orden' => $orden,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('menus', function (Blueprint $table): void {
            $table->string('ambito', 10)->default('sitio')->after('tipo');
            $table->foreignId('ubicacion_id')->nullable()->after('ambito')->constrained('menu_ubicaciones')->restrictOnDelete();
            $table->boolean('activo')->default(true)->after('visible');
            $table->boolean('en_sitemap')->default(true)->after('activo');
            $table->boolean('en_mapa_sitio')->default(true)->after('en_sitemap');
            $table->string('icono', 80)->nullable()->after('en_mapa_sitio');
            $table->string('permiso', 120)->nullable()->after('icono');
            $table->timestampTz('retirado_en')->nullable()->after('permiso');
            $table->text('motivo_retiro')->nullable()->after('retirado_en');
            $table->foreignId('created_by')->nullable()->after('motivo_retiro')->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->index(['ambito', 'ubicacion_id', 'activo']);
            // El guardián de esquema exige índice explícito en toda FK.
            $table->index('ubicacion_id');
            $table->index('created_by');
            $table->index('updated_by');
        });

        Schema::create('menu_role', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->timestampsTz();
            $table->unique(['menu_id', 'role_id']);
            $table->index('role_id');
        });

        $principal = (int) DB::table('menu_ubicaciones')->where('codigo', 'principal')->value('id');
        $roles = Schema::hasTable('roles')
            ? DB::table('roles')->whereIn('name', ['admin', 'super-admin'])->pluck('id', 'name')
            : collect();

        DB::table('menus')->orderBy('id')->each(function (object $menu) use ($principal, $roles): void {
            $declarados = [];
            if (is_string($menu->roles) && $menu->roles !== '') {
                $decodificados = json_decode($menu->roles, true);
                if (is_array($decodificados)) {
                    $declarados = array_values(array_filter($decodificados, 'is_string'));
                }
            }

            $esPanel = in_array('panel', $declarados, true) || in_array('admin', $declarados, true);
            $esAdmin = in_array('admin', $declarados, true);

            DB::table('menus')->where('id', $menu->id)->update([
                'ambito' => $esPanel ? 'panel' : 'sitio',
                'ubicacion_id' => $principal,
                'activo' => (bool) $menu->visible,
                'en_sitemap' => ! $esPanel,
                'en_mapa_sitio' => ! $esPanel,
                'retirado_en' => null,
            ]);

            if ($esAdmin) {
                foreach (['admin', 'super-admin'] as $nombre) {
                    $idRol = $roles[$nombre] ?? null;
                    if ($idRol !== null) {
                        DB::table('menu_role')->insertOrIgnore([
                            'menu_id' => $menu->id,
                            'role_id' => $idRol,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('menu_role', function (Blueprint $table): void {
            $table->dropIndex(['role_id']);
        });
        Schema::dropIfExists('menu_role');

        Schema::table('menus', function (Blueprint $table): void {
            $table->dropForeign(['ubicacion_id']);
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropIndex(['ambito', 'ubicacion_id', 'activo']);
            $table->dropIndex(['ubicacion_id']);
            $table->dropIndex(['created_by']);
            $table->dropIndex(['updated_by']);
            $table->dropColumn([
                'ambito', 'ubicacion_id', 'activo', 'en_sitemap', 'en_mapa_sitio',
                'icono', 'permiso', 'retirado_en', 'motivo_retiro', 'created_by', 'updated_by',
            ]);
        });

        Schema::dropIfExists('menu_ubicaciones');
    }
};
