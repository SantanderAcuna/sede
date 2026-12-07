<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Departamento del catálogo DANE (`ref.departamentos`).
 */
#[Fillable(['codigo', 'nombre', 'descripcion', 'orden', 'esta_activo', 'fuente_legal'])]
final class Departamento extends Model
{
    protected $table = 'ref.departamentos';

    /** @return HasMany<Municipio, $this> */
    public function municipios(): HasMany
    {
        return $this->hasMany(Municipio::class, 'departamento_id');
    }
}
