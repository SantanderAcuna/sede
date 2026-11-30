<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo de redes sociales que una entidad puede publicar.
 */
#[Fillable(['codigo', 'nombre', 'descripcion', 'orden', 'esta_activo', 'fuente_legal'])]
final class RedSocial extends Model
{
    protected $table = 'ref.redes_sociales';
}
