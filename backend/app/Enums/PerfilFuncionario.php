<?php

declare(strict_types=1);

namespace App\Enums;

use Illuminate\Support\Str;

/**
 * El perfil público de un funcionario: la clase de cargo con la que la ciudadanía lo busca.
 *
 * No se guarda: se deduce del texto del cargo con una sola regla, que usan el directorio público, el
 * panel y las pruebas, para que nadie clasifique a un mismo cargo de dos maneras. Un cargo que no es
 * de Alcalde, Secretario ni de dirección es `FUNCIONARIO`. Un cargo vacío también.
 */
enum PerfilFuncionario: string
{
    case ALCALDE = 'alcalde';
    case SECRETARIO = 'secretario';
    case DIRECTIVO = 'directivo';
    case FUNCIONARIO = 'funcionario';

    /**
     * Cargos que se consideran directivos: dirigen una unidad o la asesoran al más alto nivel.
     * Se comparan como palabra completa, sin tildes ni mayúsculas.
     */
    private const DIRECTIVOS = [
        'director', 'directora', 'gerente', 'jefe', 'jefa', 'subsecretario', 'subsecretaria',
        'alto consejero', 'alta consejera', 'consejero', 'consejera', 'asesor', 'asesora',
    ];

    /**
     * Deduce el perfil a partir del cargo publicado.
     *
     * @param  string|null  $cargo  Cargo tal como se publica («Secretario», «Directora de Contratación»);
     *                              null o vacío da `FUNCIONARIO`.
     * @return self Perfil que le corresponde; un nombre de entidad («Alcaldía Distrital») no es Alcalde.
     */
    public static function desdeCargo(?string $cargo): self
    {
        $texto = Str::lower(Str::ascii(trim((string) $cargo)));

        if (preg_match('/^(alcalde|alcaldesa)\b/', $texto) === 1) {
            return self::ALCALDE;
        }

        if (preg_match('/^secretari[oa]\b/', $texto) === 1) {
            return self::SECRETARIO;
        }

        foreach (self::DIRECTIVOS as $directivo) {
            if (preg_match('/^'.preg_quote($directivo, '/').'\b/', $texto) === 1) {
                return self::DIRECTIVO;
            }
        }

        return self::FUNCIONARIO;
    }

    /**
     * Texto con que se nombra el perfil ante la ciudadanía.
     *
     * @return string Rótulo corto en singular, para una etiqueta o un filtro.
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::ALCALDE => 'Alcalde',
            self::SECRETARIO => 'Secretario',
            self::DIRECTIVO => 'Directivo',
            self::FUNCIONARIO => 'Funcionario',
        };
    }

    /**
     * Los valores aceptados, en el orden de declaración, para validaciones y contratos.
     *
     * @return list<string>
     */
    public static function valores(): array
    {
        return array_map(static fn (self $caso): string => $caso->value, self::cases());
    }
}
