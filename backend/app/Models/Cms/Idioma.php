<?php

declare(strict_types=1);

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Idioma de una versión de página. Solo `es-CO` está activo en F7 (D-34); el modelo conserva el resto.
 *
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 * @property bool $esta_activo
 */
#[Fillable(['codigo', 'nombre', 'descripcion', 'orden', 'esta_activo', 'fuente_legal'])]
final class Idioma extends Model
{
    /** Idioma de las versiones que muestra el panel por omisión: el único activo en F7 (D-34). */
    public const CODIGO_POR_OMISION = 'es-CO';

    protected $table = 'cms.idioma';

    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['esta_activo' => 'boolean'];
    }
}
