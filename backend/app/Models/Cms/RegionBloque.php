<?php

declare(strict_types=1);

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;

/**
 * Región de una página donde se colocan los bloques (portada, principal, lateral, pie…); el catálogo lo siembra la migración.
 *
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 */
final class RegionBloque extends Model
{
    protected $table = 'cms.region';

    public $timestamps = false;
}
