<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\Acc;

use App\Contracts\Repositories\Acc\AccesibilidadRepositoryInterface;
use App\Models\Acc\Certificado;
use App\Models\Acc\Criterio;
use App\Models\Acc\Evaluacion;
use App\Models\DocumentoTransparencia;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/** Implementación con Eloquent sobre el esquema `acc`. */
final class AccesibilidadRepository implements AccesibilidadRepositoryInterface
{
    /**
     * {@inheritDoc}
     */
    public function criterios(): array
    {
        return array_values(Criterio::query()->orderByRaw('length(codigo), codigo')->get()->all());
    }

    public function criterioPorCodigo(string $codigo): ?Criterio
    {
        return Criterio::query()->where('codigo', $codigo)->first();
    }

    public function idDeDocumentoPublicado(string $uuid): ?int
    {
        $id = DocumentoTransparencia::query()->where('uuid', $uuid)->whereNotNull('fecha_publicacion')->whereNull('retirado_en')->value('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * {@inheritDoc}
     */
    public function evaluaciones(?string $codigo, ?string $estado, int $porPagina): LengthAwarePaginator
    {
        $consulta = Evaluacion::query()->with(['criterio', 'evaluador', 'evidencia'])->orderByDesc('evaluado_en')->orderByDesc('id');
        if ($codigo !== null) {
            $consulta->whereHas('criterio', static fn ($criterio) => $criterio->where('codigo', $codigo));
        }
        if ($estado === 'vigente') {
            $consulta->whereNull('retirado_en');
        } elseif ($estado === 'retirada') {
            $consulta->whereNotNull('retirado_en');
        }

        return $consulta->paginate($porPagina);
    }

    /**
     * {@inheritDoc}
     */
    public function crearEvaluacion(array $campos): Evaluacion
    {
        return Evaluacion::query()->create($campos)->load(['criterio', 'evaluador', 'evidencia']);
    }

    /**
     * {@inheritDoc}
     */
    public function actualizarEvaluacion(Evaluacion $evaluacion, array $cambios): Evaluacion
    {
        $evaluacion->update($cambios);

        return $evaluacion->load(['criterio', 'evaluador', 'evidencia']);
    }

    public function evaluacionesVigentes(): int
    {
        return Evaluacion::query()->whereNull('retirado_en')->count();
    }

    /**
     * {@inheritDoc}
     */
    public function certificados(): array
    {
        return array_values(Certificado::query()->orderByDesc('version')->get()->all());
    }

    public function entidadId(): int
    {
        return (int) DB::table('ent.entidad')->orderBy('id')->value('id');
    }

    /**
     * {@inheritDoc}
     */
    public function crearBorradorDeCertificado(int $entidadId, array $campos): Certificado
    {
        return DB::transaction(function () use ($entidadId, $campos): Certificado {
            DB::table('ent.entidad')->where('id', $entidadId)->lockForUpdate()->first();
            $version = (int) Certificado::query()->where('entidad_id', $entidadId)->max('version') + 1;

            return Certificado::query()->create(['entidad_id' => $entidadId, 'version' => $version] + $campos)->refresh();
        });
    }

    /**
     * {@inheritDoc}
     */
    public function actualizarCertificado(Certificado $certificado, array $cambios): Certificado
    {
        $certificado->update($cambios);

        return $certificado->refresh();
    }
}
