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
 * @property string $uuid
 * @property string $nombre
 * @property int|null $entidad_id
 * @property int|null $dependencia_padre_id
 * @property string|null $codigo
 * @property int $nivel_jerarquia
 * @property string|null $extension
 * @property string|null $correo
 * @property string|null $funciones
 * @property string|null $responsable_nombre
 * @property string|null $responsable_cargo
 * @property int $orden
 * @property Carbon|null $fecha_publicacion
 * @property Carbon|null $retirado_en
 * @property string|null $motivo_retiro
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable([
    'uuid', 'entidad_id', 'dependencia_padre_id', 'codigo', 'nombre', 'nivel_jerarquia',
    'extension', 'correo', 'funciones', 'responsable_nombre', 'responsable_cargo', 'responsable_id', 'orden',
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

    /** @return BelongsTo<User, $this> */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    /** @return HasMany<Tramite, $this> */
    public function tramites(): HasMany
    {
        return $this->hasMany(Tramite::class, 'dependencia_id');
    }
}
