<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Persona;
use App\Support\Tramites\ContactoPublicable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de un servidor público con su vinculación.
 *
 * El documento llega en claro solo al panel autorizado; el modelo lo cifra y
 * guarda el hash. Las validaciones de unicidad se resuelven por hash en el servicio.
 */
final class GuardarServidorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return list<int> */
    private function ids(string $tabla): array
    {
        return array_values(DB::table($tabla)->pluck('id')->map(static fn ($id): int => (int) $id)->all());
    }

    /**
     * ¿Se está completando el documento de una persona que aún no lo tiene, enviando solo una mitad?
     *
     * Tipo y número van juntos o ninguno (la base lo exige con un CHECK). Una persona sin documento puede
     * quedar sin él, pero si se envía una mitad la otra es obligatoria: así el error llega como 422 con
     * su campo y no como un fallo de la base. A quien ya tiene documento se le puede cambiar una mitad.
     *
     * @param  Persona  $persona  Persona que se edita.
     * @param  string  $otra  Campo que ya llegó con valor (`numero_documento` o `tipo_documento_id`).
     */
    private function completaElDocumento(Persona $persona, string $otra): bool
    {
        return $persona->getAttribute('numero_documento_cifrado') === null && $this->filled($otra);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        /** @var Persona|null $persona */
        $persona = $this->route('persona');

        return [
            'tipo_documento_id' => [$persona === null ? 'required' : Rule::requiredIf(fn (): bool => $this->completaElDocumento($persona, 'numero_documento')), 'nullable', 'integer', Rule::in($this->ids('ref.tipos_documento_identidad'))],
            'numero_documento' => $persona === null
                ? ['required', 'string', 'max:30']
                : [Rule::requiredIf(fn (): bool => $this->completaElDocumento($persona, 'tipo_documento_id')), 'nullable', 'string', 'max:30'],
            'nombres_apellidos' => ['required', 'string', 'max:250'],
            'pais_nacimiento_id' => ['nullable', 'integer', Rule::in($this->ids('ref.paises'))],
            'departamento_nacimiento_id' => ['nullable', 'integer', Rule::in($this->ids('ref.departamentos'))],
            'ciudad_nacimiento' => ['nullable', 'string', 'max:120'],
            'es_pep' => ['sometimes', 'boolean'],
            'dependencia_id' => ['required', 'integer', Rule::in($this->ids('ent.dependencia'))],
            'tipo_vinculacion_id' => ['required', 'integer', Rule::in($this->ids('ref.tipos_vinculacion'))],
            'cargo' => ['required', 'string', 'max:200'],
            'correo_institucional' => ['nullable', 'email', 'max:254'],
            'telefono_institucional' => ['nullable', 'string', 'max:30', function (string $atributo, mixed $valor, \Closure $fallar): void {
                if (is_string($valor) && trim($valor) !== '' && ! ContactoPublicable::esInstitucional($valor)) {
                    $fallar('El teléfono institucional no puede ser un móvil.');
                }
            }],
            'escala_salarial_id' => ['nullable', 'integer', Rule::in($this->ids('per.escala_salarial'))],
            'desde' => ['required', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'acto' => ['nullable', 'string', 'max:200'],
            'fecha_publicacion' => ['nullable', 'date'],
            'formaciones' => ['sometimes', 'array'],
            'formaciones.*.nivel_educativo_id' => ['required', 'integer', Rule::in($this->ids('ref.niveles_educativos'))],
            'formaciones.*.titulo' => ['nullable', 'string', 'max:250'],
            'formaciones.*.institucion' => ['nullable', 'string', 'max:250'],
            'formaciones.*.anio' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'experiencias' => ['sometimes', 'array'],
            'experiencias.*.entidad' => ['nullable', 'string', 'max:250'],
            'experiencias.*.cargo' => ['nullable', 'string', 'max:200'],
            'experiencias.*.desde' => ['nullable', 'date'],
            'experiencias.*.hasta' => ['nullable', 'date', 'after_or_equal:experiencias.*.desde'],
            'es_responsable' => ['sometimes', 'boolean'],
            'publicar' => ['sometimes', 'boolean'],
        ];
    }
}
