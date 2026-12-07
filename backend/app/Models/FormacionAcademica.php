<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Formación académica de una persona. */
#[Fillable(['uuid', 'persona_id', 'nivel_educativo_id', 'titulo', 'institucion', 'anio', 'fecha_publicacion', 'retirado_en', 'motivo_retiro'])]
final class FormacionAcademica extends Model
{
    use HasUuids;

    protected $table = 'per.formacion_academica';

    /** @return BelongsTo<Persona, $this> */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    /** @return BelongsTo<NivelEducativo, $this> */
    public function nivel(): BelongsTo
    {
        return $this->belongsTo(NivelEducativo::class, 'nivel_educativo_id');
    }
}
