<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Contracts\Repositories\Cms\FormularioRepositoryInterface;
use App\Contracts\Services\Cms\FormularioServiceInterface;
use App\Models\Cms\Formulario;
use App\Models\Cms\FormularioCampo;
use App\Models\Cms\Sitio;
use App\Models\Cms\TipoCampo;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/**
 * Formularios de un sitio: sus datos, sus campos y las opciones de los campos de selección.
 *
 * Aplica al guardar las mismas defensas que el sitio público aplica al dibujar (acción propia, método `POST`, nombres de
 * campo válidos y únicos, patrones de validación seguros), para que un formulario inseguro no llegue a guardarse.
 */
final class FormularioService implements FormularioServiceInterface
{
    /** El método con el que el sitio envía los formularios: un `GET` dejaría los datos en la URL, el historial y el `Referer`. */
    private const METODO = 'POST';

    private const TIPO_SELECCION = 'seleccion';

    /** Tope de caracteres de un patrón de validación, igual que en el sitio público. */
    private const MAXIMO_DEL_PATRON = 200;

    /** Un cuantificador dentro de un grupo que a su vez se repite ((a+)+, (a*)*, (a{2,})+…): hace que el patrón se pueda colgar. */
    private const PATRON_DE_CUANTIFICADORES_ANIDADOS = '/(?:[+*]|\{\d+,?\d*\})\s*\)\s*(?:[+*?]|\{\d)/';

    private const CAMPOS_DEL_CAMPO = ['nombre', 'etiqueta', 'ayuda', 'requerido', 'patron_validacion', 'mensaje_error', 'valor_defecto'];

    public function __construct(private readonly FormularioRepositoryInterface $repositorio) {}

    /**
     * {@inheritDoc}
     */
    public function listar(Sitio $sitio, ?string $texto, ?bool $activo, int $porPagina): LengthAwarePaginator
    {
        return $this->repositorio->deSitio($sitio, $texto, $activo, $porPagina);
    }

    public function detalle(Formulario $formulario): Formulario
    {
        return $this->repositorio->conCampos($formulario);
    }

    /**
     * {@inheritDoc}
     */
    public function crear(Sitio $sitio, array $datos, User $usuario): Formulario
    {
        if ($this->repositorio->deSitioPorClave($sitio->id, (string) $datos['clave']) !== null) {
            throw ValidationException::withMessages(['clave' => ['Ya hay un formulario con esa clave en este sitio.']]);
        }

        return $this->repositorio->crear([
            'sitio_id' => $sitio->id,
            'metodo' => self::METODO,
            'activo' => (bool) ($datos['activo'] ?? true),
            'created_by' => $usuario->id,
            'updated_by' => $usuario->id,
        ] + array_intersect_key($datos, array_flip(['clave', 'nombre', 'accion', 'mensaje_exito', 'mensaje_error'])));
    }

    /**
     * {@inheritDoc}
     */
    public function actualizar(Formulario $formulario, array $datos, User $usuario): Formulario
    {
        $cambios = array_intersect_key($datos, array_flip(['nombre', 'accion', 'mensaje_exito', 'mensaje_error', 'activo'])) + ['updated_by' => $usuario->id];

        return $this->repositorio->actualizar($formulario, $cambios);
    }

    /**
     * {@inheritDoc}
     */
    public function agregarCampo(Formulario $formulario, array $datos): FormularioCampo
    {
        $tipo = $this->tipoDe((string) ($datos['tipo'] ?? ''));
        $nombre = (string) ($datos['nombre'] ?? '');
        $opciones = $this->opcionesDe($datos);
        $this->validarCampo($formulario, null, $nombre, $tipo->codigo, $opciones, $datos['patron_validacion'] ?? null);

        return $this->repositorio->crearCampo([
            'formulario_id' => $formulario->id,
            'tipo_campo_id' => $tipo->id,
            'orden' => $this->repositorio->siguienteOrden($formulario),
            'requerido' => (bool) ($datos['requerido'] ?? false),
        ] + array_intersect_key($datos, array_flip(self::CAMPOS_DEL_CAMPO)), $opciones);
    }

    /**
     * {@inheritDoc}
     */
    public function actualizarCampo(Formulario $formulario, FormularioCampo $campo, array $datos): FormularioCampo
    {
        $tipo = $this->tipoDe((string) ($datos['tipo'] ?? $campo->tipo->codigo));
        $nombre = (string) ($datos['nombre'] ?? $campo->nombre);
        $opciones = array_key_exists('opciones', $datos) ? $this->opcionesDe($datos) : null;
        // Si el campo deja de ser una selección sin que lleguen opciones, las que tenía sobran y se quitan.
        if ($opciones === null && $tipo->codigo !== self::TIPO_SELECCION && $campo->opciones->isNotEmpty()) {
            $opciones = [];
        }
        $opcionesFinales = $opciones ?? $this->opcionesActuales($campo);
        $patron = array_key_exists('patron_validacion', $datos) ? $datos['patron_validacion'] : $campo->patron_validacion;
        $this->validarCampo($formulario, $campo->id, $nombre, $tipo->codigo, $opcionesFinales, $patron);

        $cambios = array_intersect_key($datos, array_flip(self::CAMPOS_DEL_CAMPO)) + ['tipo_campo_id' => $tipo->id];

        return $this->repositorio->actualizarCampo($campo, $cambios, $opciones);
    }

