<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Traits\HasUuids;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Entidad institucional titular de la sede electrónica.
 *
 * @property int $id
 * @property string $uuid
 * @property string $nombre
 * @property string|null $sigla
 * @property string|null $nit
 * @property string|null $direccion
 * @property string|null $municipio
 * @property string|null $departamento
 * @property string|null $pais
 * @property string|null $telefono
 * @property string|null $linea_atencion
 * @property string|null $linea_gratuita
 * @property string|null $linea_anticorrupcion
 * @property string|null $correo_atencion
 * @property string|null $correo_notificaciones_judiciales
 * @property string|null $horario
 * @property string|null $codigo_postal
 * @property string|null $dominio
 * @property int|null $entidad_padre_id
 * @property string|null $mision
 * @property string|null $vision
 * @property string|null $logo
 * @property list<array{red:string,url:string}> $redes
 * @property list<array{slug:string,nombre:string}> $politicas
 * @property list<string> $datos_por_confirmar
 * @property Carbon|null $fecha_publicacion
 * @property Carbon|null $retirado_en
 * @property string|null $motivo_retiro
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @use HasFactory<EntidadFactory>
 */
final class Entidad extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'ent.entidad';

    /** @var list<string> */
    protected $fillable = [
        'uuid',
        'entidad_padre_id',
        'mision',
        'vision',
        'fecha_publicacion',
        'retirado_en',
        'motivo_retiro',
        'funciones',
        'nombre',
        'sigla',
        'nit',
        'direccion',
        'municipio',
        'departamento',
        'pais',
        'telefono',
        'linea_atencion',
        'linea_gratuita',
        'linea_anticorrupcion',
        'correo_atencion',
        'correo_notificaciones_judiciales',
        'horario',
        'codigo_postal',
        'dominio',
        'logo',
        'redes',
        'politicas',
        'datos_por_confirmar',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'redes' => 'array',
            'politicas' => 'array',
            'datos_por_confirmar' => 'array',
            'fecha_publicacion' => 'datetime',
            'retirado_en' => 'datetime',
        ];
    }

    /** @return BelongsTo<self, $this> */
    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'entidad_padre_id');
    }

    /**
     * Limita la consulta a la entidad raíz: la Alcaldía, la única sin entidad padre.
     *
     * Las entidades adscritas (institutos, empresas, departamentos administrativos) cuelgan
     * de ella. Toda lectura de «la entidad» del sitio o del panel pasa por aquí: sin este
     * filtro, `first()` devuelve una fila cualquiera del montículo.
     *
     * @param  Builder<self>  $consulta  Consulta sobre `ent.entidad`.
     * @return Builder<self> La misma consulta, filtrada a la raíz (a lo sumo una fila).
     */
    public function scopeRaiz(Builder $consulta): Builder
    {
        return $consulta->whereNull('entidad_padre_id');
    }

    /** @return HasMany<self, $this> */
    public function hijas(): HasMany
    {
        return $this->hasMany(self::class, 'entidad_padre_id');
    }

    /** @return HasMany<Dependencia, $this> */
    public function dependencias(): HasMany
    {
        return $this->hasMany(Dependencia::class, 'entidad_id');
    }

    /** @return HasMany<Sede, $this> */
    public function sedes(): HasMany
    {
        return $this->hasMany(Sede::class, 'entidad_id');
    }
}
