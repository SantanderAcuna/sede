<?php

declare(strict_types=1);

namespace App\Models\Cms;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Sitio del CMS: el sitio principal de la entidad o el micrositio de una dependencia (Decreto Ley 2106/2019 art. 14).
 *
 * @property int $id
 * @property string $uuid
 * @property int $entidad_id
 * @property int $tipo_sitio_id
 * @property int|null $dependencia_id
 * @property int|null $sitio_padre_id
 * @property string|null $slug
 * @property string $nombre
 * @property string|null $dominio_principal
 * @property int $idioma_principal_id
 * @property string $url_base
 * @property bool $activo
 */
#[Fillable([
    'uuid', 'entidad_id', 'tipo_sitio_id', 'dependencia_id', 'sitio_padre_id', 'slug', 'nombre', 'dominio_principal',
    'idioma_principal_id', 'url_base', 'activo', 'analitica_id', 'created_by', 'updated_by',
])]
final class Sitio extends Model
{
    use HasUuids;

    protected $table = 'cms.sitio';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    /** @return HasMany<Pagina, $this> */
    public function paginas(): HasMany
    {
        return $this->hasMany(Pagina::class, 'sitio_id');
    }

    /** @return BelongsTo<Idioma, $this> */
    public function idiomaPrincipal(): BelongsTo
    {
        return $this->belongsTo(Idioma::class, 'idioma_principal_id');
    }
}
