<?php

declare(strict_types=1);

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Una variante responsiva de un medio: la misma imagen a otro ancho y, por ahora, en WebP.
 *
 * @property int $id
 * @property int $medio_id
 * @property string $sufijo Ancho con `w`, como en `srcset` (`320w`).
 * @property string $ruta Dónde está guardada, en el mismo disco que el original.
 * @property string $formato
 * @property int|null $ancho_px
 * @property int|null $alto_px
 * @property int|null $bytes
 * @property Carbon $created_at
 * @property-read Medio $medio
 */
#[Fillable(['medio_id', 'sufijo', 'ruta', 'formato', 'ancho_px', 'alto_px', 'bytes'])]
final class MedioVariante extends Model
{
    protected $table = 'cms.medio_variante';

    public const UPDATED_AT = null;

    /** @return BelongsTo<Medio, $this> */
    public function medio(): BelongsTo
    {
        return $this->belongsTo(Medio::class, 'medio_id');
    }
}
