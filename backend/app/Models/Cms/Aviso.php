<?php

declare(strict_types=1);

namespace App\Models\Cms;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Aviso de un sitio: un mensaje corto que el sitio muestra en la cabecera, en el pie o como ventana, durante un periodo.
 *
 * Un aviso no se borra: se retira con su motivo, para que quede constancia de lo que el sitio llegó a decir. Lo que el
 * sitio muestra lo decide la vista `cms.v_avisos_vigentes`: visible, no retirado y dentro de su vigencia.
 *
 * @property int $id
 * @property string $uuid
 * @property int $sitio_id
 * @property int $tipo_aviso_id
 * @property string $mensaje
 * @property string|null $url_destino
 * @property string $ubicacion
 * @property Carbon|null $vigente_desde
 * @property Carbon|null $vigente_hasta
 * @property bool $es_visible
 * @property Carbon|null $fecha_publicacion
 * @property Carbon|null $retirado_en
 * @property string|null $motivo_retiro
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TipoAviso $tipo
 */
#[Fillable([
    'sitio_id', 'tipo_aviso_id', 'mensaje', 'url_destino', 'ubicacion', 'vigente_desde', 'vigente_hasta', 'es_visible',
    'fecha_publicacion', 'retirado_en', 'motivo_retiro', 'created_by', 'updated_by',
])]
final class Aviso extends Model
{
    use HasUuids;

    protected $table = 'cms.aviso_sitio';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'es_visible' => 'boolean',
            'vigente_desde' => 'datetime',
            'vigente_hasta' => 'datetime',
            'fecha_publicacion' => 'datetime',
            'retirado_en' => 'datetime',
        ];
    }

    /** @return BelongsTo<TipoAviso, $this> */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoAviso::class, 'tipo_aviso_id');
    }
}
