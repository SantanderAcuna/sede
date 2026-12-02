<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\Pqrsd\DatosDeRadicacion;
use App\Enums\CanalRespuestaPqrsd;
use App\Enums\ModalidadPqrsd;
use App\Enums\TipoDocumentoPqrsd;
use App\Enums\TipoPersonaPqrsd;
use App\Enums\TipoPqrsd;
use App\Models\Dependencia;
use App\Models\PqrsdSolicitud;
use App\Support\Api\ApiResponse;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * La radicación pública de una solicitud ciudadana (multipart, por los adjuntos).
 *
 * Los campos de identidad se exigen sólo en la modalidad personal: en la anónima se excluyen de
 * lo validado, de modo que aunque el cliente los mande nada de eso llega al servicio. El campo
 * trampa `sitio_web` está oculto a las personas y a la tecnología de apoyo; si llega con algo, una
 * máquina lo llenó y la solicitud se rechaza sin guardar nada.
 */
final class RadicarPqrsdRequest extends FormRequest
{
    private const MAXIMO_DEL_OBJETO = 2000;

    private const MINIMO_DEL_OBJETO = 10;

    private const PAIS_POR_DEFECTO = 'Colombia';

    public function authorize(): bool
    {
        // Pública: el contrato declara la operación con `security: []`.
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $anonima = 'exclude_if:modalidad,'.ModalidadPqrsd::ANONIMA->value;
        $juridica = TipoPersonaPqrsd::JURIDICA->value;
        $natural = TipoPersonaPqrsd::NATURAL->value;

        return [
            'sitio_web' => ['prohibited'],
            'modalidad' => ['required', Rule::enum(ModalidadPqrsd::class)],
            'tipo_solicitud' => ['required', Rule::enum(TipoPqrsd::class)],
            'descripcion' => ['required', 'string', 'min:'.self::MINIMO_DEL_OBJETO, 'max:'.self::MAXIMO_DEL_OBJETO],
            'autorizacion' => ['required', 'accepted'],
            'tipo_persona' => [$anonima, 'required', Rule::enum(TipoPersonaPqrsd::class)],
            'razon_social' => [$anonima, "required_if:tipo_persona,{$juridica}", 'nullable', 'string', 'max:240'],
            'primer_nombre' => [$anonima, "required_if:tipo_persona,{$natural}", 'nullable', 'string', 'max:80'],
            'segundo_nombre' => [$anonima, 'nullable', 'string', 'max:80'],
            'primer_apellido' => [$anonima, "required_if:tipo_persona,{$natural}", 'nullable', 'string', 'max:80'],
            'segundo_apellido' => [$anonima, 'nullable', 'string', 'max:80'],
            'tipo_documento' => [$anonima, 'required', Rule::enum(TipoDocumentoPqrsd::class)],
            'numero_documento' => [$anonima, 'required', 'regex:/^[A-Za-z0-9.\-]{3,30}$/'],
            'correo' => [
                $anonima, 'nullable', 'email:rfc', 'max:240',
                'required_if:canal_respuesta,'.CanalRespuestaPqrsd::CORREO->value,
            ],
            'confirmacion_correo' => [$anonima, 'required_with:correo', 'nullable', 'same:correo'],
            'telefono' => [$anonima, 'nullable', 'string', 'max:40'],
            'direccion' => [$anonima, 'nullable', 'string', 'max:240'],
            'barrio_vereda' => [$anonima, 'nullable', 'string', 'max:160'],
            'municipio' => [$anonima, 'nullable', 'string', 'max:160'],
            'pais' => [$anonima, 'nullable', 'string', 'max:80'],
            'canal_respuesta' => [$anonima, 'required', Rule::enum(CanalRespuestaPqrsd::class)],
            'dependencia_uuid' => ['nullable', 'uuid', $this->reglaDeDependenciaPublicada()],
            'anexos' => ['nullable', 'array'],
            'anexos.*' => ['file', 'max:'.PqrsdSolicitud::ANEXO_MAXIMO_KB],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'sitio_web.prohibited' => 'No se pudo procesar la solicitud.',
            'descripcion.min' => 'Describa su solicitud con al menos '.self::MINIMO_DEL_OBJETO.' caracteres.',
            'descripcion.max' => 'La descripción no puede tener más de '.self::MAXIMO_DEL_OBJETO.' caracteres.',
            'autorizacion.accepted' => 'Debe aceptar el tratamiento de sus datos para radicar la solicitud.',
            'confirmacion_correo.same' => 'La confirmación del correo no coincide.',
            'correo.required_if' => 'Indique un correo electrónico: es el canal de respuesta elegido.',
            'numero_documento.regex' => 'El número de documento sólo admite letras, números, puntos y guiones.',
            'anexos.*.max' => 'Cada archivo puede pesar hasta '.(PqrsdSolicitud::ANEXO_MAXIMO_KB / 1024).' MB.',
            'anexos.*.uploaded' => 'El archivo no se pudo subir: supera el tamaño máximo permitido ('.(PqrsdSolicitud::ANEXO_MAXIMO_KB / 1024).' MB).',
        ];
    }

