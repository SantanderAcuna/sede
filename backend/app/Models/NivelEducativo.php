<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Catálogo `ref.niveles_educativos`. */
final class NivelEducativo extends Model
{
    protected $table = 'ref.niveles_educativos';

    /** @var list<string> */
    protected $fillable = ['codigo', 'nombre', 'orden', 'esta_activo'];
}
