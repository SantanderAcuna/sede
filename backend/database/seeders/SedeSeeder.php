<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Los datos institucionales de la Sede, en el orden en que se necesitan.
 *
 * # Por qué existe este sembrador y no basta `DatabaseSeeder`
 *
 * `DatabaseSeeder` es el punto de entrada de Laravel y lo ejecuta
 * `migrate:fresh --seed` —lo que corre `make preparar`— en desarrollo. Pero el
 * servidor no debe ejecutar «el sembrador por defecto»: si mañana alguien añade
 * a `DatabaseSeeder` un dato de desarrollo, ese dato viaja a producción sin que
 * nadie lo note. El despliegue nombra a **este** sembrador por su clase
 * (`db:seed --class=SedeSeeder`), así que lo que se siembra en el servidor está
 * escrito aquí y en ningún otro sitio.
 *
 * # Por qué faltaba el menú
 *
 * `MenuSeeder` existía desde el principio y **no lo llamaba nadie**: se
 * comprobó que la única aparición de su nombre en todo el backend era su propia
 * declaración de clase. El efecto medido, tras `migrate:fresh --seed`:
 * `menus: 0`, con la tabla vacía y el endpoint `GET /api/v1/identidad/menu`
 * devolviendo nada —incluido el ítem «Trámites y servicios»—. Un sembrador
 * huérfano es peor que no tenerlo: parece que el menú se siembra.
 *
 * # Por qué el orden es este
 *
 *   - `Entidad` primero: alimenta la cabecera y el pie, y no depende de nada.
 *   - `Menu` después: sus roles viajan como texto en la propia fila, así que no
 *     dependen de que existan los roles, pero se siembran antes que el usuario
 *     para que el panel tenga menú en su primer arranque.
 *   - `Tramite`: el catálogo, la operación más pesada.
 *   - `SuperAdmin` al final: es la cuenta que concede permisos, así que va
 *     cuando ya hay algo que administrar.
 *
 * **Los cuatro son idempotentes**, y eso no es un adorno: este sembrador corre
 * en cada despliegue. `TramiteSeeder` respeta lo que haya corregido una persona
 * y no lo pisa; `Entidad` y `SuperAdmin` usan `updateOrCreate`; y `Menu` también
 * desde que se corrigió —antes creaba filas a ciegas y sembrar dos veces dejaba
 * el menú duplicado—.
 */
final class SedeSeeder extends Seeder
{
    public function run(): void
    {
        // Los catálogos territoriales viajan con la siembra: sin ellos, los
        // selectores de departamento y ciudad del panel quedan vacíos. El
        // comando es idempotente y se salta la carga si ya hay datos.
        if (DB::table('ref.departamentos')->count() === 0) {
            Artisan::call('divipola:importar');
        }

        $this->call(EntidadSeeder::class);
        // Antes de los trámites: `TramiteSeeder` asigna la dependencia por su nombre oficial.
        $this->call(EstructuraOrganizacionalSeeder::class);
        $this->call(ResponsablesSeeder::class);
        $this->call(ContenidoOficialSeeder::class);
        $this->call(MenuUbicacionSeeder::class);
        $this->call(PoliticaSeeder::class);
        $this->call(TramiteSeeder::class);
        $this->call(PermissionSeeder::class);
        // El sitio principal del CMS: sin él el panel no puede crear páginas. Después de la entidad titular.
        $this->call(CmsSitioSeeder::class);
        // Los roles Spatie existen antes de sembrar el menú: `menu_role` los referencia.
        $this->call(MenuSeeder::class);
        $this->call(MenuTransparenciaSeeder::class);
        // Copia el menú del sitio al CMS la primera vez y comprueba que equivale al anterior; después no pisa lo editado.
        Artisan::call('cms:migrar-menu');
        Artisan::call('cms:migrar-paginas');
        $this->call(SuperAdminSeeder::class);

        $this->sembrarDatosDePruebaEnStaging();
    }

    /**
     * Servidores, contrato, hoja de vida y descripción del organigrama ficticios, solo en el despliegue a staging.
     *
     * Va al final y no detiene el despliegue si falla: son datos de prueba, y una sede institucional
     * que no se levanta por ellos sería peor que verla sin ellos. Producción no entra aquí:
     * `datos_de_prueba.sembrar_en_despliegue` solo es verdadera cuando `SEDE_ENTORNO` es `staging`.
     */
    private function sembrarDatosDePruebaEnStaging(): void
    {
        if (! config('datos_de_prueba.sembrar_en_despliegue')) {
            return;
        }

        try {
            $this->call(ServidoresDePruebaSeeder::class);
            // La descripción textual del organigrama (1.2, H-04) también es un dato editorial: sin
            // contenido, la ficha de la dependencia queda a medias. Solo se siembra si está vacía.
            $this->call(OrganigramaDePruebaSeeder::class);
        } catch (RuntimeException $e) {
            $this->command?->warn('No se sembraron los datos de prueba de staging: '.$e->getMessage());
        }
    }
}
