<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Persona;
use App\Models\Vinculacion;
use App\Models\VinculacionContrato;
use App\Support\Acceso\Huella;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * CRUD de servidores para el panel. Cifra el documento a través del modelo y
 * mantiene la vinculación principal y sus subregistros.
 */
final class PanelServidorService
{
    public function __construct(private readonly ResponsableDeDependencia $responsables) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return LengthAwarePaginator<int, Persona>
     */
    public function listar(array $filtros, int $porPagina): LengthAwarePaginator
    {
        return Persona::query()
            ->with(['tipoDocumento', 'vinculaciones.dependencia', 'vinculaciones.tipoVinculacion', 'vinculaciones.escala'])
            ->when(isset($filtros['q']) && $filtros['q'] !== '', function ($q) use ($filtros): void {
                $texto = (string) $filtros['q'];
                $q->where(fn ($sub) => $sub->where('nombres_apellidos', 'ilike', '%'.$texto.'%')
                    ->orWhere('documento_hash', hash('sha256', mb_strtoupper(preg_replace('/[^0-9A-Za-z]/', '', $texto) ?? ''))));
            })
            ->when(isset($filtros['publicado']) && $filtros['publicado'] !== '', fn ($q) => $filtros['publicado'] === '1' ? $q->whereNotNull('fecha_publicacion')->whereNull('retirado_en') : $q->whereNull('fecha_publicacion'))
            ->orderBy('nombres_apellidos')
            ->paginate($porPagina);
    }

