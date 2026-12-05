<?php

declare(strict_types=1);

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Estado editorial de una versión: borrador, en revisión, aprobado, programado, publicado, retirado o archivado.
 *
 * Los pasos permitidos entre estados y el rol que exige cada uno viven en `cms.transicion_estado`.
 *
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 */
#[Fillable(['codigo', 'nombre', 'descripcion', 'orden', 'esta_activo', 'fuente_legal'])]
final class EstadoContenido extends Model
{
    protected $table = 'cms.estado_contenido';

    public $timestamps = false;
}
