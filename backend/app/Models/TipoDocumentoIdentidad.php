<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Catálogo `ref.tipos_documento_identidad`. */
final class TipoDocumentoIdentidad extends Model
{
    protected $table = 'ref.tipos_documento_identidad';

    /** @var list<string> */
    protected $fillable = ['codigo', 'nombre', 'orden', 'esta_activo'];
}
