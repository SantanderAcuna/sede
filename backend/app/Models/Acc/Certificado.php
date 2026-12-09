<?php

declare(strict_types=1);

namespace App\Models\Acc;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Certificado de accesibilidad que firma el representante legal, con la auditoría interna de la Oficina TIC.
 *
 * Nace como borrador; al publicarlo el sitio lo muestra. Lo publicado no se borra: se retira con su motivo.
 *
 * @property int $id
 * @property string $uuid
 * @property int $entidad_id
 * @property int $version
 * @property string $emisor_nombre
 * @property string $emisor_cargo
 * @property Carbon $fecha_emision
 * @property Carbon|null $vigencia_hasta
 * @property string $nivel_wcag
 * @property string $url_certificado
 * @property string|null $porcentaje_cumplimiento
 * @property Carbon|null $fecha_publicacion
 * @property Carbon|null $retirado_en
 * @property string|null $motivo_retiro
 */
#[Fillable([
    'entidad_id', 'version', 'emisor_nombre', 'emisor_cargo', 'fecha_emision', 'vigencia_hasta', 'nivel_wcag', 'url_certificado',
    'porcentaje_cumplimiento', 'fecha_publicacion', 'retirado_en', 'motivo_retiro', 'created_by', 'updated_by',
])]
final class Certificado extends Model
{
    use HasUuids;

    protected $table = 'acc.certificado';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['fecha_emision' => 'date', 'vigencia_hasta' => 'date', 'fecha_publicacion' => 'datetime', 'retirado_en' => 'datetime'];
    }

    /** `borrador`, `publicado` o `retirado`: el retiro manda sobre lo demás. */
    public function estado(): string
    {
        if ($this->retirado_en !== null) {
            return 'retirado';
        }

        return $this->fecha_publicacion === null ? 'borrador' : 'publicado';
    }
}
