<?php

declare(strict_types=1);

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Una opción de un campo de selección: el valor que viaja y la etiqueta que se muestra.
 *
 * @property int $id
 * @property int $campo_id
 * @property string $valor
 * @property string $etiqueta
 * @property int $orden
 */
#[Fillable(['campo_id', 'valor', 'etiqueta', 'orden'])]
final class CampoOpcion extends Model
{
    protected $table = 'cms.campo_opcion';

    public const UPDATED_AT = null;
}
