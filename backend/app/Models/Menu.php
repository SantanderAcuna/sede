<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Traits\HasUuids;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Models\Role;

/**
 * Elemento del menú de navegación.
 *
 * @property int $id
 * @property string $uuid
 * @property string $slug
 * @property string $etiqueta
 * @property string|null $ruta
 * @property string|null $descripcion
 * @property int $orden
 * @property bool $visible
 * @property string $tipo
 * @property list<string>|null $roles
 * @property string $ambito
 * @property int|null $ubicacion_id
 * @property bool $activo
 * @property bool $en_sitemap
 * @property bool $en_mapa_sitio
 * @property string|null $icono
 * @property string|null $permiso
 * @property Carbon|null $retirado_en
 * @property string|null $motivo_retiro
 * @property int|null $menu_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class Menu extends Model
{
    use HasUuids;

    protected $table = 'menus';

    /** @var list<string> */
    protected $fillable = [
        'slug',
        'etiqueta',
        'ruta',
        'descripcion',
        'orden',
        'visible',
        'tipo',
        'roles',
        'menu_id',
        'ambito',
        'ubicacion_id',
        'activo',
        'en_sitemap',
        'en_mapa_sitio',
        'icono',
        'permiso',
        'retirado_en',
        'motivo_retiro',
        'created_by',
        'updated_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'visible' => 'boolean',
            'roles' => 'array',
            'activo' => 'boolean',
            'en_sitemap' => 'boolean',
            'en_mapa_sitio' => 'boolean',
            'retirado_en' => 'datetime',
        ];
    }

    /**
     * Submenús de segundo nivel.
     *
     * @return HasMany<Menu, $this>
     */
    public function hijos(): HasMany
    {
        return $this->hasMany(Menu::class, 'menu_id')->orderBy('orden');
    }

    /** @return BelongsTo<MenuUbicacion, $this> */
    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(MenuUbicacion::class, 'ubicacion_id');
    }

    /**
     * Roles de acceso (Spatie) que pueden ver este ítem en el panel.
     *
     * @return BelongsToMany<Role, $this>
     */
    public function rolesAsignados(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'menu_role', 'menu_id', 'role_id');
    }

    /**
     * Ítems publicables del sitio: ámbito sitio, activos, no retirados y de una
     * ubicación concreta (o de cualquiera).
     *
     * @param  Builder<Menu>  $query
     * @return Builder<Menu>
     */
    public function scopeSitio(Builder $query, ?string $ubicacion = null): Builder
    {
        return $query
            ->where('ambito', 'sitio')
            ->where('activo', true)
            ->whereNull('retirado_en')
            ->when($ubicacion !== null, function (Builder $q) use ($ubicacion): void {
                $q->whereHas('ubicacion', fn (Builder $u) => $u->where('codigo', $ubicacion));
            });
    }

    /**
     * Raíces del menú (elementos de primer nivel).
     *
     * @param  Builder<Menu>  $query
     * @return Builder<Menu>
     */
    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('menu_id')->orderBy('orden');
    }

    /**
     * Filtra por rol. Si el ítem no tiene roles definidos, es visible para todos.
     *
     * @param  Builder<Menu>  $query
     * @return Builder<Menu>
     */
    public function scopeForRol(Builder $query, ?string $rol): Builder
    {
        if ($rol === null) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($rol): Builder {
            return $q->whereNull('roles')
                ->orWhereJsonContains('roles', $rol);
        });
    }
}
