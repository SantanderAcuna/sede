<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Una dependencia de la Alcaldía responsable de trámites (Hacienda, Movilidad, Planeación…).
 *
 * @property int $id
 * @property string $nombre
 * @property int|null $entidad_id
 * @property int|null $dependencia_padre_id
 * @property int|null $tipo_dependencia_id
 * @property string|null $codigo
 * @property string|null $sigla
 * @property string|null $descripcion
 * @property bool $activa
 * @property bool $es_destino_solicitudes
 * @property int $nivel_jerarquia
 * @property int $orden
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable([
    'uuid', 'entidad_id', 'dependencia_padre_id', 'codigo', 'nombre', 'nivel_jerarquia',
    'extension', 'correo', 'funciones', 'responsable_nombre', 'responsable_cargo', 'orden',
    'fecha_publicacion', 'retirado_en', 'motivo_retiro',
])]
final class Dependencia extends Model
{
    protected $table = 'ent.dependencia';

    /** @return BelongsTo<Entidad, $this> */
    public function entidad(): BelongsTo
    {
        return $this->belongsTo(Entidad::class, 'entidad_id');
    }

    /** @return BelongsTo<self, $this> */
    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'dependencia_padre_id');
    }

    /** @return HasMany<self, $this> */
    public function hijas(): HasMany
    {
        return $this->hasMany(self::class, 'dependencia_padre_id');
    }

    /** @return HasMany<Tramite, $this> */
    public function tramites(): HasMany
    {
        return $this->hasMany(Tramite::class, 'dependencia_id');
    }
}
