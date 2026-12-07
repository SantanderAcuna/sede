<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\Cms;

use App\Contracts\Repositories\Cms\VersionPaginaRepositoryInterface;
use App\Models\Cms\EstadoContenido;
use App\Models\Cms\Idioma;
use App\Models\Cms\Pagina;
use App\Models\Cms\PaginaVersion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/** Implementación Eloquent de las versiones de página, el flujo de estados y los roles editoriales. */
final class VersionPaginaRepository implements VersionPaginaRepositoryInterface
{
    private const RELACIONES = ['pagina:id,uuid,sitio_id', 'idioma', 'estado'];

    private const CODIGO_PROGRAMADO = 'programado';

    /**
     * {@inheritDoc}
     */
    public function deLaPagina(Pagina $pagina): Collection
    {
        return PaginaVersion::query()->with(self::RELACIONES)
            ->where('pagina_id', $pagina->id)
            ->orderByDesc('numero_version')->orderByDesc('id')
            ->get();
    }

    public function deLaPaginaPorUuid(Pagina $pagina, string $uuid): ?PaginaVersion
    {
        return PaginaVersion::query()->where('pagina_id', $pagina->id)->where('uuid', $uuid)->first();
    }

    public function conRelaciones(PaginaVersion $version): PaginaVersion
    {
        return $version->load(self::RELACIONES);
    }

    /**
     * {@inheritDoc}
     */
    public function crear(array $campos): PaginaVersion
    {
        return $this->conRelaciones(PaginaVersion::create($campos)->refresh());
    }

    /**
     * {@inheritDoc}
     */
    public function actualizar(PaginaVersion $version, array $campos): PaginaVersion
    {
        $version->update($campos);

        return $this->conRelaciones($version->refresh());
    }

    public function siguienteNumero(int $paginaId, int $idiomaId): int
    {
        $ultimo = PaginaVersion::query()->where('pagina_id', $paginaId)->where('idioma_id', $idiomaId)->max('numero_version');

        return ((int) $ultimo) + 1;
    }

    public function idiomaActivoPorCodigo(string $codigo): ?Idioma
    {
        return Idioma::query()->where('codigo', $codigo)->where('esta_activo', true)->first();
    }

    public function estadoPorCodigo(string $codigo): ?EstadoContenido
    {
        return EstadoContenido::query()->where('codigo', $codigo)->first();
    }

    /**
     * {@inheritDoc}
     */
    public function reglasDeTransicion(int $origenId, int $destinoId): array
    {
        $filas = DB::table('cms.transicion_estado as t')
            ->join('cms.rol_editorial as r', 'r.id', '=', 't.rol_editorial_id')
            ->where('t.estado_origen_id', $origenId)->where('t.estado_destino_id', $destinoId)
            ->orderBy('r.orden')
            ->get(['r.codigo as rol', 't.requiere_motivo', 't.es_publicacion']);

        $reglas = [];
        foreach ($filas as $fila) {
            $reglas[] = [
                'rol' => (string) $fila->rol,
                'requiere_motivo' => (bool) $fila->requiere_motivo,
                'es_publicacion' => (bool) $fila->es_publicacion,
            ];
        }

        return $reglas;
    }

    /**
     * {@inheritDoc}
     */
    public function transicionesDesde(int $origenId): array
    {
        $filas = DB::table('cms.transicion_estado as t')
            ->join('cms.rol_editorial as r', 'r.id', '=', 't.rol_editorial_id')
            ->join('cms.estado_contenido as d', 'd.id', '=', 't.estado_destino_id')
            ->where('t.estado_origen_id', $origenId)
            ->orderBy('d.orden')->orderBy('r.orden')
            ->get(['d.codigo as destino', 'r.codigo as rol']);

        $pasos = [];
        foreach ($filas as $fila) {
            $pasos[] = ['destino' => (string) $fila->destino, 'rol' => (string) $fila->rol];
        }

        return $pasos;
    }

    /**
     * {@inheritDoc}
     */
    public function rolesEditoriales(int $usuarioId, Pagina $pagina): array
    {
        $filas = DB::select(
            <<<'SQL'
            WITH RECURSIVE ascendencia AS (
                SELECT id, pagina_padre_id FROM cms.pagina WHERE id = ?
                UNION ALL
                SELECT p.id, p.pagina_padre_id FROM cms.pagina p JOIN ascendencia a ON p.id = a.pagina_padre_id
            )
            SELECT DISTINCT r.codigo
              FROM cms.permiso_seccion ps
              JOIN cms.rol_editorial r ON r.id = ps.rol_editorial_id
             WHERE ps.usuario_id = ? AND r.esta_activo AND ps.pagina_raiz_id IN (SELECT id FROM ascendencia)
            SQL,
            [$pagina->id, $usuarioId],
        );

        $roles = [];
        foreach ($filas as $fila) {
            /** @var object{codigo: string} $fila */
            $roles[] = $fila->codigo;
        }

        return $roles;
    }

    public function publicadaDe(int $paginaId, int $idiomaId): ?PaginaVersion
    {
        return PaginaVersion::query()->where('pagina_id', $paginaId)->where('idioma_id', $idiomaId)
            ->where('es_publicada', true)->first();
    }

    /**
     * {@inheritDoc}
     */
    public function programadasVencidas(): Collection
    {
        return PaginaVersion::query()
            ->whereHas('estado', fn ($consulta) => $consulta->where('codigo', self::CODIGO_PROGRAMADO))
            ->where('programada_para', '<=', now())
            ->orderBy('programada_para')->orderBy('id')
            ->get();
    }
}
