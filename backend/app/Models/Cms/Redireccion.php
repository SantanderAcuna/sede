<?php

declare(strict_types=1);

namespace App\Models\Cms;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Redirección de una dirección anterior del sitio a otra, o la marca de que un contenido ya no existe (410).
 *
 * Es la forma de no romper enlaces cuando una página cambia de lugar. `origen` es la dirección que se pidió (siempre una
 * ruta del propio sitio) y `destino` a dónde se envía; en una 410 no hay destino y se guarda vacío. Una redirección
 * apagada se conserva pero el sitio no la aplica.
 *
 * @property int $id
 * @property string $uuid
 * @property int $sitio_id
 * @property int $tipo_redireccion_id
 * @property string $origen
 * @property string $destino
 * @property bool $es_activa
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TipoRedireccion $tipo
 */
#[Fillable(['sitio_id', 'tipo_redireccion_id', 'origen', 'destino', 'es_activa', 'creado_por', 'created_by', 'updated_by'])]
final class Redireccion extends Model
{
    use HasUuids;

    protected $table = 'cms.redireccion';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['es_activa' => 'boolean'];
    }

    /** @return BelongsTo<TipoRedireccion, $this> */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoRedireccion::class, 'tipo_redireccion_id');
    }
}
