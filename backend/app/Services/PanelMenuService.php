<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Menu;
use App\Support\Acceso\Huella;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Operaciones del panel sobre el menú del sitio. Delega la persistencia en el
 * modelo y sincroniza los roles de acceso; toda escritura queda auditada.
 *
 * Los menús del sitio público ya se editan en el CMS (F7.7): aquí solo se escriben los del panel. Una escritura sobre un
 * ítem del sitio se rechaza, porque lo que se guardara en esta tabla ya no lo lee el sitio.
 */
final class PanelMenuService
{
    /**
     * @param  array<string, mixed>  $filtros
     * @return LengthAwarePaginator<int, Menu>
     */
    public function listar(array $filtros, int $porPagina): LengthAwarePaginator
    {
        return Menu::query()
            ->with(['ubicacion', 'rolesAsignados'])
            ->when(isset($filtros['ambito']) && $filtros['ambito'] !== '', fn ($q) => $q->where('ambito', $filtros['ambito']))
            ->when(isset($filtros['ubicacion']) && $filtros['ubicacion'] !== '', fn ($q) => $q->whereHas('ubicacion', fn ($u) => $u->where('codigo', $filtros['ubicacion'])))
            ->when(isset($filtros['q']) && $filtros['q'] !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('etiqueta', 'ilike', '%'.$filtros['q'].'%')->orWhere('slug', 'ilike', '%'.$filtros['q'].'%')))
            ->orderBy('ambito')
            ->orderBy('orden')
            ->paginate($porPagina);
    }

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): Menu
    {
        $this->rechazarSiEsDelSitio($datos['ambito'] ?? null);
        $roles = $datos['role_ids'] ?? [];
        unset($datos['role_ids']);
        $datos['created_by'] = Auth::id();

        $menu = Menu::create($datos);
        $menu->rolesAsignados()->sync($roles);
        Huella::deSesion('creado', 'menus', $menu->id, ['campos' => array_keys($datos)]);

        return $menu->load(['ubicacion', 'rolesAsignados']);
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(Menu $menu, array $datos): Menu
    {
        $this->rechazarSiEsDelSitio($menu->ambito);
        $this->rechazarSiEsDelSitio($datos['ambito'] ?? null);
        $roles = array_key_exists('role_ids', $datos) ? $datos['role_ids'] : null;
        unset($datos['role_ids']);
        $antes = $menu->getAttributes();
        $datos['updated_by'] = Auth::id();

        $menu->update($datos);
        if (is_array($roles)) {
            $menu->rolesAsignados()->sync($roles);
        }
        Huella::deSesion('actualizado', 'menus', $menu->id, ['campos' => Huella::diferencias($antes, $menu->getAttributes())]);

        return $menu->fresh(['ubicacion', 'rolesAsignados']) ?? $menu;
    }

    public function retirar(Menu $menu, ?string $motivo): Menu
    {
        $this->rechazarSiEsDelSitio($menu->ambito);
        $menu->update(['retirado_en' => now(), 'motivo_retiro' => $motivo, 'activo' => false, 'updated_by' => Auth::id()]);
        Huella::deSesion('retirado', 'menus', $menu->id, ['campos' => ['retirado_en', 'motivo_retiro', 'activo']]);

        return $menu->fresh(['ubicacion', 'rolesAsignados']) ?? $menu;
    }

    /**
     * @throws ValidationException Si el ámbito es el del sitio público: ese menú se edita en «Menús del sitio».
     */
    private function rechazarSiEsDelSitio(mixed $ambito): void
    {
        if ($ambito === 'sitio') {
            throw ValidationException::withMessages(['ambito' => ['Los menús del sitio se editan en «Menús del sitio», dentro de Contenido.']]);
        }
    }
}
