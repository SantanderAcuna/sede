<?php

declare(strict_types=1);

namespace App\Models\Cms;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Menú de un sitio en una ubicación (principal, lateral, pie…), con sus ítems anidados.
 *
 * La profundidad máxima la fija el propio menú y la hace cumplir la base de datos. Un menú no se borra: se oculta o se
 * retira con su motivo.
 *
 * @property int $id
 * @property string $uuid
 * @property int $sitio_id
 * @property int $ubicacion_menu_id
 * @property string $clave
 * @property string $nombre
 * @property string|null $descripcion
 * @property int $maxima_profundidad
 * @property bool $es_visible
 * @property int $orden
 * @property Carbon|null $fecha_publicacion
 * @property Carbon|null $retirado_en
 * @property string|null $motivo_retiro
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read UbicacionMenu $ubicacion
 * @property-read int|null $items_count
 */
#[Fillable([
    'sitio_id', 'ubicacion_menu_id', 'clave', 'nombre', 'descripcion', 'maxima_profundidad', 'es_visible', 'orden',
    'fecha_publicacion', 'retirado_en', 'motivo_retiro', 'created_by', 'updated_by',
])]
final class Menu extends Model
{
    use HasUuids;

    protected $table = 'cms.menu';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'es_visible' => 'boolean',
            'maxima_profundidad' => 'integer',
            'orden' => 'integer',
            'fecha_publicacion' => 'datetime',
            'retirado_en' => 'datetime',
        ];
    }

    /** @return BelongsTo<UbicacionMenu, $this> */
    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(UbicacionMenu::class, 'ubicacion_menu_id');
    }

    /** @return HasMany<MenuItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'menu_id');
    }
}
