<?php

declare(strict_types=1);

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;

/**
 * Clase de aviso del sitio: información, advertencia, urgente o mantenimiento. El catálogo lo siembra la migración.
 *
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 */
final class TipoAviso extends Model
{
    protected $table = 'cms.tipo_aviso';

    public $timestamps = false;
}
