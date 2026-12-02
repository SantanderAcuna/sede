<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Catálogo ISO 3166-1 alfa-2 de países. */
final class Pais extends Model
{
    protected $table = 'ref.paises';

    public $timestamps = false;
}
