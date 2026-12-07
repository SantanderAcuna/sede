<?php

declare(strict_types=1);

namespace App\Models\Cms;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Formulario configurable que una página puede mostrar mediante un bloque (`cms.bloque_formulario`).
 *
 * El sitio dibuja el formulario con sus campos y lo envía por `fetch` a `accion`, que debe ser una ruta propia del sitio
 * y siempre por `POST`. Un formulario que alguna página usa no se borra: se desactiva.
 *
 * @property int $id
 * @property string $uuid
 * @property int $sitio_id
 * @property string $clave
 * @property string $nombre
 * @property string $accion
 * @property string $metodo
 * @property string $mensaje_exito
 * @property string $mensaje_error
 * @property bool $activo
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $campos_count
 */
#[Fillable(['sitio_id', 'clave', 'nombre', 'accion', 'metodo', 'mensaje_exito', 'mensaje_error', 'activo', 'created_by', 'updated_by'])]
final class Formulario extends Model
{
    use HasUuids;

    protected $table = 'cms.formulario';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    /** @return HasMany<FormularioCampo, $this> */
    public function campos(): HasMany
    {
        return $this->hasMany(FormularioCampo::class, 'formulario_id')->orderBy('orden')->orderBy('id');
    }
}
