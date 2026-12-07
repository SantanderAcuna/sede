<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Franja horaria de atención de una sede (día ISO 1-7).
 */
#[Fillable(['uuid', 'sede_id', 'dia_semana', 'hora_inicio', 'hora_fin', 'fecha_publicacion', 'retirado_en', 'motivo_retiro'])]
final class HorarioAtencion extends Model
{
    protected $table = 'ent.horario_atencion';

    /** @return BelongsTo<Sede, $this> */
    public function sede(): BelongsTo
    {
        return $this->belongsTo(Sede::class, 'sede_id');
    }
}
