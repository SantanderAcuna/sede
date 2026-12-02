<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PerfilFuncionario;
use App\Models\Dependencia;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Directorio público de funcionarios: quienes dirigen una dependencia y los servidores publicados.
 *
 * Reúne dos fuentes que hoy viven separadas. Los responsables salen de las columnas
 * `responsable_*` de `ent.dependencia` (el Alcalde, los secretarios, directores y jefes) y los
 * servidores de la vista pública `per.v_servidor_publico`. Si un servidor es la misma persona que
 * el responsable de su dependencia (mismo nombre, sin tildes ni mayúsculas) aparece una sola vez,
 * como responsable, y hereda la foto del servidor cuando el responsable no tiene una.
 *
 * Nunca entrega un número de documento ni datos de contacto personales: solo lo que la lista
 * blanca de la vista ya publica más el nombre y el cargo del responsable.
 */
final class DirectorioDeFuncionarios
{
    public const ORIGEN_RESPONSABLE = 'responsable';

    public const ORIGEN_SERVIDOR = 'servidor';

    /**
     * Lista los funcionarios que cumplen los filtros, ordenados por perfil y nombre.
     *
     * @param  array{q?: string, dependencia_uuid?: string, perfil?: string, responsable?: bool}  $filtros
     *                                                                                                      `q` busca en nombre o cargo; `perfil` es un valor de `PerfilFuncionario`;
     *                                                                                                      `responsable` true deja solo a quienes dirigen su dependencia y false a los demás.
     * @return Collection<int, array<string, mixed>> Una fila por funcionario; vacía si nadie cumple.
     */
    public function listar(array $filtros): Collection
    {
        $filas = $this->unir($this->responsables(), $this->servidores());

        return $filas
            ->filter(fn (array $fila): bool => $this->cumple($fila, $filtros))
            ->sortBy([
                fn (array $a, array $b): int => $this->rango($a['perfil']) <=> $this->rango($b['perfil']),
                fn (array $a, array $b): int => $a['nombre'] <=> $b['nombre'],
            ])
            ->values();
    }

    /**
     * Quienes dirigen una dependencia activa, una fila por dependencia con responsable publicado.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function responsables(): Collection
    {
        return Dependencia::query()
            ->activas()
            ->whereNotNull('responsable_nombre')
            ->where('responsable_nombre', '<>', '')
            ->orderBy('orden')
            ->get()
            ->map(fn (Dependencia $dependencia): array => $this->fila(
                self::ORIGEN_RESPONSABLE,
                (string) $dependencia->uuid,
                (string) $dependencia->responsable_nombre,
                $dependencia->responsable_cargo,
                (string) $dependencia->nombre,
                (string) $dependencia->uuid,
                true,
                $dependencia->responsable_foto_uuid === null
                    ? null
                    : '/api/v1/dependencias/'.$dependencia->uuid.'/responsable/foto',
            ));
    }

    /**
     * Los servidores publicados con vínculo vigente, tal como los entrega la vista de lista blanca.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function servidores(): Collection
    {
        return DB::table('per.v_servidor_publico')
            ->orderBy('nombres_apellidos')
            ->get()
            ->map(fn (object $servidor): array => $this->fila(
                self::ORIGEN_SERVIDOR,
                (string) $servidor->uuid,
                (string) $servidor->nombres_apellidos,
                $servidor->cargo,
                (string) $servidor->dependencia,
                (string) $servidor->dependencia_uuid,
                false,
                $servidor->foto_uuid === null ? null : '/api/v1/servidores/'.$servidor->uuid.'/foto',
            ));
    }

    /**
     * Une las dos fuentes sin repetir a quien es responsable y servidor a la vez.
     *
     * @param  Collection<int, array<string, mixed>>  $responsables
     * @param  Collection<int, array<string, mixed>>  $servidores
     * @return Collection<int, array<string, mixed>>
     */
    private function unir(Collection $responsables, Collection $servidores): Collection
    {
        $indice = [];
        foreach ($responsables as $posicion => $fila) {
            $indice[$this->clave($fila['dependencia_uuid'], $fila['nombre'])] = $posicion;
        }

        $propios = $servidores->reject(function (array $servidor) use (&$indice, $responsables): bool {
            $clave = $this->clave($servidor['dependencia_uuid'], $servidor['nombre']);
            if (! array_key_exists($clave, $indice)) {
                return false;
            }

            $responsable = $responsables[$indice[$clave]];
            if ($responsable['foto_url'] === null && $servidor['foto_url'] !== null) {
                $responsables[$indice[$clave]] = [...$responsable, 'foto_url' => $servidor['foto_url']];
            }

            return true;
        });

        return $responsables->values()->concat($propios->values());
    }

    /**
     * Arma una fila del directorio con su perfil deducido del cargo.
     *
     * @return array<string, mixed>
     */
    private function fila(
        string $origen,
        string $uuid,
        string $nombre,
        ?string $cargo,
        string $dependencia,
        string $dependenciaUuid,
        bool $esResponsable,
        ?string $fotoUrl,
    ): array {
        $perfil = PerfilFuncionario::desdeCargo($cargo);

        return [
            'origen' => $origen,
            'uuid' => $uuid,
            'nombre' => trim($nombre),
            'cargo' => $cargo === null || trim($cargo) === '' ? null : trim($cargo),
            'perfil' => $perfil->value,
            'perfil_etiqueta' => $perfil->etiqueta(),
            'dependencia' => $dependencia,
            'dependencia_uuid' => $dependenciaUuid,
            'es_responsable' => $esResponsable,
            'foto_url' => $fotoUrl,
        ];
    }

    /**
     * Indica si una fila cumple todos los filtros presentes.
     *
     * @param  array<string, mixed>  $fila
     * @param  array<string, mixed>  $filtros
     */
    private function cumple(array $fila, array $filtros): bool
    {
        if (isset($filtros['dependencia_uuid']) && $fila['dependencia_uuid'] !== $filtros['dependencia_uuid']) {
            return false;
        }

        if (isset($filtros['perfil']) && $fila['perfil'] !== $filtros['perfil']) {
            return false;
        }

        if (isset($filtros['responsable']) && $fila['es_responsable'] !== $filtros['responsable']) {
            return false;
        }

        if (isset($filtros['q']) && trim($filtros['q']) !== '') {
            return str_contains($this->normalizar($fila['nombre'].' '.$fila['cargo']), $this->normalizar($filtros['q']));
        }

        return true;
    }

    /**
     * Posición del perfil en el orden de presentación: Alcalde, secretarios, directivos y el resto.
     */
    private function rango(string $perfil): int
    {
        $posicion = array_search($perfil, PerfilFuncionario::valores(), true);

        return $posicion === false ? count(PerfilFuncionario::valores()) : $posicion;
    }

    private function clave(string $dependenciaUuid, string $nombre): string
    {
        return $dependenciaUuid.'|'.$this->normalizar($nombre);
    }

    /**
     * Minúsculas, sin tildes y con espacios simples, para comparar y buscar.
     */
    private function normalizar(string $texto): string
    {
        return Str::squish(Str::lower(Str::ascii($texto)));
    }
}
