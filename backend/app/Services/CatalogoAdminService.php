<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\CatalogoAdminRepositoryInterface;
use App\Contracts\Services\CatalogoAdminServiceInterface;
use App\Models\Contacto;
use App\Models\Dependencia;
use App\Models\Sede;
use App\Support\Acceso\Huella;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Servicio de los catálogos del panel: valida el flujo y delega en el repositorio.
 */
final class CatalogoAdminService implements CatalogoAdminServiceInterface
{
    public function __construct(
        private readonly CatalogoAdminRepositoryInterface $repositorio,
        private readonly ResponsableDeDependencia $responsables,
    ) {}

    /** @return LengthAwarePaginator<int, Dependencia> */
    public function dependencias(int $porPagina): LengthAwarePaginator
    {
        return $this->repositorio->dependencias($porPagina);
    }

    /** @param array<string, mixed> $datos */
    public function crearDependencia(array $datos): Dependencia
    {
        $dependencia = $this->repositorio->crearDependencia($datos);
        $this->responsables->desdeLaDependencia($dependencia);
        Huella::deSesion('creado', 'dependencias', $dependencia->id, ['campos' => array_keys($datos)]);

        return $dependencia;
    }

    /** @param array<string, mixed> $datos */
    public function actualizarDependencia(Dependencia $dependencia, array $datos): Dependencia
    {
        $antes = $dependencia->getAttributes();
        $despues = $this->repositorio->actualizarDependencia($dependencia, $datos);
        $this->responsables->desdeLaDependencia($despues);
        Huella::deSesion('actualizado', 'dependencias', $despues->id, ['campos' => Huella::diferencias($antes, $despues->getAttributes())]);

        return $despues;
    }

    public function retirarDependencia(Dependencia $dependencia, ?string $motivo): Dependencia
    {
        $retirada = $this->repositorio->retirarDependencia($dependencia, $motivo);
        Huella::deSesion('retirado', 'dependencias', $retirada->id, ['campos' => ['retirado_en', 'motivo_retiro']]);

        return $retirada;
    }

    /** @return LengthAwarePaginator<int, Contacto> */
    public function contactos(int $porPagina): LengthAwarePaginator
    {
        return $this->repositorio->contactos($porPagina);
    }

    /** @param array<string, mixed> $datos */
    public function crearContacto(array $datos): Contacto
    {
        $contacto = $this->repositorio->crearContacto($datos);
        Huella::deSesion('creado', 'contactos', $contacto->id, ['campos' => array_keys($datos)]);

        return $contacto;
    }

    /** @param array<string, mixed> $datos */
    public function actualizarContacto(Contacto $contacto, array $datos): Contacto
    {
        $antes = $contacto->getAttributes();
        $despues = $this->repositorio->actualizarContacto($contacto, $datos);
        Huella::deSesion('actualizado', 'contactos', $despues->id, ['campos' => Huella::diferencias($antes, $despues->getAttributes())]);

        return $despues;
    }

    public function retirarContacto(Contacto $contacto, ?string $motivo): Contacto
    {
        $retirado = $this->repositorio->retirarContacto($contacto, $motivo);
        Huella::deSesion('retirado', 'contactos', $retirado->id, ['campos' => ['retirado_en', 'motivo_retiro']]);

        return $retirado;
    }

    /** @return LengthAwarePaginator<int, Sede> */
    public function sedes(int $porPagina): LengthAwarePaginator
    {
        return $this->repositorio->sedes($porPagina);
    }

    /** @param array<string, mixed> $datos */
    public function crearSede(array $datos): Sede
    {
        $sede = $this->repositorio->crearSede($datos);
        Huella::deSesion('creado', 'sedes', $sede->id, ['campos' => array_keys($datos)]);

        return $sede;
    }

    /** @param array<string, mixed> $datos */
    public function actualizarSede(Sede $sede, array $datos): Sede
    {
        $antes = $sede->getAttributes();
        $despues = $this->repositorio->actualizarSede($sede, $datos);
        Huella::deSesion('actualizado', 'sedes', $despues->id, ['campos' => Huella::diferencias($antes, $despues->getAttributes())]);

        return $despues;
    }

    public function retirarSede(Sede $sede, ?string $motivo): Sede
    {
        $retirada = $this->repositorio->retirarSede($sede, $motivo);
        Huella::deSesion('retirado', 'sedes', $retirada->id, ['campos' => ['retirado_en', 'motivo_retiro']]);

        return $retirada;
    }
}
