<?php

declare(strict_types=1);

namespace App\Contracts\Repositories\Acc;

use App\Models\Acc\Certificado;
use App\Models\Acc\Criterio;
use App\Models\Acc\Evaluacion;
use Illuminate\Pagination\LengthAwarePaginator;

/** Acceso a las evaluaciones de accesibilidad y a los certificados de la entidad. */
interface AccesibilidadRepositoryInterface
{
    /**
     * Los criterios del Anexo 1 en orden de código.
     *
     * @return list<Criterio>
     */
    public function criterios(): array;

    /** El criterio con ese código (`CC1`…`CC32`), o `null` si no existe. */
    public function criterioPorCodigo(string $codigo): ?Criterio;

    /**
     * Las evaluaciones, las más recientes primero.
     *
     * @param  string|null  $codigo  Solo las de ese criterio; `null` trae todos.
     * @param  string|null  $estado  `vigente` o `retirada`; `null` trae ambas.
     * @return LengthAwarePaginator<int, Evaluacion>
     */
    public function evaluaciones(?string $codigo, ?string $estado, int $porPagina): LengthAwarePaginator;

    /** @param  array<string, mixed>  $campos */
    public function crearEvaluacion(array $campos): Evaluacion;

    /** @param  array<string, mixed>  $cambios */
    public function actualizarEvaluacion(Evaluacion $evaluacion, array $cambios): Evaluacion;

    /** Cuántas evaluaciones sin retirar hay; el certificado no se publica sin ninguna. */
    public function evaluacionesVigentes(): int;

    /**
     * Los certificados, el de mayor versión primero.
     *
     * @return list<Certificado>
     */
    public function certificados(): array;

    /** El id de la entidad titular de la sede, o `0` si todavía no hay ninguna. */
    public function entidadId(): int;

    /** La versión siguiente del certificado de esa entidad. */
    public function siguienteVersion(int $entidadId): int;

    /** @param  array<string, mixed>  $campos */
    public function crearCertificado(array $campos): Certificado;

    /** @param  array<string, mixed>  $cambios */
    public function actualizarCertificado(Certificado $certificado, array $cambios): Certificado;
}
