<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Escala salarial publicada (categoría, grado, código y valor).
 *
 * @property int $id
 * @property string $uuid
 * @property string $codigo
 * @property string|null $grado
 * @property string|null $categoria
 * @property string|null $valor
 */
#[Fillable(['uuid', 'codigo', 'grado', 'categoria', 'valor', 'fecha_publicacion', 'retirado_en', 'motivo_retiro'])]
final class EscalaSalarial extends Model
{
    use HasUuids;

    protected $table = 'per.escala_salarial';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'fecha_publicacion' => 'datetime',
            'retirado_en' => 'datetime',
        ];
    }

    /** @return HasMany<Vinculacion, $this> */
    public function vinculaciones(): HasMany
    {
        return $this->hasMany(Vinculacion::class, 'escala_salarial_id');
    }
}
