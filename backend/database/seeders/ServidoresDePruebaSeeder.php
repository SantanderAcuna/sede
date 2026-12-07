<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Dependencia;
use App\Models\HojaVidaPublicada;
use App\Models\Persona;
use App\Models\Vinculacion;
use App\Models\VinculacionContrato;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Datos **de prueba** para ver la ficha del servidor (1.5) y las hojas de vida (1.14) con contenido.
 *
 * Sin esto, la formación, la experiencia, el contrato y la tabla de hojas de vida solo se ven vacíos y
 * no hay con qué capturar la ficha poblada que pide el cierre de la fase 3.
 *
 * # Dónde NO debe correr
 *
 * La sede no publica datos inventados de personas reales, así que este sembrador:
 *
 *   - **no está en `SedeSeeder`**, que corre en cada despliegue;
 *   - **no está en `DatabaseSeeder` salvo en `local`**;
 *   - se niega a correr fuera de `local` y `testing` si `datos_de_prueba.permitir` no está encendida
 *     (`PERMITIR_DATOS_DE_PRUEBA=1` en el comando manual), igual que `NoticiasDePruebaSeeder`.
 *
 * Cada persona dice en su nombre y en su cargo que es ficticia. No lleva documento de identidad.
 *
 * **Idempotente**: no repite una persona que ya existe. Escribe con los modelos y no por
 * `PanelServidorService`: ese servicio registra la acción de quien la hace (`Huella`) y un sembrador
 * no tiene sesión. Respeta las mismas columnas y restricciones del esquema `per`.
 */
final class ServidoresDePruebaSeeder extends Seeder
{
    private const NOMBRE_CON_FORMACION = 'Persona de prueba 01 (ficticia)';

    private const NOMBRE_CONTRATISTA = 'Persona de prueba 02 (ficticia)';

    private const NOMBRE_ASPIRANTE = 'Persona de prueba 03 (ficticia)';

    private const CORREO_DE_PRUEBA = 'comentarios.prueba@example.org';

    private const TIPO_SERVIDOR = 'servidor_publico';

    private const TIPO_CONTRATISTA = 'contratista_prestacion_servicios';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) && ! config('datos_de_prueba.permitir')) {
            throw new RuntimeException(
                'Los servidores de prueba no se siembran aquí: este entorno no tiene PERMITIR_DATOS_DE_PRUEBA. '
                .'La sede no publica datos inventados de personas.'
            );
        }

        $dependencia = Dependencia::query()->whereNull('retirado_en')->orderBy('nombre')->first();
        if ($dependencia === null) {
            throw new RuntimeException('No hay dependencias activas: corra antes EstructuraOrganizacionalSeeder.');
        }

        $this->verificarCatalogos();

        $this->servidorConFormacion($dependencia);
        $this->contratistaConContrato($dependencia);
        $this->aspiranteConHojaDeVida();
    }

    private function servidorConFormacion(Dependencia $dependencia): void
    {
        if ($this->yaExiste(self::NOMBRE_CON_FORMACION)) {
            return;
        }

        $persona = $this->crearPersona(self::NOMBRE_CON_FORMACION);
        $this->vincular($persona, $dependencia, self::TIPO_SERVIDOR, 'Cargo de prueba (ficticio)', now()->subYears(2)->toDateString());

        $formaciones = [
            ['profesional', 'Título profesional de prueba', 2012],
            ['especializacion', 'Especialización de prueba', 2016],
        ];
        foreach ($formaciones as [$nivel, $titulo, $anio]) {
            $persona->formaciones()->create([
                'uuid' => (string) Str::uuid(),
                'nivel_educativo_id' => $this->idDe('ref.niveles_educativos', $nivel),
                'titulo' => $titulo,
                'institucion' => 'Institución de prueba',
                'anio' => $anio,
                'fecha_publicacion' => now(),
            ]);
        }

        $experiencias = [
            ['Entidad de prueba A', 'Cargo de prueba anterior', '2013-02-01', '2019-12-31'],
            ['Entidad de prueba B', 'Cargo de prueba actual', '2020-01-15', null],
        ];
        foreach ($experiencias as [$entidad, $cargo, $desde, $hasta]) {
            $persona->experiencias()->create([
                'uuid' => (string) Str::uuid(),
                'entidad' => $entidad,
                'cargo' => $cargo,
                'desde' => $desde,
                'hasta' => $hasta,
                'fecha_publicacion' => now(),
            ]);
        }
    }

    private function contratistaConContrato(Dependencia $dependencia): void
    {
        if ($this->yaExiste(self::NOMBRE_CONTRATISTA)) {
            return;
        }

        $persona = $this->crearPersona(self::NOMBRE_CONTRATISTA);
        $inicio = now()->subMonths(3)->toDateString();
        $vinculacion = $this->vincular($persona, $dependencia, self::TIPO_CONTRATISTA, 'Contratista de prueba (ficticio)', $inicio);

        VinculacionContrato::query()->create([
            'uuid' => (string) Str::uuid(),
            'vinculacion_id' => $vinculacion->id,
            'objeto' => 'Contrato de prueba: este texto es ficticio y no es información institucional de la Alcaldía.',
            'valor_total' => 12000000,
            'fecha_inicio' => $inicio,
            'fecha_fin' => now()->addMonths(9)->toDateString(),
            'fecha_publicacion' => now(),
        ]);
    }

    private function crearPersona(string $nombre): Persona
    {
        $persona = new Persona;
        $persona->fill(['nombres_apellidos' => $nombre, 'es_pep' => false, 'fecha_publicacion' => now()]);
        $persona->save();

        return $persona;
    }

    private function vincular(Persona $persona, Dependencia $dependencia, string $tipo, string $cargo, string $desde): Vinculacion
    {
        return Vinculacion::query()->create([
            'uuid' => (string) Str::uuid(),
            'persona_id' => $persona->id,
            'dependencia_id' => $dependencia->id,
            'tipo_vinculacion_id' => $this->idDe('ref.tipos_vinculacion', $tipo),
            'cargo' => $cargo,
            'desde' => $desde,
            'fecha_publicacion' => now(),
        ]);
    }

    private function aspiranteConHojaDeVida(): void
    {
        if ($this->yaExiste(self::NOMBRE_ASPIRANTE)) {
            return;
        }

        $persona = $this->crearPersona(self::NOMBRE_ASPIRANTE);

        HojaVidaPublicada::query()->create([
            'persona_id' => $persona->id,
            'cargo_aspirado' => 'Cargo de prueba (ficticio)',
            'proceso' => 'Proceso de prueba: ficticio',
            'documento_url' => null,
            'correo_comentarios' => self::CORREO_DE_PRUEBA,
            'fecha_publicacion' => now(),
        ]);
    }

    /**
     * Comprueba antes de escribir que existen los códigos de catálogo que se usarán, para no dejar
     * una persona a medias si falta uno.
     */
    private function verificarCatalogos(): void
    {
        $this->idDe('ref.tipos_vinculacion', self::TIPO_SERVIDOR);
        $this->idDe('ref.tipos_vinculacion', self::TIPO_CONTRATISTA);
        $this->idDe('ref.niveles_educativos', 'profesional');
        $this->idDe('ref.niveles_educativos', 'especializacion');
    }

    private function yaExiste(string $nombre): bool
    {
        return Persona::query()->where('nombres_apellidos', $nombre)->exists();
    }

    private function idDe(string $tabla, string $codigo): int
    {
        $id = DB::table($tabla)->where('codigo', $codigo)->value('id');

        return $id === null ? throw new RuntimeException("Falta el código «{$codigo}» en {$tabla}.") : (int) $id;
    }
}
