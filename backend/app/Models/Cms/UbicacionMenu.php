<?php

declare(strict_types=1);

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;

/**
 * Lugar del sitio donde se muestra un menú (catálogo `cms.ubicacion_menu`).
 *
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 */
final class UbicacionMenu extends Model
{
    protected $table = 'cms.ubicacion_menu';

    public $timestamps = false;
}
