<?php

declare(strict_types=1);

namespace App\Services\Cms\Bloques;

use App\Contracts\Cms\SubtipoDeBloque;

/**
 * Qué subtipo guarda cada tipo de bloque.
 *
 * `hero` e `imagen` comparten el subtipo de medio (una imagen con texto alternativo y un enlace opcional); `separador` y
 * `contactos_entidad` no guardan contenido (el sitio llena los contactos con los de la entidad). Los otros diez tipos tienen su propio subtipo.
 */
final class CatalogoDeSubtipos
{
    /** @var array<string, SubtipoDeBloque> */
    private readonly array $porTipo;

    public function __construct()
    {
        $medio = new SubtipoMedio;
        $sinContenido = new SubtipoSeparador;
        $this->porTipo = [
            'hero' => $medio,
            'texto_rico' => new SubtipoTexto,
            'imagen' => $medio,
            'video' => new SubtipoVideo,
            'galeria' => new SubtipoGaleria,
            'enlace' => new SubtipoEnlace,
            'acordeon' => new SubtipoAcordeon,
            'lista' => new SubtipoLista,
            'aviso' => new SubtipoAviso,
            'documento' => new SubtipoDocumento,
            'formulario' => new SubtipoFormulario,
            'separador' => $sinContenido,
            'tabla' => new SubtipoTabla,
            'contactos_entidad' => $sinContenido,
        ];
    }

    /** El subtipo que guarda ese tipo de bloque, o `null` si el tipo no existe. */
    public function para(string $codigoDeTipo): ?SubtipoDeBloque
    {
        return $this->porTipo[$codigoDeTipo] ?? null;
    }

    /**
     * @return list<string> Códigos de los catorce tipos de bloque.
     */
    public function codigos(): array
    {
        return array_keys($this->porTipo);
    }
}
