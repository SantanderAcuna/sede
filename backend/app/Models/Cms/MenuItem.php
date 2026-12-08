<?php

declare(strict_types=1);

namespace App\Models\Cms;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ítem de un menú: apunta a una página del CMS o a una dirección (externa o ruta del propio sitio).
 *
 * Un ítem publicado no se borra (la base de datos lo impide, Res. 1519/2020 art. 5): se retira con `retirado_en`.
 *
 * @property int $id
 * @property string $uuid
 * @property int $menu_id
 * @property int|null $menu_item_padre_id
 * @property int|null $pagina_id
 * @property string $etiqueta
 * @property string|null $url_externa
 * @property int $orden
 * @property string|null $icono
 * @property string $target
 * @property string|null $rel
 * @property bool $es_visible
 * @property Carbon|null $vigente_desde
 * @property Carbon|null $vigente_hasta
 * @property Carbon|null $fecha_publicacion
 * @property Carbon|null $retirado_en
 * @property string|null $motivo_retiro
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Pagina|null $pagina
 * @property-read MenuItem|null $padre
 * @property-read Menu $menu
 */
#[Fillable([
    'menu_id', 'menu_item_padre_id', 'pagina_id', 'etiqueta', 'url_externa', 'orden', 'icono', 'target', 'rel',
    'es_visible', 'vigente_desde', 'vigente_hasta', 'fecha_publicacion', 'retirado_en', 'motivo_retiro', 'created_by', 'updated_by',
])]
final class MenuItem extends Model
{
    use HasUuids;

    protected $table = 'cms.menu_item';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'es_visible' => 'boolean',
            'orden' => 'integer',
            'vigente_desde' => 'date',
            'vigente_hasta' => 'date',
            'fecha_publicacion' => 'datetime',
            'retirado_en' => 'datetime',
        ];
    }

    /** @return BelongsTo<Pagina, $this> */
    public function pagina(): BelongsTo
    {
        return $this->belongsTo(Pagina::class, 'pagina_id');
    }

    /** @return BelongsTo<MenuItem, $this> */
    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'menu_item_padre_id');
    }

    /** @return BelongsTo<Menu, $this> */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'menu_id');
    }
}
