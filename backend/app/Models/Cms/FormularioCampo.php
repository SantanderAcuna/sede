<?php

declare(strict_types=1);

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un campo de un formulario: su tipo, su nombre técnico, su etiqueta, si es obligatorio y su validación.
 *
 * El `nombre` es la clave con la que viaja el valor en el envío (minúsculas, números y guion bajo, empezando por letra) y
 * no se repite dentro del formulario. Un campo de selección lleva sus opciones.
 *
 * @property int $id
 * @property int $formulario_id
 * @property int $tipo_campo_id
 * @property string $nombre
 * @property string $etiqueta
 * @property string|null $ayuda
 * @property bool $requerido
 * @property int $orden
 * @property string|null $patron_validacion
 * @property string|null $mensaje_error
 * @property string|null $valor_defecto
 * @property-read TipoCampo $tipo
 */
#[Fillable(['formulario_id', 'tipo_campo_id', 'nombre', 'etiqueta', 'ayuda', 'requerido', 'orden', 'patron_validacion', 'mensaje_error', 'valor_defecto'])]
final class FormularioCampo extends Model
{
    protected $table = 'cms.formulario_campo';

    public const UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['requerido' => 'boolean'];
    }

    /** @return BelongsTo<TipoCampo, $this> */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoCampo::class, 'tipo_campo_id');
    }

    /** @return HasMany<CampoOpcion, $this> */
    public function opciones(): HasMany
    {
        return $this->hasMany(CampoOpcion::class, 'campo_id')->orderBy('orden')->orderBy('id');
    }
}
