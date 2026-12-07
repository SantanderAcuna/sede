<?php

declare(strict_types=1);

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;

/**
 * Clase de campo de un formulario: texto, texto largo, correo, teléfono, fecha, número, selección, casilla o archivo.
 * El catálogo lo siembra la migración.
 *
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 */
final class TipoCampo extends Model
{
    protected $table = 'cms.tipo_campo';

    public $timestamps = false;
}
