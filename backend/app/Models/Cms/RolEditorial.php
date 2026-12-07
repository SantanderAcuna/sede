<?php

declare(strict_types=1);

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;

/**
 * Rol dentro del flujo editorial: editor, revisor, aprobador o administrador de contenido.
 *
 * Es distinto de los roles de Spatie: aquel dice a qué pantallas entra una persona; este dice qué paso del flujo de
 * una sección puede dar. El catálogo lo siembra la migración.
 *
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 */
final class RolEditorial extends Model
{
    protected $table = 'cms.rol_editorial';

    public $timestamps = false;
}
