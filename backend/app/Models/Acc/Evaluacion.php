<?php

declare(strict_types=1);

namespace App\Models\Acc;

use App\Models\DocumentoTransparencia;
use App\Models\Traits\HasUuids;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Resultado de evaluar un criterio sobre una dirección del sitio.
 *
 * No se borra: se retira con su motivo. La persona evaluadora y el hallazgo son internos; el sitio no los publica.
 *
 * @property int $id
 * @property string $uuid
 * @property int $criterio_id
 * @property string $url_evaluada
 * @property bool $cumple
 * @property string|null $nivel_conformidad
 * @property string|null $herramienta
 * @property string|null $hallazgo
 * @property Carbon $evaluado_en
 * @property int|null $evaluado_por
 * @property int|null $evidencia_documento_id
 * @property Carbon|null $retirado_en
 * @property string|null $motivo_retiro
 * @property Carbon|null $created_at
 * @property-read Criterio $criterio
 * @property-read User|null $evaluador
 * @property-read DocumentoTransparencia|null $evidencia
 */
#[Fillable([
    'criterio_id', 'url_evaluada', 'cumple', 'nivel_conformidad', 'herramienta', 'hallazgo', 'evaluado_en', 'evaluado_por',
    'evidencia_documento_id', 'retirado_en', 'motivo_retiro', 'created_by', 'updated_by',
])]
final class Evaluacion extends Model
{
    use HasUuids;

    protected $table = 'acc.evaluacion';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['cumple' => 'boolean', 'evaluado_en' => 'date', 'retirado_en' => 'datetime'];
    }

    /** @return BelongsTo<Criterio, $this> */
    public function criterio(): BelongsTo
    {
        return $this->belongsTo(Criterio::class, 'criterio_id');
    }

    /** @return BelongsTo<DocumentoTransparencia, $this> */
    public function evidencia(): BelongsTo
    {
        return $this->belongsTo(DocumentoTransparencia::class, 'evidencia_documento_id');
    }

    /** @return BelongsTo<User, $this> */
    public function evaluador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluado_por');
    }
}
