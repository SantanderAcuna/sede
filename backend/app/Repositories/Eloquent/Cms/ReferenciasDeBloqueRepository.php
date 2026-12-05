<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\Cms;

use App\Contracts\Repositories\Cms\ReferenciasDeBloqueRepositoryInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Implementación con el constructor de consultas; solo toca las tablas de la lista blanca. */
final class ReferenciasDeBloqueRepository implements ReferenciasDeBloqueRepositoryInterface
{
    /** Tablas con uuid → ¿tienen `sitio_id`? */
    private const CON_UUID = ['cms.medio' => true, 'cms.pagina' => true, 'cms.formulario' => true, 'doc.documento' => false];

    private const CATALOGOS = [
        'cms.tipo_bloque', 'cms.region', 'cms.tipo_aviso', 'cms.tipo_enlace', 'cms.tipo_pagina', 'cms.categoria_noticia',
    ];

    public function idPorUuid(string $tabla, string $uuid, ?int $sitioId): ?int
    {
        $consulta = DB::table($this->conUuid($tabla))->where('uuid', $uuid);
        if ($sitioId !== null && self::CON_UUID[$tabla]) {
            $consulta->where('sitio_id', $sitioId);
        }
        $id = $consulta->value('id');

        return $id === null ? null : (int) $id;
    }

    public function idPorCodigo(string $tabla, string $codigo): ?int
    {
        $id = DB::table($this->catalogoValido($tabla))->where('codigo', $codigo)->where('esta_activo', true)->value('id');

        return $id === null ? null : (int) $id;
    }

    public function uuidPorId(string $tabla, int $id): ?string
    {
        $uuid = DB::table($this->conUuid($tabla))->where('id', $id)->value('uuid');

        return $uuid === null ? null : (string) $uuid;
    }

    public function codigoPorId(string $tabla, int $id): ?string
    {
        $codigo = DB::table($this->catalogoValido($tabla))->where('id', $id)->value('codigo');

        return $codigo === null ? null : (string) $codigo;
    }

    /**
     * {@inheritDoc}
     */
    public function catalogo(string $tabla): array
    {
        $elementos = [];
        foreach (DB::table($this->catalogoValido($tabla))->where('esta_activo', true)->orderBy('orden')->orderBy('id')->get(['codigo', 'nombre']) as $fila) {
            $elementos[] = ['codigo' => (string) $fila->codigo, 'nombre' => (string) $fila->nombre];
        }

        return $elementos;
    }

    private function conUuid(string $tabla): string
    {
        if (! array_key_exists($tabla, self::CON_UUID)) {
            throw new InvalidArgumentException("La tabla {$tabla} no se referencia por uuid desde un bloque.");
        }

        return $tabla;
    }

    private function catalogoValido(string $tabla): string
    {
        if (! in_array($tabla, self::CATALOGOS, true)) {
            throw new InvalidArgumentException("La tabla {$tabla} no es un catálogo de bloques.");
        }

        return $tabla;
    }
}
