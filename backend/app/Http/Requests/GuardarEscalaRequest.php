<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\EscalaSalarial;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

/** Alta y edición de una escala salarial. */
final class GuardarEscalaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        /** @var EscalaSalarial|null $escala */
        $escala = $this->route('escala');

        return [
            'codigo' => ['required', 'string', 'max:40', function (string $attribute, mixed $value, \Closure $fail) use ($escala): void {
                $idActual = $escala !== null ? $escala->id : null;
                $existe = DB::table('per.escala_salarial')->where('codigo', $value)->when($idActual !== null, fn ($q) => $q->where('id', '!=', $idActual))->exists();
                if ($existe) {
                    $fail('El código de escala ya existe.');
                }
            }],
            'grado' => ['nullable', 'string', 'max:20'],
            'categoria' => ['nullable', 'string', 'max:60'],
            'valor' => ['nullable', 'numeric', 'min:0'],
            'publicar' => ['sometimes', 'boolean'],
        ];
    }
}
