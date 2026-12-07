<?php

declare(strict_types=1);

namespace App\Services\Cms\Bloques;

use App\Contracts\Cms\SubtipoDeBloque;
use Illuminate\Validation\ValidationException;

/**
 * Base de los subtipos: sin hijos por defecto y con las comprobaciones que varios comparten.
 *
 * Un subtipo con elementos hijos (galería, acordeón) sobrescribe los tres métodos de hijos.
 */
abstract class SubtipoBase implements SubtipoDeBloque
{
    /** Esquemas que puede tener un destino escrito a mano: nunca `javascript:` ni `data:`. */
    private const PATRON_DESTINO_SEGURO = '#^(https?://|mailto:|tel:|/(?!/))#i';

    /**
     * {@inheritDoc}
     */
    public function tablaDeHijos(): ?string
    {
        return null;
    }

    /**
     * {@inheritDoc}
     */
    public function columnaDeHijos(): ?string
    {
        return null;
    }

    /**
     * {@inheritDoc}
     */
    public function hijos(array $contenido, ResolvedorDeReferencias $referencias): array
    {
        return [];
    }

    /**
     * Rechaza un destino que no sea http, https, mailto, tel o una ruta del propio sitio.
     *
     * @param  string|null  $destino  Dirección escrita por quien edita.
     * @param  string  $campo  Campo del contenido, para el mensaje de error.
     *
     * @throws ValidationException
     */
    protected function exigirDestinoSeguro(?string $destino, string $campo): void
    {
        if ($destino !== null && preg_match(self::PATRON_DESTINO_SEGURO, $destino) !== 1) {
            throw ValidationException::withMessages([
                "contenido.{$campo}" => ['Usa una dirección http, https, mailto, tel o una ruta del sitio que empiece por «/».'],
            ]);
        }
    }

    /**
     * El valor como texto, o `null` si falta o está en blanco.
     *
     * @param  array<string, mixed>  $contenido
     */
    protected function texto(array $contenido, string $campo): ?string
    {
        $valor = $contenido[$campo] ?? null;

        return is_string($valor) && trim($valor) !== '' ? $valor : null;
    }

    /**
     * El valor como booleano, con un valor por omisión si falta.
     *
     * @param  array<string, mixed>  $contenido
     */
    protected function booleano(array $contenido, string $campo, bool $porOmision): bool
    {
        $valor = $contenido[$campo] ?? null;

        return is_bool($valor) ? $valor : $porOmision;
    }

    /**
     * El valor como entero, con un valor por omisión si falta.
     *
     * @param  array<string, mixed>  $contenido
     */
    protected function entero(array $contenido, string $campo, int $porOmision): int
    {
        $valor = $contenido[$campo] ?? null;

        return is_int($valor) ? $valor : $porOmision;
    }

    /**
     * @param  array<string, mixed>  $contenido
     * @return list<array<string, mixed>>
     */
    protected function elementos(array $contenido, string $campo): array
    {
        $valor = $contenido[$campo] ?? [];
        $elementos = [];
        foreach (is_array($valor) ? $valor : [] as $elemento) {
            if (is_array($elemento)) {
                /** @var array<string, mixed> $elemento */
                $elementos[] = $elemento;
            }
        }

        return $elementos;
    }
}
