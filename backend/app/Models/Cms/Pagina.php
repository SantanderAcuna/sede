<?php

declare(strict_types=1);

namespace App\Models\Cms;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Página del árbol de un sitio: sin ciclos, máximo 8 niveles y una sola portada (reglas de la base de datos).
 *
 * Su contenido vive en las versiones (`cms.pagina_version`, F7.2b); aquí está solo la identidad y la posición.
 *
 * @property int $id
 * @property string $uuid
 * @property int $sitio_id
 * @property int $tipo_pagina_id
 * @property int|null $pagina_padre_id
 * @property string $clave
 * @property bool $es_inicio
 * @property int $orden
 * @property bool $requiere_autenticacion
 * @property bool $visible_mapa_sitio
 * @property bool $activa
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Sitio $sitio
 * @property-read TipoPagina $tipo
 * @property-read Pagina|null $padre
 * @property-read Collection<int, PaginaRuta> $rutas
 */
#[Fillable([
    'uuid', 'sitio_id', 'tipo_pagina_id', 'pagina_padre_id', 'plantilla_id', 'clave', 'es_inicio', 'orden',
    'requiere_autenticacion', 'visible_mapa_sitio', 'activa', 'created_by', 'updated_by',
])]
final class Pagina extends Model
{
    use HasUuids;

    protected $table = 'cms.pagina';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'es_inicio' => 'boolean',
            'requiere_autenticacion' => 'boolean',
            'visible_mapa_sitio' => 'boolean',
            'activa' => 'boolean',
        ];
    }

    /** @return BelongsTo<Sitio, $this> */
    public function sitio(): BelongsTo
    {
        return $this->belongsTo(Sitio::class, 'sitio_id');
    }

    /** @return BelongsTo<TipoPagina, $this> */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoPagina::class, 'tipo_pagina_id');
    }

    /** @return BelongsTo<Pagina, $this> */
    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'pagina_padre_id');
    }

    /** @return HasMany<PaginaRuta, $this> */
    public function rutas(): HasMany
    {
        return $this->hasMany(PaginaRuta::class, 'pagina_id');
    }
}
