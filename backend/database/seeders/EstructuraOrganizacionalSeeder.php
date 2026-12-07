<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\TipoDependencia;
use App\Models\Contacto;
use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\TipoContacto;
use App\Support\Tramites\ContactoPublicable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Estructura organizacional real de la Alcaldía de Santa Marta: dependencias, jerarquía,
 * responsables, contactos y entidades adscritas.
 *
 * Los datos viven en `data/estructura_organizacional.json`, extraídos de santamarta.gov.co
 * (/gabinete, /dependencias, /organigrama y el SVG oficial); su sección `procedencia` dice de
 * dónde sale cada campo y qué se descartó. Desde aquí pasan a la BD, y el sitio los lee de la API.
 *
 * Corre en cada despliegue (`SedeSeeder`), así que **no pisa lo que la Entidad corrija desde el
 * panel**: una fila que ya tiene su nombre oficial solo recibe los campos que siguen vacíos. Las
 * 13 dependencias cortas del SUIT («Hacienda», «Salud»…) se renombran sobre la misma fila, porque
 * los trámites apuntan a ellas por id.
 */
final class EstructuraOrganizacionalSeeder extends Seeder
{
    private const ARCHIVO = 'seeders/data/estructura_organizacional.json';

    private const PREFIJO_COLOMBIA = '+57';

    private const CANAL = 'dependencia';

    /** @var array<string, int> Id de cada dependencia ya sembrada, por su `clave` del archivo. */
    private array $ids = [];

    /** @var array<int, int> Nivel jerárquico de cada dependencia sembrada, por id. */
    private array $niveles = [];

    public function run(): void
    {
        $alcaldia = Entidad::query()->raiz()->first();
        if ($alcaldia === null) {
            return;
        }

        // La siembra carga la estructura una sola vez. Después manda el panel: volver a aplicarla
        // en cada despliegue recrearía lo retirado y duplicaría lo renombrado.
        if (Dependencia::query()->where('tipo', TipoDependencia::DESPACHO->value)->exists()) {
            return;
        }

        $datos = $this->leerDatos();

        foreach ($datos['dependencias'] as $fila) {
            $this->sembrarDependencia($fila, $alcaldia->id);
        }

        $this->retirarNoOficiales($datos['retiradas'], $alcaldia->id);

        foreach ($datos['entidades_adscritas'] as $adscrita) {
            $entidad = $this->sembrarEntidadAdscrita($adscrita, $alcaldia->id);
            $this->sembrarDependencia($adscrita['dependencia'], $entidad->id);
        }
    }

    /**
     * Lee el archivo de datos extraídos de las fuentes oficiales.
     *
     * @return array{dependencias: list<array<string, mixed>>, entidades_adscritas: list<array<string, mixed>>, retiradas: list<string>}
     */
    private function leerDatos(): array
    {
        $contenido = (string) file_get_contents(database_path(self::ARCHIVO));
        $datos = json_decode($contenido, true, 512, JSON_THROW_ON_ERROR);

        return [
            'dependencias' => $datos['dependencias'] ?? [],
            'entidades_adscritas' => $datos['entidades_adscritas'] ?? [],
            'retiradas' => $datos['retiradas'] ?? [],
        ];
    }

    /**
     * Retira (sin borrar) las que no figuran en el organigrama oficial. Una que la Entidad haya
     * reactivado conserva su motivo de retiro y no se vuelve a retirar.
     *
     * @param  list<string>  $nombres  Nombres a retirar de la Alcaldía.
     */
    private function retirarNoOficiales(array $nombres, int $entidadId): void
    {
        Dependencia::query()
            ->activas()
            ->where('entidad_id', $entidadId)
            ->whereIn('nombre', $nombres)
            ->whereNull('motivo_retiro')
            ->update(['retirado_en' => Carbon::now(), 'motivo_retiro' => 'No figura en el organigrama oficial de la Alcaldía.']);
    }

