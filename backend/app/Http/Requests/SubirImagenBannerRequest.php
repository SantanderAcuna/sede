<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Banner;
use App\Support\Imagenes\MedidasDeBanner;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * La imagen de una diapositiva y su texto alternativo, siempre juntos. Sin SVG; hasta 5 MB.
 * Cualquier proporción: el servidor la adapta a la franja de la portada (`AdaptadorDeBanner`).
 * Solo se rechaza la que tiene tantos píxeles que no se puede procesar.
 */
final class SubirImagenBannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('alt')) {
            $this->merge(['alt' => trim((string) $this->input('alt'))]);
        }
    }

    /** @return array<string, array<int, Closure|string>> */
    public function rules(): array
    {
        return [
            'imagen' => ['bail', 'required', 'file', 'max:5120', 'mimes:png,jpg,jpeg,webp', $this->sinExcesoDePixeles()],
            'alt' => ['required', 'string', 'max:'.Banner::ALT_MAX],
        ];
    }

    /**
     * Rechaza la imagen con tantos píxeles que decodificarla agotaría la memoria del servidor.
     *
     * Se ejecuta tras comprobar que es un archivo de imagen permitido; si no se pueden leer sus
     * medidas no opina (de eso ya se encarga `mimes`).
     */
    private function sinExcesoDePixeles(): Closure
    {
        return static function (string $atributo, mixed $valor, Closure $falla): void {
            if (! $valor instanceof UploadedFile) {
                return;
            }

            $medidas = @getimagesize($valor->getRealPath());
            if ($medidas === false) {
                return;
            }

            $motivo = MedidasDeBanner::motivoDeExceso((int) $medidas[0], (int) $medidas[1]);
            if ($motivo !== null) {
                $falla($motivo);
            }
        };
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'imagen.required' => 'Elija una imagen.',
            'imagen.max' => 'La imagen supera el tamaño máximo permitido (5 MB).',
            'imagen.mimes' => 'Solo se aceptan imágenes PNG, JPG o WebP.',
            'alt.required' => 'La imagen necesita su texto alternativo: describe lo que muestra para quien no la ve.',
        ];
    }
}
