<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * La clase de unidad que es una dependencia dentro de la estructura de la Alcaldía.
 *
 * Es el vocabulario del organigrama oficial (santamarta.gov.co/organigrama) y de las tablas que
 * lo acompañan («Secretarías», «Institutos», «Descentralizados», «Jefaturas», «Subsecretaría»).
 * Vive en un enum y no en una tabla porque cambia con un acto de reestructuración, no con la
 * edición diaria; y el texto visible sale de aquí para que el sitio, el panel y el organigrama no
 * discrepen en cómo llaman a cada cosa.
 *
 * Un `sector` no tiene responsable ni página propia en el portal oficial: agrupa las secretarías
 * del «Nivel de Coordinación».
 */
enum TipoDependencia: string
{
    case DESPACHO = 'despacho';
    case CONSEJO = 'consejo';
    case SECTOR = 'sector';
    case SECRETARIA = 'secretaria';
    case SUBSECRETARIA = 'subsecretaria';
    case DIRECCION = 'direccion';
    case OFICINA = 'oficina';
    case GERENCIA = 'gerencia';
    case CONSEJERIA = 'consejeria';
    case UNIDAD = 'unidad';
    case INSTITUTO = 'instituto';
    case DESCENTRALIZADO = 'descentralizado';

    /**
     * Texto con que se nombra esta clase de unidad ante la ciudadanía.
     *
     * @return string Rótulo corto y en singular, listo para una etiqueta o un filtro.
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::DESPACHO => 'Despacho',
            self::CONSEJO => 'Consejo',
            self::SECTOR => 'Sector',
            self::SECRETARIA => 'Secretaría',
            self::SUBSECRETARIA => 'Subsecretaría',
            self::DIRECCION => 'Dirección',
            self::OFICINA => 'Oficina',
            self::GERENCIA => 'Gerencia',
            self::CONSEJERIA => 'Alta Consejería',
            self::UNIDAD => 'Unidad administrativa especial',
            self::INSTITUTO => 'Instituto',
            self::DESCENTRALIZADO => 'Entidad descentralizada',
        };
    }

    /**
     * Los valores aceptados, en el orden en que se declaran, para validaciones y contratos.
     *
     * @return list<string>
     */
    public static function valores(): array
    {
        return array_map(static fn (self $caso): string => $caso->value, self::cases());
    }
}
