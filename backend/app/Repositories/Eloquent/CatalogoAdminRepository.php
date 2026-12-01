<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\CatalogoAdminRepositoryInterface;
use App\Models\Contacto;
use App\Models\Dependencia;
use App\Models\Sede;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Implementación Eloquent de los catálogos del panel.
 */
final class CatalogoAdminRepository implements CatalogoAdminRepositoryInterface
{
    /** @return LengthAwarePaginator<int, Dependencia> */
    public function dependencias(int $porPagina): LengthAwarePaginator
    {
        return Dependencia::query()
            ->whereNull('retirado_en')
            ->orderBy('orden')
            ->orderBy('nombre')
            ->paginate($porPagina);
    }

    /** @param array<string, mixed> $datos */
    public function crearDependencia(array $datos): Dependencia
    {
        return Dependencia::create($datos);
    }

    /** @param array<string, mixed> $datos */
    public function actualizarDependencia(Dependencia $dependencia, array $datos): Dependencia
    {
        $dependencia->update($datos);

        return $dependencia->fresh() ?? $dependencia;
    }

    public function retirarDependencia(Dependencia $dependencia, ?string $motivo): Dependencia
    {
        $dependencia->update(['retirado_en' => now(), 'motivo_retiro' => $motivo]);

        return $dependencia->fresh() ?? $dependencia;
    }

    /** @return LengthAwarePaginator<int, Contacto> */
    public function contactos(int $porPagina): LengthAwarePaginator
    {
        return Contacto::query()
            ->with('tipo')
            ->whereNull('retirado_en')
            ->orderBy('id')
            ->paginate($porPagina);
    }

    /** @param array<string, mixed> $datos */
    public function crearContacto(array $datos): Contacto
    {
        return Contacto::create($datos);
    }

    /** @param array<string, mixed> $datos */
    public function actualizarContacto(Contacto $contacto, array $datos): Contacto
    {
        $contacto->update($datos);

        return $contacto->fresh() ?? $contacto;
    }

    public function retirarContacto(Contacto $contacto, ?string $motivo): Contacto
    {
        $contacto->update(['retirado_en' => now(), 'motivo_retiro' => $motivo]);

        return $contacto->fresh() ?? $contacto;
    }

    /** @return LengthAwarePaginator<int, Sede> */
    public function sedes(int $porPagina): LengthAwarePaginator
    {
        return Sede::query()
            ->with(['horarios', 'departamento', 'municipio'])
            ->whereNull('retirado_en')
            ->orderByDesc('es_principal')
            ->orderBy('nombre')
            ->paginate($porPagina);
    }

    /** @param array<string, mixed> $datos */
    public function crearSede(array $datos): Sede
    {
        $horarios = $this->extraerHorarios($datos);
        $sede = Sede::create($datos);
        $sede->horarios()->createMany($horarios);

        return $sede->load(['horarios', 'departamento', 'municipio']);
    }

    /** @param array<string, mixed> $datos */
    public function actualizarSede(Sede $sede, array $datos): Sede
    {
        $horarios = $this->extraerHorarios($datos);
        $sede->update($datos);

        $sede->horarios()->delete();
        $sede->horarios()->createMany($horarios);

        return $sede->fresh()?->load(['horarios', 'departamento', 'municipio']) ?? $sede;
    }

    /**
     * Separa las franjas del cuerpo de la sede; si no vienen, no se tocan.
     *
     * @param  array<string, mixed>  $datos
     * @return list<array<string, mixed>>
     */
    private function extraerHorarios(array &$datos): array
    {
        $horarios = $datos['horarios'] ?? [];
        unset($datos['horarios']);

        return is_array($horarios) ? array_values($horarios) : [];
    }

    public function retirarSede(Sede $sede, ?string $motivo): Sede
    {
        $sede->update(['retirado_en' => now(), 'motivo_retiro' => $motivo]);

        return $sede->fresh() ?? $sede;
    }
}
