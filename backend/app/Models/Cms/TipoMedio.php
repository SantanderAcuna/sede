<?php

declare(strict_types=1);

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;

/**
 * Clase de medio de la mediateca: imagen, video, audio, documento, icono o gráfico vectorial. El catálogo lo siembra la migración.
 *
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 */
final class TipoMedio extends Model
{
    protected $table = 'cms.tipo_medio';

    public $timestamps = false;
}
