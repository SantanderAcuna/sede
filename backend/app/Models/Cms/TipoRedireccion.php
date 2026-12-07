<?php

declare(strict_types=1);

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;

/**
 * Clase de redirección: permanente (301), temporal (302) o contenido eliminado (410). El catálogo lo siembra la migración.
 *
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 */
final class TipoRedireccion extends Model
{
    protected $table = 'cms.tipo_redireccion';

    public $timestamps = false;
}
