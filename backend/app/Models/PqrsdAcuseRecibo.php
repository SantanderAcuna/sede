<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * La constancia de que se emitió el acuse de recibo de una solicitud (matriz fila 252): siempre
 * en pantalla, y por correo cuando la persona dio uno.
 *
 * @property int $id
 * @property int $solicitud_id
 * @property Carbon $emitido_en
 * @property bool $enviado_por_correo
 */
#[Fillable(['solicitud_id', 'emitido_en', 'enviado_por_correo'])]
final class PqrsdAcuseRecibo extends Model
{
    protected $table = 'pqrsd.acuse_recibo';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['emitido_en' => 'datetime', 'enviado_por_correo' => 'boolean'];
    }
}
