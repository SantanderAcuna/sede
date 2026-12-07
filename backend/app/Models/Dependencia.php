<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TipoDependencia;
use App\Support\Tramites\ContactoPublicable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Una dependencia de la Alcaldía: secretaría, dirección, oficina, instituto… con su lugar en la
 * estructura (entidad y padre), su responsable y la información que publica de sí misma.
 *
 * @property int $id
 * @property string $uuid
 * @property string $nombre
 * @property int|null $entidad_id
 * @property int|null $dependencia_padre_id
 * @property string|null $codigo
 * @property int $nivel_jerarquia
 * @property string|null $extension
 * @property string|null $correo
 * @property string|null $funciones
 * @property string|null $imagen_uuid
 * @property string|null $organigrama_uuid
 * @property string|null $responsable_foto_uuid
 * @property string|null $responsable_nombre
 * @property string|null $responsable_cargo
 * @property int $orden
 * @property TipoDependencia|null $tipo
 * @property string|null $mision
 * @property string|null $vision
 * @property string|null $organigrama_descripcion
 * @property list<array{titulo: string, parrafos: list<string>}>|null $secciones
 * @property array{formacion?: list<string>, experiencia?: list<string>, resumen?: list<string>}|null $responsable_perfil
 * @property string|null $fuente_url
 * @property Carbon|null $fecha_publicacion
 * @property Carbon|null $retirado_en
 * @property string|null $motivo_retiro
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable([
    'uuid', 'entidad_id', 'dependencia_padre_id', 'codigo', 'nombre', 'nivel_jerarquia',
    'extension', 'correo', 'funciones', 'responsable_nombre', 'responsable_cargo', 'responsable_id', 'orden',
    'tipo', 'mision', 'vision', 'secciones', 'responsable_perfil', 'fuente_url',
    'imagen_uuid', 'organigrama_uuid', 'organigrama_descripcion', 'responsable_foto_uuid',
    'fecha_publicacion', 'retirado_en', 'motivo_retiro',
])]
final class Dependencia extends Model
{
    protected $table = 'ent.dependencia';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tipo' => TipoDependencia::class,
            'secciones' => 'array',
            'responsable_perfil' => 'array',
            'fecha_publicacion' => 'datetime',
            'retirado_en' => 'datetime',
        ];
    }

    /**
     * Limita la consulta a las dependencias que la Entidad no ha retirado.
     *
     * Toda lectura pública pasa por aquí: una dependencia retirada conserva su fila (y sus
     * trámites), pero deja de mostrarse.
     *
     * @param  Builder<self>  $consulta  Consulta sobre `ent.dependencia`.
     * @return Builder<self> La misma consulta, solo con las dependencias activas.
     */
    public function scopeActivas(Builder $consulta): Builder
    {
        return $consulta->whereNull('retirado_en');
    }

    /**
     * Las dependencias de las que esta cuelga, desde la raíz hasta su padre inmediato.
     *
     * Recorre `padre` de abajo hacia arriba; con `padre.padre.padre.padre` ya cargado (la
     * jerarquía admite cinco niveles) no hace ninguna consulta.
     *
     * @return Collection<int, self> Vacía si es de primer nivel; la más alta primero.
     */
    public function ancestros(): Collection
    {
        $ruta = new Collection;

        for ($actual = $this->padre; $actual !== null; $actual = $actual->padre) {
            if ($actual->retirado_en === null) {
                $ruta->prepend($actual);
            }
        }

        return $ruta;
    }

    /**
     * El perfil del responsable con sus tres apartados siempre presentes.
     *
     * La columna es libre (la Entidad puede guardar solo uno de los apartados); quien la consume
     * —la ficha pública y el panel— recibe siempre la misma forma.
     *
     * @return array{formacion: list<string>, experiencia: list<string>, resumen: list<string>}
     */
    public function perfilDelResponsable(): array
    {
        $perfil = $this->responsable_perfil ?? [];

        return [
            'formacion' => self::listaDeTextos($perfil['formacion'] ?? null),
            'experiencia' => self::listaDeTextos($perfil['experiencia'] ?? null),
            'resumen' => self::listaDeTextos($perfil['resumen'] ?? null),
        ];
    }

    /**
     * Los apartados que la dependencia publica de sí misma, sin los que quedaron vacíos.
     *
     * @return list<array{titulo: string, parrafos: list<string>}>
     */
    public function seccionesPublicadas(): array
    {
        $publicadas = [];

        foreach ($this->secciones ?? [] as $seccion) {
            $titulo = is_string($seccion['titulo'] ?? null) ? trim($seccion['titulo']) : '';
            $parrafos = self::listaDeTextos($seccion['parrafos'] ?? null);

            if ($titulo !== '' && $parrafos !== []) {
                $publicadas[] = ['titulo' => $titulo, 'parrafos' => $parrafos];
            }
        }

        return $publicadas;
    }

    /**
     * @param  mixed  $valor  Lo que haya guardado la columna JSON en esa posición.
     * @return list<string> Los textos no vacíos y recortados; vacía si no era una lista.
     */
    private static function listaDeTextos(mixed $valor): array
    {
        if (! is_array($valor)) {
            return [];
        }

        $textos = array_map(static fn (mixed $texto): string => is_string($texto) ? trim($texto) : '', $valor);

        return array_values(array_filter($textos, static fn (string $texto): bool => $texto !== ''));
    }

    /**
     * Teléfonos propios publicables. Espera `contactos.tipo` ya cargados.
     *
     * @return list<string> Con el indicativo delante cuando lo tienen; vacía si no hay ninguno.
     */
    public function telefonosPublicos(): array
    {
        $telefonos = [];

        foreach ($this->contactos as $contacto) {
            if ($contacto->tipo?->codigo === 'telefono' && ContactoPublicable::esInstitucional($contacto->valor)) {
                $telefonos[] = trim($contacto->prefijo_pais.' '.$contacto->valor);
            }
        }

        return $telefonos;
    }

    /** @return HasMany<Contacto, $this> */
    public function contactos(): HasMany
    {
        return $this->hasMany(Contacto::class, 'dependencia_id');
    }

    /**
     * El vínculo vigente de quien dirige la dependencia, con su servidor.
     *
     * @return HasOne<Vinculacion, $this>
     */
    public function responsableVinculacion(): HasOne
    {
        return $this->hasOne(Vinculacion::class, 'dependencia_id')
            ->where('es_responsable', true)
            ->whereNull('retirado_en');
    }

    /**
     * Imagen o logo propio de la dependencia, guardado en la mediateca.
     *
     * @return BelongsTo<FileMedia, $this>
     */
    public function imagen(): BelongsTo
    {
        return $this->belongsTo(FileMedia::class, 'imagen_uuid', 'uuid');
    }

    /**
     * Imagen del organigrama de procedimientos de la dependencia, guardada en la mediateca.
     *
     * @return BelongsTo<FileMedia, $this>
     */
    public function organigrama(): BelongsTo
    {
        return $this->belongsTo(FileMedia::class, 'organigrama_uuid', 'uuid');
    }

    /**
     * Foto de quien dirige la dependencia, guardada en la mediateca.
     *
     * @return BelongsTo<FileMedia, $this>
     */
    public function responsableFoto(): BelongsTo
    {
        return $this->belongsTo(FileMedia::class, 'responsable_foto_uuid', 'uuid');
    }

    /** @return BelongsTo<Entidad, $this> */
    public function entidad(): BelongsTo
    {
        return $this->belongsTo(Entidad::class, 'entidad_id');
    }

    /** @return BelongsTo<self, $this> */
    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'dependencia_padre_id');
    }

    /** @return HasMany<self, $this> */
    public function hijas(): HasMany
    {
        return $this->hasMany(self::class, 'dependencia_padre_id');
    }

    /** @return BelongsTo<User, $this> */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    /** @return HasMany<Tramite, $this> */
    public function tramites(): HasMany
    {
        return $this->hasMany(Tramite::class, 'dependencia_id');
    }
}
