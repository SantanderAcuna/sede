<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\Acc;

use App\Contracts\Repositories\Acc\EvaluacionPublicaRepositoryInterface;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Implementación con el constructor de consultas; solo toca las dos vistas públicas del esquema `acc`. */
final class EvaluacionPublicaRepository implements EvaluacionPublicaRepositoryInterface
{
    /**
     * {@inheritDoc}
     */
    public function criterios(): array
    {
        $filas = DB::table('acc.v_criterio_estado_publico')->orderByRaw('length(codigo), codigo')->get()->all();

        return array_values($filas);
    }

    public function certificadoVigente(): ?stdClass
    {
        return DB::table('acc.v_certificado_vigente')->first();
    }
}
