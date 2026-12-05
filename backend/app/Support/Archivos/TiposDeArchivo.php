<?php

declare(strict_types=1);

namespace App\Support\Archivos;

use Illuminate\Http\UploadedFile;

/**
 * Qué tipos de archivo acepta el sistema y cómo se sirven.
 *
 * Es la única lista: la validación de las subidas y el nombre con que se guarda cada archivo salen de aquí, para que
 * no se desalineen (antes cada formulario repetía la suya). SVG no está: es XML con scripts posibles y, servido desde el
 * mismo origen, ejecuta código en la sesión de quien lo abre (H-13).
 */
final class TiposDeArchivo
{
    /** Extensiones con las que se guarda un archivo; lo que no esté aquí queda como `.bin`. */
    public const EXTENSIONES = [
        'pdf', 'png', 'jpg', 'gif', 'webp',
        'doc', 'docx', 'odt', 'xls', 'xlsx', 'ppt', 'pptx',
        'zip', 'rar',
        'csv', 'json', 'xml',
    ];

    /** Tipos que el navegador puede mostrar sin riesgo; el resto se entrega como descarga. */
    private const MIME_EN_LINEA = ['application/pdf', 'image/png', 'image/jpeg', 'image/gif', 'image/webp'];

    /**
     * La extensión con la que se puede guardar el archivo, o `null` si su tipo no está permitido.
     *
     * Sale del contenido (`guessExtension()` mira los bytes), no del nombre que manda el cliente: un PNG llamado `x.php`
     * es `png`. Los datos abiertos (CSV, JSON, XML) son la excepción: el detector los ve como texto o los confunde, así que
     * se juzgan siempre por su contenido y se guardan con la extensión que declaran.
     */
    public static function extensionSegura(UploadedFile $archivo): ?string
    {
        $abierto = FormatoAbierto::declarada($archivo);
        if ($abierto !== null) {
            return FormatoAbierto::problema($abierto, (string) $archivo->getContent()) === null ? $abierto : null;
        }

        $extension = strtolower((string) $archivo->guessExtension());
        $extension = $extension === 'jpeg' ? 'jpg' : $extension;

        return in_array($extension, self::EXTENSIONES, true) ? $extension : null;
    }

    /**
     * ¿El nombre del archivo termina en una extensión permitida? Es otra comprobación, aparte del contenido: un PNG
     * llamado `x.php` no se acepta aunque sus bytes sean una imagen.
     */
    public static function nombreConExtensionPermitida(UploadedFile $archivo): bool
    {
        $extension = strtolower($archivo->getClientOriginalExtension());
        $extension = $extension === 'jpeg' ? 'jpg' : $extension;

        return in_array($extension, self::EXTENSIONES, true);
    }

    /** Texto de ayuda para el mensaje de error de una subida rechazada por su tipo. */
    public static function mensajeDeTipoNoPermitido(): string
    {
        return 'Tipo de archivo no permitido. Se aceptan PDF, imágenes (PNG, JPG, GIF, WebP), documentos de Office y OpenDocument, ZIP, RAR y datos abiertos (CSV, JSON, XML).';
    }

    /**
     * ¿Se puede mostrar dentro de la página? Solo PDF e imágenes. CSV, JSON y XML se descargan: un XML servido en línea
     * puede ejecutar scripts si declara un espacio de nombres de página web.
     */
    public static function seMuestraEnLinea(string $mime): bool
    {
        return in_array(strtolower($mime), self::MIME_EN_LINEA, true);
    }
}
