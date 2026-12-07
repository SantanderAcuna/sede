<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubirImagenFichaRequest;
use App\Models\Dependencia;
use App\Models\Persona;
use App\Models\User;
use App\Services\ImagenDeFichaService;
use App\Support\Api\ApiResponse;
use App\Support\Api\RespuestaDeImagen;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Carga y retiro de las imágenes de las fichas desde el panel: logo, organigrama de procedimientos
 * y foto del responsable de una dependencia, y foto de un servidor. Todas se guardan en `file_media`.
 */
final class PanelImagenFichaController extends Controller
{
    /** Campo de la ruta → columna de `ent.dependencia` que apunta a la mediateca. */
    private const COLUMNAS_DE_DEPENDENCIA = [
        'imagen' => 'imagen_uuid',
        'organigrama' => 'organigrama_uuid',
        'responsable-foto' => 'responsable_foto_uuid',
    ];

    /** Campo de la ruta cuya imagen es la foto del servidor responsable, no una columna de la dependencia. */
    private const CAMPO_FOTO_DEL_RESPONSABLE = 'responsable-foto';

    public function __construct(private readonly ImagenDeFichaService $imagenes) {}

    /**
     * Guarda o reemplaza una imagen de la dependencia.
     *
     * @param  Dependencia  $dependencia  Dependencia a la que pertenece la imagen.
     * @param  string  $campo  `imagen`, `organigrama` o `responsable-foto` (la ruta ya lo restringe).
     */
    public function guardarDeDependencia(SubirImagenFichaRequest $peticion, Dependencia $dependencia, string $campo): JsonResponse
    {
        if ($campo === self::CAMPO_FOTO_DEL_RESPONSABLE) {
            $this->imagenes->guardarFotoDelResponsable($dependencia, $peticion->file('imagen'), $this->actor());
        } else {
            $this->imagenes->guardar($dependencia, self::COLUMNAS_DE_DEPENDENCIA[$campo], $peticion->file('imagen'), $this->actor());
        }

        return ApiResponse::ok(['campo' => $campo], 'Imagen guardada correctamente.');
    }

    /**
     * Quita una imagen de la dependencia; si no tenía, no hace nada.
     */
    public function quitarDeDependencia(Dependencia $dependencia, string $campo): JsonResponse
    {
        if ($campo === self::CAMPO_FOTO_DEL_RESPONSABLE) {
            $this->imagenes->quitarFotoDelResponsable($dependencia, $this->actor());
        } else {
            $this->imagenes->quitar($dependencia, self::COLUMNAS_DE_DEPENDENCIA[$campo], $this->actor());
        }

        return ApiResponse::ok(['campo' => $campo], 'Imagen retirada.');
    }

    /**
     * Guarda o reemplaza la foto de un servidor.
     */
    public function guardarDeServidor(SubirImagenFichaRequest $peticion, Persona $persona): JsonResponse
    {
        $this->imagenes->guardar($persona, 'foto_uuid', $peticion->file('imagen'), $this->actor());

        return ApiResponse::ok(['campo' => 'foto'], 'Foto guardada correctamente.');
    }

    /**
     * Quita la foto de un servidor; si no tenía, no hace nada.
     */
    public function quitarDeServidor(Persona $persona): JsonResponse
    {
        $this->imagenes->quitar($persona, 'foto_uuid', $this->actor());

        return ApiResponse::ok(['campo' => 'foto'], 'Foto retirada.');
    }

    /**
     * Muestra al panel la foto de un servidor, publicado o no, sin guardarla en caché.
     */
    public function verFotoDeServidor(Persona $persona): Response
    {
        $foto = $persona->foto;
        abort_if($foto === null, 404);

        return RespuestaDeImagen::desde($foto, 'private, no-store');
    }

    private function actor(): User
    {
        /** @var User $actor */
        $actor = auth()->user();

        return $actor;
    }
}
