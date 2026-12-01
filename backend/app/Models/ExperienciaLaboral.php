<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Experiencia laboral de una persona. */
#[Fillable(['uuid', 'persona_id', 'entidad', 'cargo', 'desde', 'hasta', 'fecha_publicacion', 'retirado_en', 'motivo_retiro'])]
final class ExperienciaLaboral extends Model
{
    use HasUuids;

    protected $table = 'per.experiencia_laboral';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['desde' => 'date', 'hasta' => 'date'];
    }

    /** @return BelongsTo<Persona, $this> */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }
}
