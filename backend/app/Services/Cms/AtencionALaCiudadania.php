<?php

declare(strict_types=1);

namespace App\Services\Cms;

/**
 * El contenido con el que nace la página de canales de atención en el CMS (F7.8).
 *
 * Son los textos que el sitio publicaba desde su código, con dos cambios: los datos de la entidad van como variables, para
 * que salgan de la misma fuente que el pie y no haya copias, y los servicios en línea ya no figuran como «en preparación»,
 * porque los tres funcionan. Los enlaces a rutas del sitio van en bloques `enlace`: el saneado del texto rico descarta los
 * `href` relativos.
 */
final class AtencionALaCiudadania
{
    private const INTRODUCCION = <<<'HTML'
    <p>Estos son los canales por los que la <strong>{entidad.nombre}</strong> atiende a la ciudadanía. Son los mismos datos que publica el pie de página de este sitio.</p>
    <p>Consulte también el directorio de dependencias y la lista completa de sedes:</p>
    HTML;

    private const SEDE_PRINCIPAL = '<h2>Sede principal</h2>';

    private const FILAS_DE_LA_SEDE = [
        ['Dirección', '{entidad.direccion}'],
        ['Código postal', '{entidad.codigo_postal}'],
        ['Horario de atención', '{entidad.horario}'],
    ];

    private const CANALES = '<h2>Teléfonos y correos electrónicos</h2>';

    private const SERVICIOS = <<<'HTML'
    <h2>Servicios en línea</h2>
    <p>Estos servicios se prestan en esta Sede Electrónica:</p>
    HTML;

    private const BARRERAS = <<<'HTML'
    <p>Si un servicio en línea no responde, la Entidad le atiende por los teléfonos y correos de arriba.</p>
    <h2>Barreras de accesibilidad</h2>
    <p>Si encuentra una barrera que le impida usar este sitio, puede reportarla por los mismos canales. El compromiso y el procedimiento están en la declaración de accesibilidad.</p>
    HTML;

    /**
     * @return list<array{tipo: string, contenido: array<string, mixed>}> Los bloques de la página, en orden de lectura.
     */
    public static function bloques(): array
    {
        return [
            ['tipo' => 'texto_rico', 'contenido' => ['html' => self::INTRODUCCION]],
            self::enlace('Directorio de dependencias', '/dependencias'),
            self::enlace('Lista completa de sedes', '/sedes'),
            ['tipo' => 'texto_rico', 'contenido' => ['html' => self::SEDE_PRINCIPAL]],
            ['tipo' => 'tabla', 'contenido' => ['leyenda' => 'Datos de la sede principal', 'columnas' => ['Dato', 'Valor'], 'filas' => self::FILAS_DE_LA_SEDE, 'encabezado_de_fila' => true, 'ordenable' => false]],
            ['tipo' => 'texto_rico', 'contenido' => ['html' => self::CANALES]],
            ['tipo' => 'contactos_entidad', 'contenido' => []],
            ['tipo' => 'texto_rico', 'contenido' => ['html' => self::SERVICIOS]],
            self::enlace('Trámites y servicios', '/tramites', 'Catálogo de trámites, otros procedimientos y consultas de la Entidad, con buscador y filtros.'),
            self::enlace('PQRSD', '/pqrsd', 'Tipos de solicitud y formulario para presentar una petición, queja, reclamo, sugerencia, denuncia o felicitación.'),
            self::enlace('Seguimiento de una solicitud', '/seguimiento', 'Consulta del estado de una solicitud con el código de seguimiento que se entrega al radicarla.'),
            ['tipo' => 'texto_rico', 'contenido' => ['html' => self::BARRERAS]],
            self::enlace('Declaración de accesibilidad', '/accesibilidad'),
            self::enlace('Volver a la portada', '/'),
        ];
    }

    /**
     * Un enlace a una ruta del sitio.
     *
     * @param  string  $etiqueta  Texto visible del enlace, que es también su nombre accesible.
     * @param  string  $ruta  Ruta del sitio, relativa al dominio.
     * @param  string|null  $descripcion  Frase que se lee bajo el enlace; sin ella, el enlace va solo.
     * @return array{tipo: string, contenido: array<string, mixed>}
     */
    private static function enlace(string $etiqueta, string $ruta, ?string $descripcion = null): array
    {
        return ['tipo' => 'enlace', 'contenido' => ['tipo_enlace' => 'interno', 'etiqueta' => $etiqueta, 'url' => $ruta, 'descripcion' => $descripcion]];
    }
}
