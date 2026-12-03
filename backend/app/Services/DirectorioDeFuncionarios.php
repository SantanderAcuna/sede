<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PerfilFuncionario;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Directorio público de funcionarios: los servidores publicados, con su perfil y si dirigen su dependencia.
 *
 * Sale de la vista pública `per.v_servidor_publico`, que ya trae solo lo publicable. El Alcalde, los
 * secretarios y los directivos están ahí como cualquier servidor: son los que tienen `es_responsable`
 * (ver `ResponsableDeDependencia`). El perfil se deduce del cargo con `PerfilFuncionario`.
 *
 * Nunca entrega un número de documento ni datos de contacto personales: solo lo que la lista blanca de
 * la vista ya publica.
 */
final class DirectorioDeFuncionarios
{
    public const ORIGEN_RESPONSABLE = 'responsable';

    public const ORIGEN_SERVIDOR = 'servidor';

    /**
     * Lista los servidores publicados que cumplen los filtros, ordenados por perfil y nombre.
     *
     * @param  array{q?: string, dependencia_uuid?: string, perfil?: string, responsable?: bool}  $filtros
     *                                                                                                      `q` busca en nombre o cargo; `perfil` es un valor de `PerfilFuncionario`;
     *                                                                                                      `responsable` true deja solo a quienes dirigen su dependencia y false a los demás.
     * @return Collection<int, array<string, mixed>> Una fila por funcionario; vacía si nadie cumple.
     */
    public function listar(array $filtros): Collection
    {
        return $this->servidores()
            ->filter(fn (array $fila): bool => $this->cumple($fila, $filtros))
            ->sortBy([
                fn (array $a, array $b): int => $this->rango($a['perfil']) <=> $this->rango($b['perfil']),
                fn (array $a, array $b): int => $a['nombre'] <=> $b['nombre'],
            ])
            ->values();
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
                (bool) $servidor->es_responsable ? self::ORIGEN_RESPONSABLE : self::ORIGEN_SERVIDOR,
                (string) $servidor->uuid,
                (string) $servidor->nombres_apellidos,
                $servidor->cargo,
                (string) $servidor->dependencia,
                (string) $servidor->dependencia_uuid,
                (bool) $servidor->es_responsable,
                $servidor->foto_uuid === null ? null : '/api/v1/servidores/'.$servidor->uuid.'/foto',
            ));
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

    /**
     * Minúsculas, sin tildes y con espacios simples, para comparar y buscar.
     */
    private function normalizar(string $texto): string
    {
        return Str::squish(Str::lower(Str::ascii($texto)));
    }
}