    public function eliminarCampo(FormularioCampo $campo): void
    {
        $this->repositorio->eliminarCampo($campo);
    }

    /**
     * {@inheritDoc}
     */
    public function ordenarCampos(Formulario $formulario, array $ids): void
    {
        $actuales = $formulario->campos()->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $enviados = array_map('intval', $ids);
        sort($actuales);
        $ordenados = $enviados;
        sort($ordenados);
        if ($ordenados !== $actuales) {
            throw ValidationException::withMessages(['campos' => ['La lista debe traer todos los campos del formulario, una sola vez cada uno.']]);
        }

        $this->repositorio->ordenarCampos($formulario, $enviados);
    }

    /**
     * @throws ValidationException Si el código no es de un tipo de campo activo.
     */
    private function tipoDe(string $codigo): TipoCampo
    {
        return $this->repositorio->tipoDeCampoPorCodigo($codigo)
            ?? throw ValidationException::withMessages(['tipo' => ['El tipo de campo no existe o no está activo.']]);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return list<array{valor: string, etiqueta: string}>
     */
    private function opcionesDe(array $datos): array
    {
        $opciones = [];
        foreach ((array) ($datos['opciones'] ?? []) as $opcion) {
            $opciones[] = ['valor' => (string) $opcion['valor'], 'etiqueta' => (string) $opcion['etiqueta']];
        }

        return $opciones;
    }

    /**
     * Las opciones que el campo ya tiene guardadas.
     *
     * @return list<array{valor: string, etiqueta: string}>
     */
    private function opcionesActuales(FormularioCampo $campo): array
    {
        $opciones = [];
        foreach ($campo->opciones as $opcion) {
            $opciones[] = ['valor' => $opcion->valor, 'etiqueta' => $opcion->etiqueta];
        }

        return $opciones;
    }

    /**
     * @param  int|null  $propioId  El campo que se edita, para que no choque consigo mismo; `null` al agregar.
     * @param  list<array{valor: string, etiqueta: string}>  $opciones
     *
     * @throws ValidationException Si el nombre se repite, faltan o sobran opciones, o el patrón no es seguro.
     */
    private function validarCampo(Formulario $formulario, ?int $propioId, string $nombre, string $tipo, array $opciones, mixed $patron): void
    {
        $existente = $this->repositorio->campoPorNombre($formulario, $nombre);
        if ($existente !== null && $existente->id !== $propioId) {
            throw ValidationException::withMessages(['nombre' => ['Ya hay un campo con ese nombre en este formulario.']]);
        }
        $this->validarOpciones($tipo, $opciones);
        if (is_string($patron) && $patron !== '') {
            $this->validarPatron($patron);
        }
    }

    /**
     * @param  list<array{valor: string, etiqueta: string}>  $opciones
     *
     * @throws ValidationException Si una selección no trae opciones, otro tipo las trae o un valor se repite.
     */
    private function validarOpciones(string $tipo, array $opciones): void
    {
        if ($tipo !== self::TIPO_SELECCION) {
            if ($opciones !== []) {
                throw ValidationException::withMessages(['opciones' => ['Solo un campo de selección lleva opciones.']]);
            }

            return;
        }
        if ($opciones === []) {
            throw ValidationException::withMessages(['opciones' => ['Agregue al menos una opción para la selección.']]);
        }
        $valores = array_column($opciones, 'valor');
        if (count($valores) !== count(array_unique($valores))) {
            throw ValidationException::withMessages(['opciones' => ['Los valores de las opciones no se pueden repetir.']]);
        }
    }

    /**
     * @throws ValidationException Si el patrón es largo, forma cuantificadores anidados o no compila.
     */
    private function validarPatron(string $patron): void
    {
        if (mb_strlen($patron) > self::MAXIMO_DEL_PATRON) {
            throw ValidationException::withMessages(['patron_validacion' => ['El patrón no puede pasar de '.self::MAXIMO_DEL_PATRON.' caracteres.']]);
        }
        if (preg_match(self::PATRON_DE_CUANTIFICADORES_ANIDADOS, $patron) === 1) {
            throw ValidationException::withMessages(['patron_validacion' => ['El patrón repite grupos que ya se repiten, por ejemplo (a+)+: puede dejar colgada la página. Simplifíquelo.']]);
        }
        if (@preg_match('~'.str_replace('~', '\~', $patron).'~u', '') === false) {
            throw ValidationException::withMessages(['patron_validacion' => ['El patrón no es una expresión regular válida.']]);
        }
    }
}
