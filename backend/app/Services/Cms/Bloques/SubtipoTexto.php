<?php

declare(strict_types=1);

namespace App\Services\Cms\Bloques;

use App\Support\Html\SanitizadorHtml;
use App\Support\Noticias\ContenidoNoticia;
use Illuminate\Validation\ValidationException;
use stdClass;

/**
 * Texto enriquecido (`cms.bloque_texto`).
 *
 * El HTML se sanea con la lista blanca del sitio al guardar (control principal contra XSS almacenado) y se guarda aparte
 * el texto plano, que sirve para la búsqueda. Sin imágenes: las imágenes van en su propio bloque, con texto alternativo.
 */
final class SubtipoTexto extends SubtipoBase
{
    /**
     * {@inheritDoc}
     */
    public function tabla(): string
    {
        return 'cms.bloque_texto';
    }

    /**
     * {@inheritDoc}
     */
    public function reglas(): array
    {
        return [
            'contenido.html' => ['required', 'string', 'max:200000'],
            'contenido.nivel_encabezado' => ['sometimes', 'integer', 'between:1,6'],
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function fila(array $contenido, ResolvedorDeReferencias $referencias): array
    {
        $html = ContenidoNoticia::limpio((string) $contenido['html'], new SanitizadorHtml([]));
        $plano = ContenidoNoticia::textoPlano($html);
        if ($plano === '') {
            throw ValidationException::withMessages(['contenido.html' => ['El texto no puede quedar vacío.']]);
        }

        return ['html' => $html, 'texto_plano' => $plano, 'nivel_encabezado' => $this->entero($contenido, 'nivel_encabezado', 2)];
    }

    /**
     * {@inheritDoc}
     */
    public function contenido(stdClass $fila, array $hijos, ResolvedorDeReferencias $referencias): array
    {
        return ['html' => $fila->html, 'nivel_encabezado' => (int) $fila->nivel_encabezado];
    }
}
