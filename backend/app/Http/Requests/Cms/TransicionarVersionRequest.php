<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use App\DTOs\Cms\EntradaDeTransicion;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/** Cambio de estado editorial de una versión. */
final class TransicionarVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'estado' => ['required', 'string', 'max:40'],
            'motivo' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'programada_para' => ['sometimes', 'nullable', 'date'],
        ];
    }

    public function entrada(): EntradaDeTransicion
    {
        $programada = $this->validated('programada_para');

        return new EntradaDeTransicion(
            destino: (string) $this->validated('estado'),
            motivo: $this->validated('motivo') === null ? null : (string) $this->validated('motivo'),
            programadaPara: $programada === null ? null : CarbonImmutable::parse((string) $programada),
        );
    }
}
