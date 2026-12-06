<?php

declare(strict_types=1);

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tipo de página del CMS (inicio, sección, normativa, contratación...), catálogo sembrado por F7.1.
 *
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 * @property bool $esta_activo
 */
#[Fillable(['codigo', 'nombre', 'descripcion', 'orden', 'esta_activo', 'fuente_legal'])]
final class TipoPagina extends Model
{
    protected $table = 'cms.tipo_pagina';

    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['esta_activo' => 'boolean'];
    }
}
