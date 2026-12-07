<?php

declare(strict_types=1);

namespace App\Models\Cms;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Rol editorial que un usuario tiene sobre una sección del árbol de páginas.
 *
 * Alcanza a la página raíz de la sección y a todas sus descendientes. Un mismo usuario puede tener varios roles sobre la
 * misma sección, pero no repetir uno.
 *
 * @property int $id
 * @property int $usuario_id
 * @property int $pagina_raiz_id
 * @property int $rol_editorial_id
 * @property Carbon|null $otorgado_en
 * @property int|null $otorgado_por
 * @property-read Pagina $pagina
 * @property-read RolEditorial $rol
 * @property-read User|null $otorgante
 */
#[Fillable(['usuario_id', 'pagina_raiz_id', 'rol_editorial_id', 'otorgado_por'])]
final class PermisoSeccion extends Model
{
    protected $table = 'cms.permiso_seccion';

    public const UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['otorgado_en' => 'datetime'];
    }

    /** @return BelongsTo<Pagina, $this> */
    public function pagina(): BelongsTo
    {
        return $this->belongsTo(Pagina::class, 'pagina_raiz_id');
    }

    /** @return BelongsTo<RolEditorial, $this> */
    public function rol(): BelongsTo
    {
        return $this->belongsTo(RolEditorial::class, 'rol_editorial_id');
    }

    /** @return BelongsTo<User, $this> */
    public function otorgante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'otorgado_por');
    }
}
