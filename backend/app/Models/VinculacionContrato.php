<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Contrato de prestación de servicios asociado a una vinculación.
 *
 * @property Carbon $fecha_inicio Inicio del contrato (columna `date`, sin hora).
 * @property Carbon|null $fecha_fin Fin del contrato; null si no tiene fecha de cierre.
 */
#[Fillable(['uuid', 'vinculacion_id', 'objeto', 'valor_total', 'fecha_inicio', 'fecha_fin', 'fecha_publicacion', 'retirado_en', 'motivo_retiro'])]
final class VinculacionContrato extends Model
{
    use HasUuids;

    protected $table = 'per.vinculacion_contrato';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'valor_total' => 'decimal:2',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    /** @return BelongsTo<Vinculacion, $this> */
    public function vinculacion(): BelongsTo
    {
        return $this->belongsTo(Vinculacion::class, 'vinculacion_id');
    }
}
