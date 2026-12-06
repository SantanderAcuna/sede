<?php

declare(strict_types=1);

namespace App\Models\Cms;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ruta (slug) de una página en un idioma: única por sitio e idioma, con una sola canónica por página e idioma.
 *
 * @property int $id
 * @property string $uuid
 * @property int $pagina_id
 * @property int $sitio_id
 * @property int $idioma_id
 * @property string $slug
 * @property bool $es_canonica
 * @property bool $es_actual
 * @property-read Pagina $pagina
 * @property-read Idioma $idioma
 */
#[Fillable(['uuid', 'pagina_id', 'sitio_id', 'idioma_id', 'slug', 'es_canonica', 'es_actual', 'created_by', 'updated_by'])]
final class PaginaRuta extends Model
{
    use HasUuids;

    protected $table = 'cms.pagina_ruta';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['es_canonica' => 'boolean', 'es_actual' => 'boolean'];
    }

    /** @return BelongsTo<Pagina, $this> */
    public function pagina(): BelongsTo
    {
        return $this->belongsTo(Pagina::class, 'pagina_id');
    }

    /** @return BelongsTo<Idioma, $this> */
    public function idioma(): BelongsTo
    {
        return $this->belongsTo(Idioma::class, 'idioma_id');
    }
}
