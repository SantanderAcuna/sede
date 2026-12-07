<?php

declare(strict_types=1);

namespace App\Http\Resources\Cms;

use App\Models\Cms\FormularioCampo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un campo de un formulario con su tipo y sus opciones. Se identifica por su `id`: la tabla no tiene uuid.
 *
 * @mixin FormularioCampo
 */
final class CampoFormularioResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => 'campo_formulario',
            'tipo' => ['codigo' => $this->tipo->codigo, 'nombre' => $this->tipo->nombre],
            'nombre' => $this->nombre,
            'etiqueta' => $this->etiqueta,
            'ayuda' => $this->ayuda,
            'requerido' => $this->requerido,
            'orden' => $this->orden,
            'patron_validacion' => $this->patron_validacion,
            'mensaje_error' => $this->mensaje_error,
            'valor_defecto' => $this->valor_defecto,
            'opciones' => $this->opciones->map(fn ($o): array => ['valor' => $o->valor, 'etiqueta' => $o->etiqueta])->values()->all(),
        ];
    }
}
