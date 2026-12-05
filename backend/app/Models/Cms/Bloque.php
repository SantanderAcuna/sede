<?php

declare(strict_types=1);

namespace App\Models\Cms;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Bloque de contenido de una versión de página: la superclase de los diez subtipos (texto, medio, video, galería, enlace,
 * acordeón, lista, aviso, documento y formulario).
 *
 * Aquí solo está lo común: tipo, región, orden y apariencia. El contenido propio vive en la tabla de su subtipo y se
 * lee y escribe con `BloqueService`. Un bloque solo cambia mientras su versión está en borrador.
 *
 * @property int $id
 * @property string $uuid
 * @property int $pagina_version_id
 * @property int $tipo_bloque_id
 * @property int $region_id
 * @property int $orden
 * @property bool $visible
 * @property string|null $clase_css
 * @property string|null $ancla
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read PaginaVersion $version
 * @property-read TipoBloque $tipo
 * @property-read RegionBloque $region
 */
#[Fillable(['pagina_version_id', 'tipo_bloque_id', 'region_id', 'orden', 'visible', 'clase_css', 'ancla', 'created_by', 'updated_by'])]
final class Bloque extends Model
{
    use HasUuids;

    protected $table = 'cms.bloque';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['visible' => 'boolean'];
    }

    /** @return BelongsTo<PaginaVersion, $this> */
    public function version(): BelongsTo
    {
        return $this->belongsTo(PaginaVersion::class, 'pagina_version_id');
    }

    /** @return BelongsTo<TipoBloque, $this> */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoBloque::class, 'tipo_bloque_id');
    }

    /** @return BelongsTo<RegionBloque, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(RegionBloque::class, 'region_id');
    }
}
