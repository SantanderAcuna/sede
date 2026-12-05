<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Documento de transparencia tal como lo ve el público: una fila de `doc.v_documento_publico`.
 *
 * La vista ya filtra lo que no se puede publicar (borradores y retirados), así que este
 * modelo es de solo lectura y es lo único que el rol de lectura puede consultar de `doc`.
 *
 * @property string $uuid
 * @property string $slug
 * @property string $titulo
 * @property string|null $descripcion
 * @property string $tipo_codigo
 * @property string $tipo_nombre
 * @property int $subseccion
 * @property Carbon|null $fecha_documento
 * @property int|null $vigencia
 * @property bool $formato_abierto
 * @property string|null $archivo_uuid
 * @property string|null $url_externa
 * @property Carbon $fecha_publicacion
 */
final class DocumentoPublico extends Model
{
    protected $table = 'doc.v_documento_publico';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha_documento' => 'date',
            'formato_abierto' => 'boolean',
            'fecha_publicacion' => 'datetime',
        ];
    }

    /** @return BelongsTo<FileMedia, $this> */
    public function archivo(): BelongsTo
    {
        return $this->belongsTo(FileMedia::class, 'archivo_uuid', 'uuid');
    }
}
