<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\Cms;

use App\Contracts\Repositories\Cms\FormularioRepositoryInterface;
use App\Models\Cms\Formulario;
use App\Models\Cms\FormularioCampo;
use App\Models\Cms\Sitio;
use App\Models\Cms\TipoCampo;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/** Implementación Eloquent de los formularios del CMS. */
final class FormularioRepository implements FormularioRepositoryInterface
{
    /**
     * {@inheritDoc}
     */
    public function deSitio(Sitio $sitio, ?string $texto, ?bool $activo, int $porPagina): LengthAwarePaginator
    {
        $consulta = Formulario::query()->withCount('campos')->where('sitio_id', $sitio->id);

        if ($texto !== null && $texto !== '') {
            $patron = '%'.addcslashes($texto, '\\%_').'%';
            $consulta->where(fn ($q) => $q->where('nombre', 'ilike', $patron)->orWhere('clave', 'ilike', $patron));
        }
        if ($activo !== null) {
            $consulta->where('activo', $activo);
        }

        return $consulta->orderBy('nombre')->orderBy('id')->paginate($porPagina);
    }

    public function conCampos(Formulario $formulario): Formulario
    {
        return $formulario->load(['campos.tipo', 'campos.opciones'])->loadCount('campos');
    }

    public function deSitioPorClave(int $sitioId, string $clave): ?Formulario
    {
        return Formulario::query()->where('sitio_id', $sitioId)->where('clave', $clave)->first();
    }

    public function tipoDeCampoPorCodigo(string $codigo): ?TipoCampo
    {
        return TipoCampo::query()->where('codigo', $codigo)->where('esta_activo', true)->first();
    }

    /**
     * {@inheritDoc}
     */
    public function crear(array $campos): Formulario
    {
        return $this->conCampos(Formulario::create($campos)->refresh());
    }

    /**
     * {@inheritDoc}
     */
    public function actualizar(Formulario $formulario, array $campos): Formulario
    {
        $formulario->update($campos);

        return $this->conCampos($formulario->refresh());
    }

    public function campoPorNombre(Formulario $formulario, string $nombre): ?FormularioCampo
    {
        return FormularioCampo::query()->where('formulario_id', $formulario->id)->where('nombre', $nombre)->first();
    }

    public function siguienteOrden(Formulario $formulario): int
    {
        return (int) FormularioCampo::query()->where('formulario_id', $formulario->id)->max('orden') + 1;
    }

    /**
     * {@inheritDoc}
     */
    public function crearCampo(array $campo, array $opciones): FormularioCampo
    {
        return DB::transaction(function () use ($campo, $opciones): FormularioCampo {
            $creado = FormularioCampo::create($campo);
            $this->guardarOpciones($creado, $opciones);

            return $creado->refresh()->load(['tipo', 'opciones']);
        });
    }

    /**
     * {@inheritDoc}
     */
    public function actualizarCampo(FormularioCampo $campo, array $cambios, ?array $opciones): FormularioCampo
    {
        return DB::transaction(function () use ($campo, $cambios, $opciones): FormularioCampo {
            $campo->update($cambios);
            if ($opciones !== null) {
                $campo->opciones()->delete();
                $this->guardarOpciones($campo, $opciones);
            }

            return $campo->refresh()->load(['tipo', 'opciones']);
        });
    }

    public function eliminarCampo(FormularioCampo $campo): void
    {
        $campo->delete();
    }

    /**
     * {@inheritDoc}
     */
    public function ordenarCampos(Formulario $formulario, array $ids): void
    {
        DB::transaction(function () use ($formulario, $ids): void {
            foreach ($ids as $posicion => $id) {
                FormularioCampo::query()->where('formulario_id', $formulario->id)->where('id', $id)->update(['orden' => $posicion + 1]);
            }
        });
    }

    /** @param  list<array{valor: string, etiqueta: string}>  $opciones */
    private function guardarOpciones(FormularioCampo $campo, array $opciones): void
    {
        foreach ($opciones as $posicion => $opcion) {
            $campo->opciones()->create(['valor' => $opcion['valor'], 'etiqueta' => $opcion['etiqueta'], 'orden' => $posicion + 1]);
        }
    }
}