    /**
     * Si la trampa saltó, la respuesta es un 422 genérico sin ningún error por campo: nombrar
     * `sitio_web` le diría al programa que lo llenó cuál era la trampa.
     */
    protected function failedValidation(Validator $validator): void
    {
        if ($validator->errors()->has('sitio_web')) {
            throw new HttpResponseException(ApiResponse::error('No se pudo procesar la solicitud.', 422));
        }

        parent::failedValidation($validator);
    }

    /**
     * Lo validado, en un objeto tipado. La modalidad anónima ya excluyó los campos de identidad.
     */
    public function datos(): DatosDeRadicacion
    {
        $v = $this->validated();
        $esAnonima = $v['modalidad'] === ModalidadPqrsd::ANONIMA->value;
        $tipoPersona = $esAnonima ? null : TipoPersonaPqrsd::from($this->texto($v, 'tipo_persona'));
        $tipoDocumento = $esAnonima ? null : TipoDocumentoPqrsd::from($this->texto($v, 'tipo_documento'));
        $canal = $esAnonima ? null : CanalRespuestaPqrsd::from($this->texto($v, 'canal_respuesta'));

        return new DatosDeRadicacion(
            tipo: TipoPqrsd::from($this->texto($v, 'tipo_solicitud')),
            objeto: $this->texto($v, 'descripcion'),
            esAnonima: $esAnonima,
            tipoPersona: $tipoPersona,
            nombreRazonSocial: $this->nombreCompleto($v, $tipoPersona),
            tipoDocumento: $tipoDocumento,
            numeroDocumento: $this->opcional($v, 'numero_documento'),
            correo: $this->opcional($v, 'correo'),
            telefono: $this->opcional($v, 'telefono'),
            direccion: $this->opcional($v, 'direccion'),
            barrioVereda: $this->opcional($v, 'barrio_vereda'),
            municipio: $this->opcional($v, 'municipio'),
            pais: $this->opcional($v, 'pais') ?? self::PAIS_POR_DEFECTO,
            canalRespuesta: $canal,
            dependenciaUuid: $this->opcional($v, 'dependencia_uuid'),
        );
    }

    /**
     * Los adjuntos subidos, ya validados en tipo y tamaño.
     *
     * @return list<UploadedFile>
     */
    public function anexos(): array
    {
        $archivos = $this->file('anexos', []);

        return array_values(array_filter((array) $archivos, static fn (mixed $a): bool => $a instanceof UploadedFile));
    }

    /**
     * Una dependencia sólo vale si la Entidad la tiene publicada: se identifica por su `uuid` porque
     * el nombre se repite entre secretarías. El desplegable del sitio se llena desde `GET /dependencias`.
     */
    private function reglaDeDependenciaPublicada(): Closure
    {
        return static function (string $atributo, mixed $valor, Closure $fallar): void {
            $existe = is_string($valor) && Str::isUuid($valor) && Dependencia::query()->activas()->where('uuid', $valor)
                ->whereHas('entidad', static fn ($entidad) => $entidad->whereNull('entidad_padre_id'))
                // Un sector o el consejo solo agrupan: no reciben peticiones.
                ->where(static fn ($consulta) => $consulta->whereNull('tipo')->orWhereNotIn('tipo', ['sector', 'consejo']))
                ->exists();

            if (! $existe) {
                $fallar('La dependencia elegida no existe.');
            }
        };
    }

    /** @param  array<string, mixed>  $validado */
    private function texto(array $validado, string $clave): string
    {
        return is_string($validado[$clave] ?? null) ? $validado[$clave] : '';
    }

    /** @param  array<string, mixed>  $validado */
    private function opcional(array $validado, string $clave): ?string
    {
        $valor = $this->texto($validado, $clave);

        return $valor === '' ? null : $valor;
    }

    /**
     * La razón social de una persona jurídica, o los nombres y apellidos de una natural, en una
     * sola cadena. En la modalidad anónima no hay nombre.
     *
     * @param  array<string, mixed>  $validado
     */
    private function nombreCompleto(array $validado, ?TipoPersonaPqrsd $tipoPersona): ?string
    {
        if ($tipoPersona === TipoPersonaPqrsd::JURIDICA) {
            return $this->opcional($validado, 'razon_social');
        }

        if ($tipoPersona === null) {
            return null;
        }

        $partes = array_filter([
            $this->opcional($validado, 'primer_nombre'),
            $this->opcional($validado, 'segundo_nombre'),
            $this->opcional($validado, 'primer_apellido'),
            $this->opcional($validado, 'segundo_apellido'),
        ], static fn (?string $parte): bool => $parte !== null);

        return implode(' ', $partes);
    }
}
