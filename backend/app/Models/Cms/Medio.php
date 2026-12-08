<?php

declare(strict_types=1);

namespace App\Models\Cms;

use App\Models\FileMedia;
use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Ficha editorial de un archivo de la mediateca de un sitio.
 *
 * El archivo en sí (bytes, ruta, tipo, tamaño y hash) vive en `file_media`, la tabla que centraliza los archivos del
 * sistema; la ficha agrega lo que el CMS necesita para publicarlo: nombre, texto alternativo por defecto, crédito,
 * licencia, dimensiones e idioma. Un mismo archivo tiene una sola ficha por sitio.
 *
 * @property int $id
 * @property string $uuid
 * @property int $sitio_id
 * @property int $tipo_medio_id
 * @property string $file_media_uuid
 * @property string $nombre
 * @property int|null $ancho_px
 * @property int|null $alto_px
 * @property string|null $alt_defecto
 * @property string|null $credito
 * @property string|null $licencia
 * @property int|null $idioma_id
 * @property int|null $subido_por
 * @property bool $es_decorativo
 * @property bool $es_publico
 * @property Carbon|null $retirado_en
 * @property string|null $motivo_retiro
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TipoMedio $tipo
 * @property-read Idioma|null $idioma
 * @property-read FileMedia $archivo
 * @property-read Collection<int, MedioVariante> $variantes
 */
#[Fillable([
    'sitio_id', 'tipo_medio_id', 'file_media_uuid', 'nombre', 'ancho_px', 'alto_px', 'alt_defecto', 'es_decorativo', 'credito', 'licencia',
    'idioma_id', 'subido_por', 'es_publico', 'retirado_en', 'motivo_retiro', 'created_by', 'updated_by',
])]
final class Medio extends Model
{
    use HasUuids;

    protected $table = 'cms.medio';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['es_publico' => 'boolean', 'es_decorativo' => 'boolean', 'retirado_en' => 'datetime'];
    }

    /** @return BelongsTo<TipoMedio, $this> */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoMedio::class, 'tipo_medio_id');
    }

    /** @return BelongsTo<Idioma, $this> */
    public function idioma(): BelongsTo
    {
        return $this->belongsTo(Idioma::class, 'idioma_id');
    }

    /** @return BelongsTo<FileMedia, $this> */
    public function archivo(): BelongsTo
    {
        return $this->belongsTo(FileMedia::class, 'file_media_uuid', 'uuid');
    }

    /** @return HasMany<MedioVariante, $this> */
    public function variantes(): HasMany
    {
        return $this->hasMany(MedioVariante::class, 'medio_id')->orderBy('ancho_px');
    }
}
