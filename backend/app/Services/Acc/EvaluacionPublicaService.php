<?php

declare(strict_types=1);

namespace App\Services\Acc;

use App\Contracts\Repositories\Acc\EvaluacionPublicaRepositoryInterface;
use App\Contracts\Services\Acc\EvaluacionPublicaServiceInterface;
use stdClass;

/**
 * Arma la respuesta pública de la evaluación de accesibilidad.
 *
 * Decide el estado de cada criterio y resume cuántos cumplen; no inventa nada: un criterio sin evaluación es `sin_evaluar`.
 */
final class EvaluacionPublicaService implements EvaluacionPublicaServiceInterface
{
    private const CUMPLE = 'cumple';

    private const NO_CUMPLE = 'no_cumple';

    private const SIN_EVALUAR = 'sin_evaluar';

    private const RUTA_DE_DOCUMENTOS = '/api/v1/transparencia/documentos/%s/archivo';

    public function __construct(private readonly EvaluacionPublicaRepositoryInterface $repositorio) {}

    /**
     * {@inheritDoc}
     */
    public function resumen(): array
    {
        $criterios = array_map($this->criterio(...), $this->repositorio->criterios());
        $estados = array_count_values(array_column($criterios, 'estado'));
        $fechas = array_filter(array_column($criterios, 'evaluado_en'), static fn (?string $fecha): bool => $fecha !== null);
        $certificado = $this->repositorio->certificadoVigente();

        return [
            'resumen' => [
                'total' => count($criterios),
                'evaluados' => count($criterios) - ($estados[self::SIN_EVALUAR] ?? 0),
                'cumplen' => $estados[self::CUMPLE] ?? 0,
                'no_cumplen' => $estados[self::NO_CUMPLE] ?? 0,
                'ultima_evaluacion' => $fechas === [] ? null : max($fechas),
            ],
            'criterios' => $criterios,
            'certificado' => $certificado === null ? null : $this->certificado($certificado),
        ];
    }

    /**
     * El certificado tal como lo lee la vista, con el porcentaje como número: PDO entrega los `numeric` como texto.
     *
     * @return array<string, mixed>
     */
    private function certificado(stdClass $fila): array
    {
        $datos = (array) $fila;
        $datos['porcentaje_cumplimiento'] = $fila->porcentaje_cumplimiento === null ? null : (float) $fila->porcentaje_cumplimiento;

        return $datos;
    }

    /**
     * @return array<string, mixed>
     */
    private function criterio(stdClass $fila): array
    {
        return [
            'codigo' => $fila->codigo,
            'nombre' => $fila->nombre,
            'es_obligatorio' => (bool) $fila->es_obligatorio,
            'referencia_wcag' => $fila->referencia_wcag,
            'fila_ita' => $fila->fila_ita === null ? null : (int) $fila->fila_ita,
            'estado' => $this->estado($fila->cumple),
            'nivel_conformidad' => $fila->nivel_conformidad,
            'evaluado_en' => $fila->evaluado_en,
            'url_evaluada' => $fila->url_evaluada,
            'herramienta' => $fila->herramienta,
            'evidencia' => $this->evidencia($fila),
        ];
    }

    /**
     * El documento que respalda la evaluación con una dirección que funciona: la descarga del archivo propio o la dirección externa.
     *
     * @return array{titulo: string, url: string}|null
     */
    private function evidencia(stdClass $fila): ?array
    {
        if ($fila->evidencia_slug === null) {
            return null;
        }
        $url = $fila->evidencia_archivo_uuid !== null ? sprintf(self::RUTA_DE_DOCUMENTOS, $fila->evidencia_slug) : $fila->evidencia_url_externa;

        return $url === null ? null : ['titulo' => (string) $fila->evidencia_titulo, 'url' => (string) $url];
    }

    private function estado(?bool $cumple): string
    {
        if ($cumple === null) {
            return self::SIN_EVALUAR;
        }

        return $cumple ? self::CUMPLE : self::NO_CUMPLE;
    }
}
