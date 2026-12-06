<?php

declare(strict_types=1);

namespace App\Support\Archivos;

use Illuminate\Http\UploadedFile;

/**
 * Datos abiertos (CSV, JSON y XML): se reconocen por su contenido, no solo por el nombre.
 *
 * El detector de tipos de PHP ve estos archivos como texto plano, así que la extensión no puede salir de los bytes como
 * en los demás formatos. Aquí se acepta la que declara el nombre solo si el contenido es del formato; un archivo que dice
 * ser JSON y no lo es se rechaza, no se guarda con otro nombre. El XML con declaración de tipo de documento (DOCTYPE) se
 * rechaza: es la puerta de las entidades externas.
 */
final class FormatoAbierto
{
    public const EXTENSIONES = ['csv', 'json', 'xml'];

    private const MAXIMO_PROFUNDIDAD_JSON = 512;

    /** La extensión de datos abiertos que declara el nombre del archivo, o `null` si es de otro tipo. */
    public static function declarada(UploadedFile $archivo): ?string
    {
        $extension = strtolower($archivo->getClientOriginalExtension());

        return in_array($extension, self::EXTENSIONES, true) ? $extension : null;
    }

    /**
     * Por qué el contenido no es del formato, o `null` si lo es.
     *
     * @param  string  $extension  `csv`, `json` o `xml`.
     * @param  string  $contenido  Bytes del archivo.
     */
    public static function problema(string $extension, string $contenido): ?string
    {
        if ($contenido === '' || str_contains($contenido, "\0") || ! mb_check_encoding($contenido, 'UTF-8')) {
            return 'El archivo debe ser texto en UTF-8 y no estar vacío.';
        }

        return match ($extension) {
            'json' => self::problemaJson($contenido),
            'xml' => self::problemaXml($contenido),
            'csv' => trim($contenido) === '' ? 'El archivo CSV no tiene filas.' : null,
            default => 'Formato de datos abiertos desconocido.',
        };
    }

    private static function problemaJson(string $contenido): ?string
    {
        json_decode($contenido, true, self::MAXIMO_PROFUNDIDAD_JSON);

        return json_last_error() === JSON_ERROR_NONE ? null : 'El archivo no es un JSON válido.';
    }

    private static function problemaXml(string $contenido): ?string
    {
        if (preg_match('/<!(DOCTYPE|ENTITY)/i', $contenido) === 1) {
            return 'El XML no puede declarar tipo de documento ni entidades.';
        }

        $anterior = libxml_use_internal_errors(true);
        $documento = simplexml_load_string($contenido, options: LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);

        return $documento === false ? 'El archivo no es un XML bien formado.' : null;
    }
}
