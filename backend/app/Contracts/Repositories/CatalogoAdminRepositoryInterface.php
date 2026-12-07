<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\Contacto;
use App\Models\Dependencia;
use App\Models\Sede;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Acceso a datos de los catálogos gestionables desde el panel (Fase 1).
 */
interface CatalogoAdminRepositoryInterface
{
    /** @return LengthAwarePaginator<int, Dependencia> */
    public function dependencias(int $porPagina): LengthAwarePaginator;

    /** @param array<string, mixed> $datos */
    public function crearDependencia(array $datos): Dependencia;

    /** @param array<string, mixed> $datos */
    public function actualizarDependencia(Dependencia $dependencia, array $datos): Dependencia;

    public function retirarDependencia(Dependencia $dependencia, ?string $motivo): Dependencia;

    /** @return LengthAwarePaginator<int, Contacto> */
    public function contactos(int $porPagina): LengthAwarePaginator;

    /** @param array<string, mixed> $datos */
    public function crearContacto(array $datos): Contacto;

    /** @param array<string, mixed> $datos */
    public function actualizarContacto(Contacto $contacto, array $datos): Contacto;

    public function retirarContacto(Contacto $contacto, ?string $motivo): Contacto;

    /** @return LengthAwarePaginator<int, Sede> */
    public function sedes(int $porPagina): LengthAwarePaginator;

    /** @param array<string, mixed> $datos */
    public function crearSede(array $datos): Sede;

    /** @param array<string, mixed> $datos */
    public function actualizarSede(Sede $sede, array $datos): Sede;

    public function retirarSede(Sede $sede, ?string $motivo): Sede;
}
