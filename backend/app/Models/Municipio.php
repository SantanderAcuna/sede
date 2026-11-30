<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Municipio del catálogo DANE (`ref.municipios`).
 */
#[Fillable(['codigo', 'nombre', 'descripcion', 'orden', 'esta_activo', 'fuente_legal', 'departamento_id'])]
final class Municipio extends Model
{
    protected $table = 'ref.municipios';

    /** @return BelongsTo<Departamento, $this> */
    public function departamento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class, 'departamento_id');
    }
}
