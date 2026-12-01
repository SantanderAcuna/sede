<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Un adjunto de una solicitud. El archivo vive en el disco privado `PqrsdSolicitud::ANEXO_DISCO`;
 * aquí sólo está su ruta, el nombre original y lo necesario para auditarlo.
 *
 * @property int $id
 * @property int $solicitud_id
 * @property string $nombre_original
 * @property string $ruta
 * @property string $mime
 * @property int $tamano_bytes
 */
#[Fillable(['solicitud_id', 'nombre_original', 'ruta', 'mime', 'tamano_bytes'])]
final class PqrsdAnexo extends Model
{
    protected $table = 'pqrsd.anexo';
}
