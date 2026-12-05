<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tipo de documento publicable de la Resolución 1519 de 2020 (informe, plan, manual, acta...).
 *
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 * @property bool $esta_activo
 */
#[Fillable(['codigo', 'nombre', 'descripcion', 'orden', 'esta_activo', 'fuente_legal'])]
final class TipoDocumentoPublicable extends Model
{
    protected $table = 'ref.tipos_documento_publicable';

    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['esta_activo' => 'boolean'];
    }
}
