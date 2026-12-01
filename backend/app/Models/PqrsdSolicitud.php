<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CanalRespuestaPqrsd;
use App\Enums\EstadoPqrsd;
use App\Enums\TipoDocumentoPqrsd;
use App\Enums\TipoPersonaPqrsd;
use App\Enums\TipoPqrsd;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Una petición, queja, reclamo, sugerencia, denuncia o felicitación radicada por un ciudadano.
 *
 * Guarda datos personales: ninguna lectura pública puede devolverlos. El seguimiento en línea
 * sólo lee `radicado`, `tipo`, `estado`, la fecha de radicación y los eventos.
 *
 * @property int $id
 * @property string $uuid
 * @property int $radicado_anio
 * @property int $radicado_consecutivo
 * @property string $radicado Año y consecutivo con seis cifras: `2026-000001`.
 * @property string $codigo_seguimiento
 * @property TipoPqrsd $tipo
 * @property EstadoPqrsd $estado
 * @property bool $es_anonima
 * @property TipoPersonaPqrsd|null $tipo_persona
 * @property string|null $nombre_razon_social
 * @property TipoDocumentoPqrsd|null $tipo_documento
 * @property string|null $numero_documento
 * @property string|null $correo
 * @property string|null $telefono
 * @property string|null $direccion
 * @property string|null $barrio_vereda
 * @property string|null $municipio
 * @property string $pais
 * @property CanalRespuestaPqrsd|null $canal_respuesta
 * @property int|null $dependencia_id
 * @property string $objeto
 * @property int $anexos_count
 * @property Carbon $aceptacion_condiciones_en
 * @property string|null $ip_origen
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable([
    'uuid', 'radicado_anio', 'radicado_consecutivo', 'codigo_seguimiento', 'tipo', 'estado', 'es_anonima',
    'tipo_persona', 'nombre_razon_social', 'tipo_documento', 'numero_documento', 'correo', 'telefono',
    'direccion', 'barrio_vereda', 'municipio', 'pais', 'canal_respuesta', 'dependencia_id', 'objeto',
    'anexos_count', 'aceptacion_condiciones_en', 'ip_origen',
])]
final class PqrsdSolicitud extends Model
{
    /**
     * Tamaño máximo de cada adjunto, en kilobytes: el límite físico del servidor, no una política.
     * Es el `upload_max_filesize = 20M` de `docker/app/php.ini` (con `post_max_size = 25M` y el
     * `client_max_body_size` de nginx para el resto del formulario); validarlo aquí da al ciudadano
     * un 422 con mensaje en vez de un fallo de PHP. RN-B1-010 (Art. 23 CP; Ley 1755/2015) prohíbe
     * restringir formatos y cantidad, así que no hay lista de tipos ni tope de archivos.
     */
    public const ANEXO_MAXIMO_KB = 20480;

    /** Largo de la columna `pqrsd.anexo.nombre_original`: un nombre más largo se recorta, no se rechaza. */
    public const ANEXO_NOMBRE_MAXIMO = 255;

    /** Disco privado de los adjuntos: sin URL pública ni `storage:link`. */
    public const ANEXO_DISCO = 'local';

    protected $table = 'pqrsd.solicitud';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'tipo' => TipoPqrsd::class,
            'estado' => EstadoPqrsd::class,
            'tipo_persona' => TipoPersonaPqrsd::class,
            'tipo_documento' => TipoDocumentoPqrsd::class,
            'canal_respuesta' => CanalRespuestaPqrsd::class,
            'es_anonima' => 'boolean',
            'anexos_count' => 'integer',
            'aceptacion_condiciones_en' => 'datetime',
        ];
    }

    /** El radicado con el consecutivo de seis cifras: `2026-000001`. */
    public function getRadicadoAttribute(): string
    {
        return sprintf('%d-%06d', $this->radicado_anio, $this->radicado_consecutivo);
    }

    /** @return BelongsTo<Dependencia, $this> */
    public function dependencia(): BelongsTo
    {
        return $this->belongsTo(Dependencia::class, 'dependencia_id');
    }

    /** @return HasMany<PqrsdAnexo, $this> */
    public function anexos(): HasMany
    {
        return $this->hasMany(PqrsdAnexo::class, 'solicitud_id');
    }

    /** @return HasMany<PqrsdEvento, $this> */
    public function eventos(): HasMany
    {
        return $this->hasMany(PqrsdEvento::class, 'solicitud_id')->orderBy('created_at')->orderBy('id');
    }

    /** @return HasOne<PqrsdAcuseRecibo, $this> */
    public function acuse(): HasOne
    {
        return $this->hasOne(PqrsdAcuseRecibo::class, 'solicitud_id');
    }
}
