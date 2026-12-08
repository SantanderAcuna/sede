<?php

declare(strict_types=1);

namespace App\Contracts\Services\Cms;

use App\Exceptions\Cms\EstadoDeMedioInvalido;
use App\Exceptions\Cms\MedioEnUso;
use App\Models\Cms\Medio;
use App\Models\Cms\Sitio;
use App\Models\User;
use App\Support\Cms\FiltrosDeMedios;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/**
 * Casos de uso de la mediateca del CMS.
 *
 * El archivo se guarda con `FilesMediaService`, que centraliza los archivos del sistema (validación, hash, disco y
 * limpieza); la mediateca agrega la ficha editorial del archivo en un sitio. Un mismo archivo no se sube dos veces al mismo
 * sitio: se reconoce por su hash.
 */
interface MedioServiceInterface
{
    /**
     * Los medios del sitio, filtrados y ordenados según `$filtros`.
     *
     * @return LengthAwarePaginator<int, Medio>
     */
    public function listar(Sitio $sitio, FiltrosDeMedios $filtros, int $porPagina): LengthAwarePaginator;

    public function detalle(Medio $medio): Medio;

    /**
     * Dónde se usa el medio, con cuántas filas en cada lugar.
     *
     * @return list<array{tabla: string, columna: string, cantidad: int}>
     */
    public function usos(Medio $medio): array;

    /**
     * Sube un archivo a la mediateca y crea su ficha.
     *
     * @param  array<string, mixed>  $campos  Ficha: `nombre`, `alt_defecto`, `credito`, `licencia`, `idioma` y `es_publico`; todos opcionales.
     *
     * @throws ValidationException Si el archivo ya está en la mediateca de ese sitio o el idioma no existe.
     */
    public function crear(Sitio $sitio, UploadedFile $archivo, array $campos, User $usuario): Medio;

    /**
     * Genera las variantes responsivas de una imagen que todavía no las tiene (o las rehace).
     *
     * Lo usa la subida y el comando que completa las imágenes anteriores a las variantes.
     *
     * @return int Cuántas variantes quedaron guardadas; 0 si no es una imagen o no hace falta ninguna.
     */
    public function generarVariantes(Medio $medio): int;

    /**
     * Cambia la ficha; el archivo no se reemplaza.
     *
     * @param  array<string, mixed>  $campos  Solo lo que cambia.
     *
     * @throws ValidationException Si el idioma no existe.
     */
    public function actualizar(Medio $medio, array $campos, User $usuario): Medio;

    /**
     * Retira el medio: deja de servirse al público, pero la ficha y el archivo se conservan y se puede reactivar.
     *
     * @param  string  $motivo  Por qué se retira; queda en la ficha.
     *
     * @throws MedioEnUso Si una página, un bloque, una noticia o el tema del sitio lo usan.
     * @throws EstadoDeMedioInvalido Si ya estaba retirado.
     */
    public function retirar(Medio $medio, string $motivo, User $usuario): Medio;

    /**
     * Devuelve un medio retirado a la mediateca activa; vuelve a servirse si es público.
     *
     * @throws EstadoDeMedioInvalido Si no estaba retirado.
     */
    public function reactivar(Medio $medio, User $usuario): Medio;
}
