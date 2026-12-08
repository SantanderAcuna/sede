<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\Cms\Idioma;
use App\Models\Cms\Sitio;
use App\Models\Entidad;
use Database\Seeders\SedeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * El despliegue siembra el sitio principal del CMS.
 *
 * Las migraciones crean el esquema `cms` y sus catálogos, pero no la fila del sitio: sin ella el panel dice «Aún no
 * hay un sitio», no se puede crear ninguna página y la lectura pública responde 404. Como `SedeSeeder` corre en cada
 * despliegue, el sembrador tiene que poder repetirse sin duplicar el sitio ni pisar lo que la persona editora cambió.
 */
final class CmsSitioSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_siembra_crea_el_sitio_principal_de_la_entidad_titular(): void
    {
        $this->seed(SedeSeeder::class);

        $entidad = Entidad::query()->raiz()->firstOrFail();
        $sitios = Sitio::query()->get();

        $this->assertCount(1, $sitios, 'Debe haber exactamente un sitio tras la siembra.');
        $sitio = $sitios->firstOrFail();
        $this->assertSame($entidad->id, $sitio->entidad_id);
        $this->assertNull($sitio->dependencia_id, 'El sitio principal no es un micrositio.');
        $this->assertSame('principal', DB::table('cms.tipo_sitio')->where('id', $sitio->tipo_sitio_id)->value('codigo'));
        $this->assertSame('es-CO', Idioma::query()->findOrFail($sitio->idioma_principal_id)->codigo);
        $this->assertTrue($sitio->activo);
        $this->assertNotSame('', $sitio->nombre);
        $this->assertSame((string) $entidad->dominio, $sitio->url_base);
        $this->assertSame(parse_url((string) $entidad->dominio, PHP_URL_HOST), $sitio->dominio_principal);
    }

    public function test_repetir_la_siembra_no_duplica_el_sitio_ni_pisa_lo_editado(): void
    {
        $this->seed(SedeSeeder::class);
        Sitio::query()->firstOrFail()->update(['nombre' => 'Nombre elegido por la persona editora']);

        $this->seed(SedeSeeder::class);

        $this->assertSame(1, Sitio::query()->count());
        $this->assertSame('Nombre elegido por la persona editora', Sitio::query()->firstOrFail()->nombre);
    }

    public function test_con_el_sitio_sembrado_el_mapa_responde_vacio_y_el_menu_trae_el_migrado(): void
    {
        $this->seed(SedeSeeder::class);

        // Aún no hay páginas publicadas: el mapa responde vacío y no 404.
        $this->getJson('/api/v1/cms/principal/mapa')->assertOk()->assertJsonPath('data', []);
        // El despliegue copia el menú del sitio al CMS (F7.7): el menú principal ya no está vacío.
        $this->getJson('/api/v1/cms/principal/menus/principal')->assertOk()->assertJsonPath('data.0.etiqueta', 'Inicio');
    }
}
