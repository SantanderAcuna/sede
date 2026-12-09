<?php

declare(strict_types=1);

namespace App\Models\Acc;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Criterio de cumplimiento CC1 a CC32 del Anexo 1 de la Res. 1519/2020.
 *
 * Es un catálogo: la aplicación lo lee, no lo edita.
 *
 * @property int $id
 * @property string $uuid
 * @property string $codigo
 * @property string $nombre
 * @property int|null $fila_ita
 * @property bool $es_obligatorio
 * @property string|null $referencia_wcag
 */
final class Criterio extends Model
{
    use HasUuids;

    protected $table = 'acc.criterio';

    /** @var list<string> */
    protected $guarded = ['*'];
}
