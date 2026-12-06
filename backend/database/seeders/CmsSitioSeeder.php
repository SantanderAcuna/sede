<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Cms\Idioma;
use App\Models\Cms\Sitio;
use App\Models\Entidad;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sitio principal del CMS.
 *
 * Las migraciones crean el esquema `cms` y sus catálogos, pero no el sitio: sin él el panel no puede crear ninguna
 * página y la lectura pública responde 404. Se crea una sola vez, ligado a la entidad titular, con su nombre y su
 * dominio. Corre en cada despliegue, así que si el sitio ya existe no se toca: lo que la persona editora haya
 * cambiado no se pisa.
 */
final class CmsSitioSeeder extends Seeder
{
    public function run(): void
    {
        $entidad = Entidad::query()->raiz()->first();
        $dominio = $entidad === null ? '' : trim((string) $entidad->dominio);
        if ($entidad === null || $dominio === '') {
            return;
        }

        if (Sitio::query()->where('entidad_id', $entidad->id)->whereNull('dependencia_id')->exists()) {
            return;
        }

        Sitio::create([
            'entidad_id' => $entidad->id,
            'tipo_sitio_id' => (int) DB::table('cms.tipo_sitio')->where('codigo', 'principal')->value('id'),
            'nombre' => $entidad->nombre,
            'dominio_principal' => parse_url($dominio, PHP_URL_HOST) ?: null,
            'idioma_principal_id' => (int) Idioma::query()->where('codigo', Idioma::CODIGO_POR_OMISION)->value('id'),
            'url_base' => $dominio,
        ]);
    }
}
