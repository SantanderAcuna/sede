<?php

declare(strict_types=1);

namespace App\Contracts\Services\Acc;

use App\Models\Acc\Certificado;
use App\Models\Acc\Evaluacion;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/** Gestión de las evaluaciones de accesibilidad y del certificado desde el panel. */
interface AccesibilidadServiceInterface
{
    /**
     * @return LengthAwarePaginator<int, Evaluacion>
     */
    public function evaluaciones(?string $codigo, ?string $estado, int $porPagina): LengthAwarePaginator;

    /**
     * Registra una evaluación.
     *
     * @param  array<string, mixed>  $campos  `criterio` es el código (`CC1`…`CC32`); si cumple, `nivel_conformidad` es A, AA o AAA.
     *
     * @throws ValidationException Si el criterio no existe o el nivel no corresponde al resultado.
     */
    public function evaluar(array $campos, User $usuario): Evaluacion;

    /**
     * Retira una evaluación con su motivo: deja de contar para el sitio y se conserva.
     *
     * @throws ValidationException Si ya estaba retirada.
     */
    public function retirarEvaluacion(Evaluacion $evaluacion, string $motivo, User $usuario): Evaluacion;

    /**
     * Los certificados, el de mayor versión primero.
     *
     * @return list<Certificado>
     */
    public function certificados(): array;

    /**
     * Crea un borrador de certificado con la versión siguiente.
     *
     * @param  array<string, mixed>  $campos
     *
     * @throws ValidationException Si la entidad todavía no está registrada.
     */
    public function crearCertificado(array $campos, User $usuario): Certificado;

    /**
     * Modifica un certificado que todavía es borrador.
     *
     * @param  array<string, mixed>  $campos
     *
     * @throws ValidationException Si ya se publicó o se retiró.
     */
    public function actualizarCertificado(Certificado $certificado, array $campos, User $usuario): Certificado;

    /**
     * Publica el certificado: desde ese momento el sitio lo muestra.
     *
     * @throws ValidationException Si no es un borrador o no hay ninguna evaluación registrada.
     */
    public function publicarCertificado(Certificado $certificado, User $usuario): Certificado;

    /**
     * Retira un certificado publicado con su motivo.
     *
     * @throws ValidationException Si no está publicado o ya se retiró.
     */
    public function retirarCertificado(Certificado $certificado, string $motivo, User $usuario): Certificado;
}
