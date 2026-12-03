<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Vinculación de una persona con una dependencia y un tipo de vinculación.
 *
 * @property int $id
 * @property string $uuid
 * @property string $cargo
 * @property int $persona_id
 * @property Persona $persona La persona vinculada; la clave foránea es obligatoria, así que nunca es nula.
 * @property int $dependencia_id
 * @property bool $es_responsable Dirige la dependencia de este vínculo; a lo sumo uno vigente por dependencia.
 * @property Carbon|null $retirado_en
 * @property string|null $correo_institucional
 * @property string|null $telefono_institucional
 * @property Carbon $desde Inicio de la vinculación (columna `date`, sin hora).
 * @property Carbon|null $hasta Fin de la vinculación; null mientras sigue vigente.
 */
#[Fillable([
    'uuid', 'persona_id', 'dependencia_id', 'tipo_vinculacion_id', 'cargo',
    'correo_institucional', 'telefono_institucional', 'escala_salarial_id',
    'desde', 'hasta', 'acto', 'fecha_publicacion', 'retirado_en', 'motivo_retiro',
    'created_by', 'updated_by', 'es_responsable',
])]
final class Vinculacion extends Model
{
    use HasUuids;

    protected $table = 'per.vinculacion';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'es_responsable' => 'boolean',
            'desde' => 'date',
            'hasta' => 'date',
            'fecha_publicacion' => 'datetime',
            'retirado_en' => 'datetime',
        ];
    }

    /**
     * Vínculos vigentes: no retirados y sin fecha de fin, o con fecha de fin hoy o después.
     *
     * Es la misma regla de la vista pública de servidores: sin `hasta` la vinculación no tiene fin, y con
     * `hasta` vale hasta esa fecha inclusive.
     *
     * @param  Builder<Vinculacion>  $consulta
     * @return Builder<Vinculacion>
     */
    public function scopeVigentes(Builder $consulta): Builder
    {
        return $consulta
            ->whereNull('retirado_en')
            ->where(fn (Builder $fechas): Builder => $fechas->whereNull('hasta')->orWhere('hasta', '>=', Carbon::today()->toDateString()));
    }

    /**
     * ¿Esta vinculación está vigente hoy? (misma regla que `scopeVigentes`).
     */
    public function estaVigente(): bool
    {
        return $this->retirado_en === null && ($this->hasta === null || ! $this->hasta->isBefore(Carbon::today()));
    }

    /** @return BelongsTo<Persona, $this> */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    /** @return BelongsTo<Dependencia, $this> */
    public function dependencia(): BelongsTo
    {
        return $this->belongsTo(Dependencia::class, 'dependencia_id');
    }

    /** @return BelongsTo<TipoVinculacion, $this> */
    public function tipoVinculacion(): BelongsTo
    {
        return $this->belongsTo(TipoVinculacion::class, 'tipo_vinculacion_id');
    }

    /** @return BelongsTo<EscalaSalarial, $this> */
    public function escala(): BelongsTo
    {
        return $this->belongsTo(EscalaSalarial::class, 'escala_salarial_id');
    }

    /** @return HasOne<VinculacionContrato, $this> */
    public function contrato(): HasOne
    {
        return $this->hasOne(VinculacionContrato::class, 'vinculacion_id');
    }
}
