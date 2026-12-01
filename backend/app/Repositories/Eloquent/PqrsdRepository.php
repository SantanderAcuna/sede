<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\PqrsdRepositoryInterface;
use App\Enums\EstadoPqrsd;
use App\Models\Dependencia;
use App\Models\PqrsdAcuseRecibo;
use App\Models\PqrsdAnexo;
use App\Models\PqrsdEvento;
use App\Models\PqrsdSolicitud;
use Illuminate\Support\Facades\DB;

/**
 * Persistencia de las solicitudes ciudadanas en el esquema `pqrsd`.
 */
final class PqrsdRepository implements PqrsdRepositoryInterface
{
    public function reservarConsecutivo(int $anio): int
    {
        // Un solo enunciado atómico: inserta el primero del año o suma uno, y devuelve el valor.
        // La fila queda bloqueada hasta cerrar la transacción, lo que serializa a quienes radican a la vez.
        $fila = DB::selectOne(<<<'SQL'
            INSERT INTO pqrsd.radicado_contador (anio, ultimo) VALUES (?, 1)
            ON CONFLICT (anio) DO UPDATE SET ultimo = pqrsd.radicado_contador.ultimo + 1, updated_at = now()
            RETURNING ultimo
        SQL, [$anio]);

        return (int) $fila->ultimo;
    }

    public function crear(array $atributos): PqrsdSolicitud
    {
        return PqrsdSolicitud::query()->create($atributos);
    }

    public function registrarEvento(PqrsdSolicitud $solicitud, EstadoPqrsd $estado): void
    {
        PqrsdEvento::query()->create(['solicitud_id' => $solicitud->id, 'estado' => $estado]);
    }

    public function registrarAnexo(PqrsdSolicitud $solicitud, string $nombreOriginal, string $ruta, string $mime, int $tamanoBytes): void
    {
        PqrsdAnexo::query()->create([
            'solicitud_id' => $solicitud->id,
            'nombre_original' => $nombreOriginal,
            'ruta' => $ruta,
            'mime' => $mime,
            'tamano_bytes' => $tamanoBytes,
        ]);
    }

    public function registrarAcuse(PqrsdSolicitud $solicitud, bool $porCorreo): void
    {
        PqrsdAcuseRecibo::query()->updateOrCreate(
            ['solicitud_id' => $solicitud->id],
            ['emitido_en' => now(), 'enviado_por_correo' => $porCorreo],
        );
    }

    public function buscarPorCodigo(string $codigo): ?PqrsdSolicitud
    {
        return PqrsdSolicitud::query()
            ->with(['eventos', 'acuse'])
            ->where('codigo_seguimiento', $codigo)
            ->first();
    }

    public function buscarIdDeDependencia(string $nombre): ?int
    {
        $id = Dependencia::query()
            ->whereNull('retirado_en')
            ->where('nombre', $nombre)
            ->value('id');

        return $id === null ? null : (int) $id;
    }
}
