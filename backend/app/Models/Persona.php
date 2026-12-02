<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Traits\HasUuids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;

/**
 * Persona vinculada a la entidad (servidor, empleado o contratista).
 *
 * El número de documento se cifra en reposo y se indexa por hash; nunca se expone
 * en las vistas públicas ni en los recursos del sitio.
 *
 * @property int $id
 * @property string $uuid
 * @property string|null $foto_uuid
 * @property string $nombres_apellidos
 * @property bool $es_pep
 * @property string|null $ciudad_nacimiento
 * @property Carbon|null $fecha_publicacion
 * @property Carbon|null $retirado_en
 */
#[Fillable([
    'uuid', 'tipo_documento_id', 'nombres_apellidos', 'pais_nacimiento_id', 'departamento_nacimiento_id',
    'ciudad_nacimiento', 'es_pep', 'url_hoja_de_vida', 'fecha_publicacion',
    'retirado_en', 'motivo_retiro', 'created_by', 'updated_by', 'foto_uuid',
])]
#[Hidden(['numero_documento_cifrado', 'documento_hash'])]
final class Persona extends Model
{
    use HasUuids;

    protected $table = 'per.persona';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'es_pep' => 'boolean',
            'fecha_publicacion' => 'datetime',
            'retirado_en' => 'datetime',
        ];
    }

    /** Cifra el documento y guarda su hash para búsquedas sin descifrar. */
    public function setNumeroDocumentoAttribute(?string $valor): void
    {
        $documento = preg_replace('/[^0-9A-Za-z]/', '', (string) $valor) ?? '';
        if ($documento === '') {
            $this->attributes['numero_documento_cifrado'] = null;
            $this->attributes['documento_hash'] = null;

            return;
        }

        $this->attributes['numero_documento_cifrado'] = Crypt::encryptString($documento);
        $this->attributes['documento_hash'] = hash('sha256', mb_strtoupper($documento));
    }

    /** Devuelve el documento descifrado solo al panel autorizado. */
    public function getNumeroDocumentoAttribute(): ?string
    {
        $cifrado = $this->attributes['numero_documento_cifrado'] ?? null;
        if (! is_string($cifrado) || $cifrado === '') {
            return null;
        }

        try {
            return Crypt::decryptString($cifrado);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Foto del servidor, guardada en la mediateca; sin ella el sitio muestra el icono de usuario.
     *
     * @return BelongsTo<FileMedia, $this>
     */
    public function foto(): BelongsTo
    {
        return $this->belongsTo(FileMedia::class, 'foto_uuid', 'uuid');
    }

    /** @return BelongsTo<TipoDocumentoIdentidad, $this> */
    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(TipoDocumentoIdentidad::class, 'tipo_documento_id');
    }

    /** @return BelongsTo<Pais, $this> */
    public function paisNacimiento(): BelongsTo
    {
        return $this->belongsTo(Pais::class, 'pais_nacimiento_id');
    }

    /** @return BelongsTo<Departamento, $this> */
    public function departamentoNacimiento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class, 'departamento_nacimiento_id');
    }

    /** @return HasMany<Vinculacion, $this> */
    public function vinculaciones(): HasMany
    {
        return $this->hasMany(Vinculacion::class, 'persona_id');
    }

    /** @return HasMany<FormacionAcademica, $this> */
    public function formaciones(): HasMany
    {
        return $this->hasMany(FormacionAcademica::class, 'persona_id');
    }

    /** @return HasMany<ExperienciaLaboral, $this> */
    public function experiencias(): HasMany
    {
        return $this->hasMany(ExperienciaLaboral::class, 'persona_id');
    }

    /** @return HasMany<HojaVidaPublicada, $this> */
    public function hojasDeVida(): HasMany
    {
        return $this->hasMany(HojaVidaPublicada::class, 'persona_id');
    }
}
