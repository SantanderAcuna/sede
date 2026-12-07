<?php

declare(strict_types=1);

namespace App\DTOs\Transparencia;

use Illuminate\Http\UploadedFile;

/**
 * Lo que el panel envía para crear o editar un documento de transparencia.
 *
 * Junta los campos validados con el archivo opcional, la decisión de publicar y quién actúa, para que el
 * servicio reciba un solo objeto en vez de una lista larga de parámetros.
 */
final readonly class EntradaDeDocumento
{
    /**
     * @param  array<string, mixed>  $campos  Campos validados de `GuardarDocumentoTransparenciaRequest`.
     * @param  UploadedFile|null  $archivo  Archivo nuevo; `null` si la persona no eligió uno.
     * @param  bool  $publicar  Verdadero publica el documento; falso lo deja en borrador.
     * @param  int|null  $usuarioId  Quien actúa, para la auditoría de autoría.
     */
    public function __construct(
        public array $campos,
        public ?UploadedFile $archivo,
        public bool $publicar,
        public ?int $usuarioId,
    ) {}
}
