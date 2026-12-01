<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Hoja de vida de aspirante publicada (1.14). */
#[Fillable(['uuid', 'persona_id', 'cargo_aspirado', 'proceso', 'documento_url', 'correo_comentarios', 'fecha_publicacion', 'fecha_retiro'])]
final class HojaVidaPublicada extends Model
{
    use HasUuids;

    protected $table = 'per.hoja_vida_publicada';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['fecha_publicacion' => 'datetime', 'fecha_retiro' => 'datetime'];
    }

    /** @return BelongsTo<Persona, $this> */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }
}
