<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EstadoPqrsd;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Un cambio de estado de una solicitud. `created_at` es la fecha del cambio: el seguimiento
 * público muestra sólo el estado alcanzado y esa fecha.
 *
 * @property int $id
 * @property int $solicitud_id
 * @property EstadoPqrsd $estado
 * @property Carbon $created_at
 */
#[Fillable(['solicitud_id', 'estado'])]
final class PqrsdEvento extends Model
{
    protected $table = 'pqrsd.evento';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['estado' => EstadoPqrsd::class];
    }
}
