<?php

declare(strict_types=1);

namespace App\Services\Acc;

use App\Contracts\Repositories\Acc\AccesibilidadRepositoryInterface;
use App\Contracts\Services\Acc\AccesibilidadServiceInterface;
use App\Models\Acc\Certificado;
use App\Models\Acc\Evaluacion;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/**
 * Reglas de las evaluaciones de accesibilidad y del certificado.
 *
 * Lo registrado no se borra, se retira con su motivo. El certificado no se publica sin al menos una evaluación registrada
 * (la declaración de la entidad: «no se emite sin evaluación»).
 */
final class AccesibilidadService implements AccesibilidadServiceInterface
{
    private const NIVELES_DE_CUMPLIMIENTO = ['A', 'AA', 'AAA'];

    private const CAMPOS_EVALUACION = ['url_evaluada', 'cumple', 'nivel_conformidad', 'herramienta', 'hallazgo', 'evaluado_en'];

    private const CAMPOS_CERTIFICADO = ['emisor_nombre', 'emisor_cargo', 'fecha_emision', 'vigencia_hasta', 'nivel_wcag', 'url_certificado', 'porcentaje_cumplimiento'];

    public function __construct(private readonly AccesibilidadRepositoryInterface $repositorio) {}

    /**
     * {@inheritDoc}
     */
    public function evaluaciones(?string $codigo, ?string $estado, int $porPagina): LengthAwarePaginator
    {
        return $this->repositorio->evaluaciones($codigo, $estado, $porPagina);
    }

    /**
     * {@inheritDoc}
     */
    public function evaluar(array $campos, User $usuario): Evaluacion
    {
        $criterio = $this->repositorio->criterioPorCodigo((string) ($campos['criterio'] ?? ''));
        if ($criterio === null) {
            throw ValidationException::withMessages(['criterio' => ['El criterio no existe: use un código de CC1 a CC32.']]);
        }
        $cumple = (bool) ($campos['cumple'] ?? false);
        $nivel = $campos['nivel_conformidad'] ?? null;
        if ($cumple && ! in_array($nivel, self::NIVELES_DE_CUMPLIMIENTO, true)) {
            throw ValidationException::withMessages(['nivel_conformidad' => ['Un criterio que cumple lleva su nivel: A, AA o AAA.']]);
        }
        if (! $cumple && $nivel !== null && $nivel !== 'no_cumple') {
            throw ValidationException::withMessages(['nivel_conformidad' => ['Un criterio que no cumple no lleva nivel de conformidad.']]);
        }

        $evidencia = $campos['evidencia_documento_uuid'] ?? null;
        $evidenciaId = null;
        if (is_string($evidencia) && $evidencia !== '') {
            $evidenciaId = $this->repositorio->idDeDocumentoPublicado($evidencia);
            if ($evidenciaId === null) {
                throw ValidationException::withMessages(['evidencia_documento_uuid' => ['La evidencia debe ser un documento publicado y no retirado.']]);
            }
        }

        return $this->repositorio->crearEvaluacion([
            'criterio_id' => $criterio->id,
            'evidencia_documento_id' => $evidenciaId,
            'nivel_conformidad' => $cumple ? $nivel : 'no_cumple',
            'evaluado_por' => $usuario->id,
            'created_by' => $usuario->id,
            'updated_by' => $usuario->id,
        ] + array_intersect_key($campos, array_flip(self::CAMPOS_EVALUACION)));
    }

    public function retirarEvaluacion(Evaluacion $evaluacion, string $motivo, User $usuario): Evaluacion
    {
        if ($evaluacion->retirado_en !== null) {
            throw ValidationException::withMessages(['evaluacion' => ['La evaluación ya estaba retirada.']]);
        }

        return $this->repositorio->actualizarEvaluacion($evaluacion, ['retirado_en' => now(), 'motivo_retiro' => $motivo, 'updated_by' => $usuario->id]);
    }

    /**
     * {@inheritDoc}
     */
    public function certificados(): array
    {
        return $this->repositorio->certificados();
    }

    /**
     * {@inheritDoc}
     */
    public function crearCertificado(array $campos, User $usuario): Certificado
    {
        $entidad = $this->repositorio->entidadId();
        if ($entidad === 0) {
            throw ValidationException::withMessages(['certificado' => ['Registre primero los datos de la entidad.']]);
        }

        $this->exigirVigenciaPosteriorALaEmision($campos['fecha_emision'] ?? null, $campos['vigencia_hasta'] ?? null);

        return $this->repositorio->crearBorradorDeCertificado($entidad, [
            'created_by' => $usuario->id,
            'updated_by' => $usuario->id,
        ] + array_intersect_key($campos, array_flip(self::CAMPOS_CERTIFICADO)));
    }

    /**
     * {@inheritDoc}
     */
    public function actualizarCertificado(Certificado $certificado, array $campos, User $usuario): Certificado
    {
        if ($certificado->estado() !== 'borrador') {
            throw ValidationException::withMessages(['certificado' => ['Solo se modifica un certificado en borrador.']]);
        }

        $cambios = array_intersect_key($campos, array_flip(self::CAMPOS_CERTIFICADO));
        $this->exigirVigenciaPosteriorALaEmision(
            $cambios['fecha_emision'] ?? $certificado->fecha_emision->toDateString(),
            array_key_exists('vigencia_hasta', $cambios) ? $cambios['vigencia_hasta'] : $certificado->vigencia_hasta?->toDateString(),
        );

        return $this->repositorio->actualizarCertificado($certificado, $cambios + ['updated_by' => $usuario->id]);
    }

    /**
     * Compara las fechas ya combinadas con lo guardado: una modificación parcial puede mover una sola de las dos.
     *
     * @throws ValidationException Si la vigencia es anterior a la emisión.
     */
    private function exigirVigenciaPosteriorALaEmision(mixed $emision, mixed $vigencia): void
    {
        if (is_string($emision) && is_string($vigencia) && $vigencia < $emision) {
            throw ValidationException::withMessages(['vigencia_hasta' => ['La vigencia no puede ser anterior a la emisión.']]);
        }
    }

    public function publicarCertificado(Certificado $certificado, User $usuario): Certificado
    {
        if ($certificado->estado() !== 'borrador') {
            throw ValidationException::withMessages(['certificado' => ['Solo se publica un certificado en borrador.']]);
        }
        if ($this->repositorio->evaluacionesVigentes() === 0) {
            throw ValidationException::withMessages(['certificado' => ['No se emite un certificado sin evaluaciones registradas por la Oficina TIC.']]);
        }

        return $this->repositorio->actualizarCertificado($certificado, ['fecha_publicacion' => now(), 'updated_by' => $usuario->id]);
    }

    public function retirarCertificado(Certificado $certificado, string $motivo, User $usuario): Certificado
    {
        if ($certificado->estado() !== 'publicado') {
            throw ValidationException::withMessages(['certificado' => ['Solo se retira un certificado publicado.']]);
        }

        return $this->repositorio->actualizarCertificado($certificado, ['retirado_en' => now(), 'motivo_retiro' => $motivo, 'updated_by' => $usuario->id]);
    }
}
