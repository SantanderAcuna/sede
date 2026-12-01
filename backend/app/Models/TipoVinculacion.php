<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Catálogo `ref.tipos_vinculacion`. */
final class TipoVinculacion extends Model
{
    protected $table = 'ref.tipos_vinculacion';

    /** @var list<string> */
    protected $fillable = ['codigo', 'nombre', 'orden', 'esta_activo'];
}