    /** Carga completa de un servidor para su ficha de edición. */
    public function obtener(Persona $persona): Persona
    {
        return $persona->load([
            'tipoDocumento',
            'vinculaciones.dependencia',
            'vinculaciones.tipoVinculacion',
            'vinculaciones.escala',
            'formaciones',
            'experiencias',
        ]);
    }

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): Persona
    {
        return DB::transaction(function () use ($datos): Persona {
            $persona = new Persona;
            $this->llenarPersona($persona, $datos);
            $creador = Auth::id();
            $persona->created_by = $creador === null ? null : max(0, (int) $creador);
            $persona->save();
            $this->guardarVinculacion($persona, $datos);
            $this->guardarSubregistros($persona, $datos);
            Huella::deSesion('creado', 'servidores', $persona->id, ['campos' => ['persona', 'vinculacion']]);

            return $persona->fresh(['tipoDocumento', 'vinculaciones.dependencia', 'vinculaciones.tipoVinculacion', 'vinculaciones.escala', 'formaciones', 'experiencias']) ?? $persona;
        });
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(Persona $persona, array $datos): Persona
    {
        return DB::transaction(function () use ($persona, $datos): Persona {
            $this->llenarPersona($persona, $datos);
            $editor = Auth::id();
            $persona->updated_by = $editor === null ? null : max(0, (int) $editor);
            $persona->save();
            $this->guardarVinculacion($persona, $datos);
            $this->guardarSubregistros($persona, $datos);
            Huella::deSesion('actualizado', 'servidores', $persona->id, ['campos' => ['persona', 'vinculacion']]);

            return $persona->fresh(['tipoDocumento', 'vinculaciones.dependencia', 'vinculaciones.tipoVinculacion', 'vinculaciones.escala', 'formaciones', 'experiencias']) ?? $persona;
        });
    }

    public function retirar(Persona $persona, ?string $motivo): Persona
    {
        DB::transaction(function () use ($persona, $motivo): void {
            foreach ($persona->vinculaciones()->where('es_responsable', true)->whereNull('retirado_en')->get() as $vinculo) {
                $this->responsables->liberar($vinculo);
            }
            $persona->vinculaciones()->update(['es_responsable' => false]);
            $persona->vinculaciones()->update(['retirado_en' => now(), 'motivo_retiro' => $motivo, 'updated_by' => Auth::id()]);
            $persona->update(['retirado_en' => now(), 'motivo_retiro' => $motivo, 'updated_by' => Auth::id()]);
            Huella::deSesion('retirado', 'servidores', $persona->id, ['campos' => ['retirado_en', 'motivo_retiro']]);
        });

        return $persona->fresh(['vinculaciones']) ?? $persona;
    }

    /** Contrato vigente de la vinculación activa, si existe. */
    public function contrato(Persona $persona): ?VinculacionContrato
    {
        $vinculacion = $persona->vinculaciones()->whereNull('retirado_en')->latest('id')->first();

        return $vinculacion?->contrato()->whereNull('retirado_en')->first();
    }

    /** Crea o actualiza el contrato de la vinculación activa. */
    /** @param array<string, mixed> $datos */
    public function guardarContrato(Persona $persona, array $datos): VinculacionContrato
    {
        return DB::transaction(function () use ($persona, $datos): VinculacionContrato {
            $vinculacion = $persona->vinculaciones()->whereNull('retirado_en')->latest('id')->first();
            if ($vinculacion === null) {
                throw ValidationException::withMessages(['contrato' => 'La persona no tiene una vinculación activa.']);
            }
            $contrato = $vinculacion->contrato()->whereNull('retirado_en')->first() ?? new VinculacionContrato;
            $contrato->fill([
                'vinculacion_id' => $vinculacion->id,
                'objeto' => $datos['objeto'],
                'valor_total' => $datos['valor_total'] ?? null,
                'fecha_inicio' => $datos['fecha_inicio'],
                'fecha_fin' => $datos['fecha_fin'] ?? null,
                'fecha_publicacion' => ($datos['publicar'] ?? false) ? now() : null,
            ]);
            $contrato->save();
            Huella::deSesion('actualizado', 'servidores', $persona->id, ['campos' => ['contrato']]);

            return $contrato;
        });
    }

    public function retirarContrato(Persona $persona, ?string $motivo): ?VinculacionContrato
    {
        $contrato = $this->contrato($persona);
        if ($contrato === null) {
            return null;
        }
        $contrato->update(['retirado_en' => now(), 'motivo_retiro' => $motivo]);
        Huella::deSesion('retirado', 'servidores', $persona->id, ['campos' => ['contrato']]);

        return $contrato;
    }

    /** @param array<string, mixed> $datos */
    private function llenarPersona(Persona $persona, array $datos): void
    {
        if (($datos['tipo_documento_id'] ?? null) !== null) {
            $persona->tipo_documento_id = $datos['tipo_documento_id'];
        }
        $persona->fill([
            'nombres_apellidos' => $datos['nombres_apellidos'],
            'pais_nacimiento_id' => $datos['pais_nacimiento_id'] ?? null,
            'departamento_nacimiento_id' => $datos['departamento_nacimiento_id'] ?? null,
            'ciudad_nacimiento' => $datos['ciudad_nacimiento'] ?? null,
            'es_pep' => (bool) ($datos['es_pep'] ?? false),
            'fecha_publicacion' => ($datos['publicar'] ?? false) ? now() : null,
        ]);
        if (isset($datos['numero_documento']) && $datos['numero_documento'] !== '') {
            $persona->numero_documento = (string) $datos['numero_documento'];
        }
    }

    /** @param array<string, mixed> $datos */
    private function guardarVinculacion(Persona $persona, array $datos): Vinculacion
    {
        $vinculacion = $persona->vinculaciones()->whereNull('retirado_en')->latest('id')->first();
        $eraResponsable = $vinculacion !== null && $vinculacion->es_responsable;
        $dependenciaAnterior = $vinculacion?->dependencia_id;
        if ($vinculacion === null) {
            $vinculacion = new Vinculacion;
            $vinculacion->uuid = (string) Str::uuid();
            $vinculacion->setAttribute('persona_id', $persona->id);
            $creadorVinculacion = Auth::id();
            $vinculacion->created_by = $creadorVinculacion === null ? null : max(0, (int) $creadorVinculacion);
        }
        $vinculacion->fill([
            'dependencia_id' => $datos['dependencia_id'],
            'tipo_vinculacion_id' => $datos['tipo_vinculacion_id'],
            'cargo' => $datos['cargo'],
            'correo_institucional' => $datos['correo_institucional'] ?? null,
            'telefono_institucional' => $datos['telefono_institucional'] ?? null,
            'escala_salarial_id' => $datos['escala_salarial_id'] ?? null,
            'desde' => $datos['desde'],
            'hasta' => $datos['hasta'] ?? null,
            'acto' => $datos['acto'] ?? null,
            'fecha_publicacion' => ($datos['publicar'] ?? false) ? now() : null,
        ]);
        $vinculacion->save();
        $this->sincronizarResponsable($vinculacion, $eraResponsable, $dependenciaAnterior, $datos);

        return $vinculacion;
    }

    /**
     * Deja a la dependencia de acuerdo con quién la dirige.
     *
     * Si el servidor queda como responsable (o ya lo era y sigue), la dependencia copia su nombre, cargo y
     * foto. Si dejó de serlo, o se cambió de dependencia, la dependencia que dirigía queda sin responsable
     * publicado.
     *
     * @param  array<string, mixed>  $datos  Lo enviado; `es_responsable` ausente conserva lo que ya había.
     */
    private function sincronizarResponsable(Vinculacion $vinculacion, bool $eraResponsable, ?int $dependenciaAnterior, array $datos): void
    {
        $quiere = array_key_exists('es_responsable', $datos) ? (bool) $datos['es_responsable'] : $eraResponsable;
        // Quien ya pasó su fecha de fin no dirige la dependencia, aunque se pida: no está vigente.
        $quiere = $quiere && $vinculacion->estaVigente();

        if ($eraResponsable && ($dependenciaAnterior !== $vinculacion->dependencia_id || ! $quiere)) {
            $anterior = new Vinculacion(['dependencia_id' => $dependenciaAnterior]);
            $anterior->es_responsable = true;
            $this->responsables->liberar($anterior);
            $vinculacion->update(['es_responsable' => false]);
        }

        if ($quiere) {
            $this->responsables->haciaLaDependencia($vinculacion->refresh());
        }
    }

    /** @param array<string, mixed> $datos */
    private function guardarSubregistros(Persona $persona, array $datos): void
    {
        if (isset($datos['formaciones'])) {
            $persona->formaciones()->delete();
            foreach ($datos['formaciones'] as $formacion) {
                $persona->formaciones()->create([
                    'uuid' => (string) Str::uuid(),
                    'nivel_educativo_id' => $formacion['nivel_educativo_id'],
                    'titulo' => $formacion['titulo'] ?? null,
                    'institucion' => $formacion['institucion'] ?? null,
                    'anio' => $formacion['anio'] ?? null,
                    'fecha_publicacion' => now(),
                ]);
            }
        }
        if (isset($datos['experiencias'])) {
            $persona->experiencias()->delete();
            foreach ($datos['experiencias'] as $experiencia) {
                $persona->experiencias()->create([
                    'uuid' => (string) Str::uuid(),
                    'entidad' => $experiencia['entidad'] ?? null,
                    'cargo' => $experiencia['cargo'] ?? null,
                    'desde' => $experiencia['desde'] ?? null,
                    'hasta' => $experiencia['hasta'] ?? null,
                    'fecha_publicacion' => now(),
                ]);
            }
        }
    }
}
