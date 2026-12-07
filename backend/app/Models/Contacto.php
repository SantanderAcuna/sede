<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Canal de contacto público (entidad, sede o dependencia) con tipo del catálogo.
 */
#[Fillable([
    'uuid', 'tipo_contacto_id', 'valor', 'prefijo_pais', 'canal',
    'sede_id', 'dependencia_id', 'fecha_publicacion', 'retirado_en', 'motivo_retiro',
])]
final class Contacto extends Model
{
    protected $table = 'ent.contacto';

    /** @return BelongsTo<TipoContacto, $this> */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoContacto::class, 'tipo_contacto_id');
    }

    /** @return BelongsTo<Sede, $this> */
    public function sede(): BelongsTo
    {
        return $this->belongsTo(Sede::class, 'sede_id');
    }

    /** @return BelongsTo<Dependencia, $this> */
    public function dependencia(): BelongsTo
    {
        return $this->belongsTo(Dependencia::class, 'dependencia_id');
    }
}
