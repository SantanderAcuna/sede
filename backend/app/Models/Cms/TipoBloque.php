<?php

declare(strict_types=1);

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;

/**
 * Tipo de bloque de contenido (texto, imagen, galería…); el catálogo lo siembra la migración.
 *
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 */
final class TipoBloque extends Model
{
    protected $table = 'cms.tipo_bloque';

    public $timestamps = false;
}
