<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Clasificación editable de un canal de contacto (teléfono, correo, WhatsApp…).
 */
#[Fillable(['codigo', 'nombre', 'descripcion', 'orden', 'esta_activo', 'fuente_legal'])]
final class TipoContacto extends Model
{
    protected $table = 'ref.tipos_contacto';
}
