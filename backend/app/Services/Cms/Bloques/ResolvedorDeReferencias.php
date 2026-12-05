<?php

declare(strict_types=1);

namespace App\Services\Cms\Bloques;

use App\Contracts\Repositories\Cms\ReferenciasDeBloqueRepositoryInterface;
use Illuminate\Validation\ValidationException;

/**
 * Traduce lo que un bloque referencia entre lo que ve quien edita (uuid y códigos) y lo que guarda la base (ids).
 *
 * Un bloque solo puede referenciar medios, páginas y formularios de su propio sitio. Lo que no existe, no está activo o
 * es de otro sitio se rechaza con un 422 sobre el campo `contenido.<campo>`.
 */
final class ResolvedorDeReferencias
{
    private ?int $sitioId = null;

    public function __construct(private readonly ReferenciasDeBloqueRepositoryInterface $repositorio) {}

    /** Una copia que solo admite referencias del sitio dado. */
    public function paraSitio(int $sitioId): self
    {
        $copia = clone $this;
        $copia->sitioId = $sitioId;

        return $copia;
    }

    /**
     * @param  string  $tabla  `cms.medio`, `cms.pagina`, `cms.formulario` o `doc.documento`.
     * @param  string  $campo  Nombre del campo del contenido, para el mensaje de error.
     *
     * @throws ValidationException Si no existe en el sitio.
     */
    public function porUuid(string $tabla, mixed $uuid, string $campo): int
    {
        $id = is_string($uuid) ? $this->repositorio->idPorUuid($tabla, $uuid, $this->sitioId) : null;
        if ($id === null) {
            throw ValidationException::withMessages(["contenido.{$campo}" => ['No existe en este sitio.']]);
        }

        return $id;
    }

    /** Igual que {@see porUuid()}, pero acepta `null` y lo deja pasar. */
    public function porUuidONulo(string $tabla, mixed $uuid, string $campo): ?int
    {
        return $uuid === null ? null : $this->porUuid($tabla, $uuid, $campo);
    }

    /**
     * @param  string  $tabla  Un catálogo de bloques.
     *
     * @throws ValidationException Si el código no existe o no está activo.
     */
    public function porCodigo(string $tabla, mixed $codigo, string $campo): int
    {
        $id = is_string($codigo) ? $this->repositorio->idPorCodigo($tabla, $codigo) : null;
        if ($id === null) {
            throw ValidationException::withMessages(["contenido.{$campo}" => ['El valor no existe o no está activo.']]);
        }

        return $id;
    }

    /** Igual que {@see porCodigo()}, pero acepta `null` y lo deja pasar. */
    public function porCodigoONulo(string $tabla, mixed $codigo, string $campo): ?int
    {
        return $codigo === null ? null : $this->porCodigo($tabla, $codigo, $campo);
    }

    public function uuidDe(string $tabla, ?int $id): ?string
    {
        return $id === null ? null : $this->repositorio->uuidPorId($tabla, $id);
    }

    public function codigoDe(string $tabla, ?int $id): ?string
    {
        return $id === null ? null : $this->repositorio->codigoPorId($tabla, $id);
    }
}