    /**
     * Crea la dependencia, alinea la fila corta del SUIT que la representa o completa la existente.
     *
     * @param  array<string, mixed>  $fila  Una dependencia del archivo de datos.
     * @param  int  $entidadId  Entidad a la que pertenece (la Alcaldía o una adscrita).
     */
    private function sembrarDependencia(array $fila, int $entidadId): void
    {
        $padreId = $this->idDeClave($fila['padre'] ?? null);
        $dependencia = $this->buscarExistente($fila, $entidadId, $padreId);
        $estructura = [
            'entidad_id' => $entidadId,
            'dependencia_padre_id' => $padreId,
            'orden' => (int) $fila['orden'],
            'nivel_jerarquia' => $padreId === null ? 1 : ($this->niveles[$padreId] ?? 1) + 1,
        ];

        if ($dependencia === null) {
            $dependencia = new Dependencia(['nombre' => $fila['nombre'], ...$estructura]);
        } elseif ($this->debeReubicarse($dependencia, $fila)) {
            $dependencia->fill(['nombre' => $fila['nombre'], ...$estructura]);
        }

        $this->completarVacios($dependencia, $this->valores($fila));
        $dependencia->save();

        $this->ids[(string) $fila['clave']] = $dependencia->id;
        $this->niveles[$dependencia->id] = $dependencia->nivel_jerarquia;
        $this->sembrarContactos($dependencia, $fila);
    }

    /**
     * Id ya sembrado de una clave del archivo, o nulo si la fila no tiene padre.
     */
    private function idDeClave(mixed $clave): ?int
    {
        return is_string($clave) ? ($this->ids[$clave] ?? null) : null;
    }

    /**
     * La fila que representa a esta dependencia: por nombre y padre, o por como se llamaba antes.
     *
     * El nombre solo no basta: «Oficina de Apoyo a la Gestión» existe bajo tres secretarías.
     *
     * @param  array<string, mixed>  $fila  Una dependencia del archivo de datos.
     */
    private function buscarExistente(array $fila, int $entidadId, ?int $padreId): ?Dependencia
    {
        $padres = [$padreId, $this->idDeClave($fila['padre_anterior'] ?? null)];

        foreach (array_unique($padres) as $padre) {
            $exacta = Dependencia::query()->activas()->where('nombre', $fila['nombre'])
                ->where('entidad_id', $entidadId)->where('dependencia_padre_id', $padre)->first();

            if ($exacta !== null) {
                return $exacta;
            }
        }

        $anterior = $fila['nombre_anterior'] ?? null;

        return is_string($anterior) ? Dependencia::query()->activas()->where('nombre', $anterior)->first() : null;
    }

    /**
     * Solo se mueve o renombra una fila que sigue como la dejó una versión anterior de la siembra
     * (o las 13 cortas del SUIT): lo que la Entidad reorganizó desde el panel se respeta.
     *
     * @param  array<string, mixed>  $fila  Una dependencia del archivo de datos.
     */
    private function debeReubicarse(Dependencia $dependencia, array $fila): bool
    {
        if ($dependencia->nombre === ($fila['nombre_anterior'] ?? null)) {
            return true;
        }

        $padreAnterior = $this->idDeClave($fila['padre_anterior'] ?? null);

        return $padreAnterior !== null && $dependencia->dependencia_padre_id === $padreAnterior;
    }

    /**
     * Campos de contenido de una dependencia: los que la Entidad puede corregir desde el panel.
     *
     * @param  array<string, mixed>  $fila  Una dependencia del archivo de datos.
     * @return array<string, mixed> Valores listos para la fila; `null` cuando la fuente no los trae.
     */
    private function valores(array $fila): array
    {
        $funciones = array_values(array_filter((array) ($fila['funciones'] ?? []), 'is_string'));

        $textos = $this->misionesYVisiones()[$fila['nombre']] ?? [];

        return [
            'tipo' => $fila['tipo'] ?? null,
            'mision' => $textos['mision'] ?? null,
            'vision' => $textos['vision'] ?? null,
            'fuente_url' => $fila['fuente_url'] ?? null,
            'responsable_nombre' => $fila['responsable_nombre'] ?? null,
            'responsable_cargo' => $fila['responsable_cargo'] ?? null,
            'correo' => $fila['correo'] ?? null,
            'extension' => $fila['extension'] ?? null,
            'funciones' => $funciones === [] ? null : implode("\n", $funciones),
            'fecha_publicacion' => Carbon::now(),
        ];
    }

