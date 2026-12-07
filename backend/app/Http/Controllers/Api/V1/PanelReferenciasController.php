<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\TipoDependencia;
use App\Http\Controllers\Controller;
use App\Models\Departamento;
use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\EscalaSalarial;
use App\Models\MenuUbicacion;
use App\Models\Municipio;
use App\Models\NivelEducativo;
use App\Models\Pais;
use App\Models\Persona;
use App\Models\Sede;
use App\Models\TipoContacto;
use App\Models\TipoDocumentoIdentidad;
use App\Models\TipoDocumentoPublicable;
use App\Models\TipoVinculacion;
use App\Support\Api\ApiResponse;
use App\Support\Tramites\ContactoPublicable;
use Illuminate\Http\JsonResponse;
use Spatie\Permission\Models\Role;

/**
 * Los catálogos que alimentan los formularios del panel.
 *
 * Devuelve solo lo necesario para pintar selectores (id + etiqueta). No es una
 * lectura pública: exige sesión del panel.
 *
 * @tags Panel · Catálogos
 */
final class PanelReferenciasController extends Controller
{
    /**
     * @operationId panelReferenciasCatalogos
     */
    public function index(): JsonResponse
    {
        return ApiResponse::ok([
            'tipos_dependencia' => array_map(
                static fn (TipoDependencia $tipo): array => ['codigo' => $tipo->value, 'nombre' => $tipo->etiqueta()],
                TipoDependencia::cases(),
            ),
            'entidades' => Entidad::query()
                ->whereNull('retirado_en')
                ->orderByRaw('entidad_padre_id NULLS FIRST')
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'entidad_padre_id'])
                ->map(static fn (Entidad $e): array => [
                    'id' => $e->id,
                    'nombre' => $e->nombre,
                    'entidad_padre_id' => $e->entidad_padre_id,
                ])->all(),
            'dependencias' => Dependencia::query()
                ->whereNull('retirado_en')
                ->orderBy('orden')
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'entidad_id', 'dependencia_padre_id', 'nivel_jerarquia'])
                ->map(static fn (Dependencia $d): array => [
                    'id' => $d->id,
                    'nombre' => $d->nombre,
                    'entidad_id' => $d->entidad_id,
                    'dependencia_padre_id' => $d->dependencia_padre_id,
                    'nivel_jerarquia' => (int) $d->nivel_jerarquia,
                ])->all(),
            'tipos_contacto' => TipoContacto::query()
                ->whereNotIn('codigo', ContactoPublicable::TIPOS_NO_PUBLICABLES)
                ->orderBy('orden')->orderBy('nombre')
                ->get(['id', 'codigo', 'nombre'])->all(),
            'sedes' => Sede::query()
                ->whereNull('retirado_en')
                ->orderBy('nombre')
                ->get(['id', 'nombre'])->all(),
            'paises' => Pais::query()->orderBy('orden')->orderBy('nombre')->get(['id', 'codigo', 'nombre'])->all(),
            'departamentos' => Departamento::query()
                ->orderBy('nombre')
                ->get(['id', 'codigo', 'nombre'])->all(),
            'municipios' => Municipio::query()
                ->orderBy('nombre')
                ->get(['id', 'codigo', 'nombre', 'departamento_id'])->all(),
            'ubicaciones_menu' => MenuUbicacion::query()
                ->orderBy('orden')
                ->get(['id', 'codigo', 'nombre'])->all(),
            'roles' => Role::query()
                ->orderBy('name')
                ->get(['id', 'name'])->all(),
            'tipos_documento' => TipoDocumentoIdentidad::query()
                ->orderBy('orden')->get(['id', 'codigo', 'nombre'])->all(),
            'tipos_vinculacion' => TipoVinculacion::query()
                ->orderBy('orden')->get(['id', 'codigo', 'nombre'])->all(),
            'niveles_educativos' => NivelEducativo::query()
                ->orderBy('orden')->get(['id', 'codigo', 'nombre'])->all(),
            'tipos_documento_publicable' => TipoDocumentoPublicable::query()
                ->where('esta_activo', true)->orderBy('orden')->get(['id', 'codigo', 'nombre'])->all(),
            'personas' => Persona::query()
                ->whereNull('retirado_en')->orderBy('nombres_apellidos')
                ->get(['id', 'uuid', 'nombres_apellidos'])->all(),
            'escalas' => EscalaSalarial::query()
                ->whereNull('retirado_en')->orderBy('codigo')
                ->get(['id', 'codigo', 'grado', 'categoria'])->all(),
        ]);
    }
}
