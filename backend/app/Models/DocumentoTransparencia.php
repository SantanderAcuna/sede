<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Documento publicable de una de las diez subsecciones de transparencia (Ley 1712).
 *
 * Es público cuando tiene `fecha_publicacion` y no tiene `retirado_en`; el retiro es lógico y guarda
 * su motivo. El archivo vive en `file_media` (`archivo_uuid`); `url_externa` cubre el documento que la
 * entidad no aloja. Al menos uno de los dos existe, lo garantiza la base de datos.
 *
 * @property int $id
 * @property string $uuid
 * @property string $slug
 * @property string $titulo
 * @property string|null $descripcion
 * @property int $tipo_id
 * @property int $subseccion Número de la subsección de la ley, de 1 a 10.
 * @property Carbon|null $fecha_documento
 * @property bool $formato_abierto
 * @property string|null $archivo_uuid
 * @property string|null $url_externa
 * @property Carbon|null $fecha_publicacion
 * @property Carbon|null $retirado_en
 * @property string|null $motivo_retiro
 */
#[Fillable([
    'uuid', 'slug', 'titulo', 'descripcion', 'tipo_id', 'subseccion', 'fecha_documento', 'formato_abierto',
    'archivo_uuid', 'url_externa', 'fecha_publicacion', 'retirado_en', 'motivo_retiro', 'created_by', 'updated_by',
])]
final class DocumentoTransparencia extends Model
{
    use HasUuids;

    protected $table = 'doc.documento';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha_documento' => 'date',
            'formato_abierto' => 'boolean',
            'fecha_publicacion' => 'datetime',
            'retirado_en' => 'datetime',
        ];
    }

    /** @return BelongsTo<FileMedia, $this> */
    public function archivo(): BelongsTo
    {
        return $this->belongsTo(FileMedia::class, 'archivo_uuid', 'uuid');
    }

    /** @return BelongsTo<TipoDocumentoPublicable, $this> */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoDocumentoPublicable::class, 'tipo_id');
    }
}
