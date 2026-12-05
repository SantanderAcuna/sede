<?php

declare(strict_types=1);

namespace App\Models\Cms;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Versión editorial de una página en un idioma: el texto que se revisa, se aprueba y se publica.
 *
 * Una página tiene como máximo una versión publicada por idioma (la base lo impide) y no se borra ninguna versión:
 * el historial queda completo. Solo una versión en borrador se edita.
 *
 * @property int $id
 * @property string $uuid
 * @property int $pagina_id
 * @property int $idioma_id
 * @property int $estado_id
 * @property int $numero_version
 * @property string $titulo
 * @property string|null $resumen
 * @property string|null $seo_titulo
 * @property string|null $seo_descripcion
 * @property string|null $seo_canonical
 * @property string $seo_robots
 * @property int|null $autor_id
 * @property int|null $revisor_id
 * @property int|null $aprobador_id
 * @property string|null $motivo_cambio
 * @property Carbon|null $programada_para
 * @property Carbon|null $publicada_en
 * @property bool $es_publicada
 * @property Carbon|null $retirado_en
 * @property string|null $motivo_retiro
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property list<string>|null $transiciones_disponibles Lo que quien consulta puede hacer con ella; la rellena el servicio.
 * @property-read Pagina $pagina
 * @property-read Idioma $idioma
 * @property-read EstadoContenido $estado
 */
#[Fillable([
    'pagina_id', 'idioma_id', 'estado_id', 'numero_version', 'titulo', 'resumen', 'seo_titulo', 'seo_descripcion',
    'seo_canonical', 'seo_robots', 'autor_id', 'revisor_id', 'aprobador_id', 'motivo_cambio', 'programada_para',
    'retirado_en', 'motivo_retiro', 'created_by', 'updated_by',
])]
final class PaginaVersion extends Model
{
    use HasUuids;

    protected $table = 'cms.pagina_version';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'es_publicada' => 'boolean',
            'programada_para' => 'datetime',
            'publicada_en' => 'datetime',
            'retirado_en' => 'datetime',
        ];
    }

    /** @return BelongsTo<Pagina, $this> */
    public function pagina(): BelongsTo
    {
        return $this->belongsTo(Pagina::class, 'pagina_id');
    }

    /** @return BelongsTo<Idioma, $this> */
    public function idioma(): BelongsTo
    {
        return $this->belongsTo(Idioma::class, 'idioma_id');
    }

    /** @return BelongsTo<EstadoContenido, $this> */
    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoContenido::class, 'estado_id');
    }
}
