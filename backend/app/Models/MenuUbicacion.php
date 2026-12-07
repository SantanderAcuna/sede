<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Ubicación del menú (catálogo alineado con `cms.ubicacion_menu` de F7).
 *
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 * @property int $orden
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class MenuUbicacion extends Model
{
    protected $table = 'menu_ubicaciones';

    /** @var list<string> */
    protected $fillable = ['codigo', 'nombre', 'orden'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['orden' => 'integer'];
    }

    /** @return HasMany<Menu, $this> */
    public function menus(): HasMany
    {
        return $this->hasMany(Menu::class, 'ubicacion_id');
    }
}