    /**
     * Misión y visión publicadas por cada dependencia en su página oficial, por nombre.
     *
     * @return array<string, array{mision?: string, vision?: string}>
     */
    private function misionesYVisiones(): array
    {
        $contenido = (string) file_get_contents(database_path('seeders/data/misiones_visiones.json'));

        return json_decode($contenido, true, 512, JSON_THROW_ON_ERROR)['dependencias'] ?? [];
    }

    /**
     * Asigna solo los atributos que siguen vacíos: lo que ya tiene valor lo decidió la Entidad.
     *
     * @param  array<string, mixed>  $valores  Valores de la fuente oficial.
     */
    private function completarVacios(Dependencia $dependencia, array $valores): void
    {
        foreach ($valores as $campo => $valor) {
            if ($valor !== null && $dependencia->getAttribute($campo) === null) {
                $dependencia->setAttribute($campo, $valor);
            }
        }
    }

    /**
     * Teléfonos, correos adicionales, dirección y horario de la dependencia, como contactos tipados.
     *
     * Un contacto que la Entidad retiró desde el panel sigue existiendo (con `retirado_en`), así
     * que no se vuelve a crear.
     *
     * @param  array<string, mixed>  $fila  Una dependencia del archivo de datos.
     */
    private function sembrarContactos(Dependencia $dependencia, array $fila): void
    {
        $tipos = TipoContacto::query()->whereIn('codigo', ['telefono', 'correo', 'direccion', 'horario'])->pluck('id', 'codigo');
        $contactos = [
            ...array_map(static fn (string $valor): array => ['telefono', $valor, self::PREFIJO_COLOMBIA], array_values(array_filter((array) ($fila['telefonos'] ?? []), ContactoPublicable::esInstitucional(...)))),
            ...array_map(static fn (string $valor): array => ['correo', $valor, null], (array) ($fila['correos_adicionales'] ?? [])),
            ...array_map(static fn (string $valor): array => ['direccion', $valor, null], (array) ($fila['direccion'] ?? [])),
            ...array_map(static fn (string $valor): array => ['horario', $valor, null], (array) ($fila['horario'] ?? [])),
        ];

        foreach ($contactos as [$tipo, $valor, $prefijo]) {
            if (! isset($tipos[$tipo])) {
                continue;
            }

            Contacto::query()->firstOrCreate(
                ['tipo_contacto_id' => $tipos[$tipo], 'valor' => $valor, 'dependencia_id' => $dependencia->id],
                ['prefijo_pais' => $prefijo, 'canal' => self::CANAL, 'fecha_publicacion' => Carbon::now()],
            );
        }
    }

    /**
     * Crea la entidad adscrita a la Alcaldía, o completa la existente sin pisar lo editado.
     *
     * @param  array<string, mixed>  $fila  Una entidad adscrita del archivo de datos.
     * @param  int  $alcaldiaId  Entidad raíz de la que depende.
     * @return Entidad La entidad adscrita ya guardada.
     */
    private function sembrarEntidadAdscrita(array $fila, int $alcaldiaId): Entidad
    {
        $entidad = Entidad::query()
            ->where('entidad_padre_id', $alcaldiaId)
            ->where('sigla', $fila['sigla'])
            ->first() ?? new Entidad(['entidad_padre_id' => $alcaldiaId, 'sigla' => $fila['sigla']]);

        foreach (['nombre', 'telefono', 'correo_atencion'] as $campo) {
            $valor = $fila[$campo] ?? null;
            if ($campo === 'telefono') {
                $valor = ContactoPublicable::telefono($valor);
            }
            if ($valor !== null && $entidad->getAttribute($campo) === null) {
                $entidad->setAttribute($campo, $campo === 'telefono' ? self::PREFIJO_COLOMBIA.' '.$valor : $valor);
            }
        }

        $entidad->save();

        return $entidad;
    }
}
