<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\Transparencia\EntradaDeDocumento;
use App\Models\TipoDocumentoPublicable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de un documento de transparencia.
 *
 * El documento necesita un archivo o una dirección externa. En la edición ambos son opcionales porque
 * el documento ya tiene su origen; la base de datos impide que quede sin ninguno.
 */
final class GuardarDocumentoTransparenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $esAlta = $this->isMethod('POST');

        return [
            'titulo' => ['required', 'string', 'max:300'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'tipo_id' => ['required', 'integer', Rule::exists(TipoDocumentoPublicable::class, 'id')->where('esta_activo', true)],
            'subseccion' => ['required', 'integer', 'between:1,10'],
            'fecha_documento' => ['nullable', 'date'],
            'formato_abierto' => ['sometimes', 'boolean'],
            'url_externa' => [$esAlta ? 'required_without:archivo' : 'nullable', 'nullable', 'url:https,http', 'max:2048'],
            'archivo' => ['nullable', 'file', 'max:20480', 'mimes:pdf,png,jpg,jpeg,gif,webp,doc,docx,odt,xls,xlsx,ppt,pptx,zip,rar'],
            'publicar' => ['sometimes', 'boolean'],
        ];
    }

    /** Lo validado, junto con el archivo, la decisión de publicar y quién actúa. */
    public function entrada(): EntradaDeDocumento
    {
        return new EntradaDeDocumento(
            campos: $this->safe()->except(['archivo', 'publicar']),
            archivo: $this->file('archivo'),
            publicar: $this->boolean('publicar'),
            usuarioId: $this->user()?->id,
        );
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'url_externa.required_without' => 'Indique un archivo o la dirección donde está publicado el documento.',
            'archivo.max' => 'El archivo supera el tamaño máximo permitido (20 MB).',
            'archivo.mimes' => 'Tipo de archivo no permitido. Se aceptan PDF, imágenes, documentos de Office y OpenDocument, ZIP y RAR.',
        ];
    }
}
