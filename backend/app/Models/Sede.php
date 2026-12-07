<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Sede física de atención de una entidad, ubicada en el catálogo DANE.
 */
#[Fillable([
    'uuid', 'entidad_id', 'nombre', 'direccion', 'departamento_id', 'municipio_id',
    'corregimiento', 'telefono', 'correo', 'codigo_postal', 'es_principal',
    'fecha_publicacion', 'retirado_en', 'motivo_retiro',
])]
final class Sede extends Model
{
    protected $table = 'ent.sede';

    /** @return BelongsTo<Entidad, $this> */
    public function entidad(): BelongsTo
    {
        return $this->belongsTo(Entidad::class, 'entidad_id');
    }

    /** @return BelongsTo<Departamento, $this> */
    public function departamento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class, 'departamento_id');
    }

    /** @return BelongsTo<Municipio, $this> */
    public function municipio(): BelongsTo
    {
        return $this->belongsTo(Municipio::class, 'municipio_id');
    }

    /** @return HasMany<HorarioAtencion, $this> */
    public function horarios(): HasMany
    {
        return $this->hasMany(HorarioAtencion::class, 'sede_id');
    }
}
