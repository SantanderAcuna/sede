<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Le dice a la base de datos quién hace cada cambio del CMS.
 *
 * La bitácora inmutable `cms.auditoria_cambio` la llena un disparador que lee `app.user_id`, `app.ip` y `app.user_agent`
 * de la sesión de base de datos. Si nadie los fija, guarda el usuario como nulo y la auditoría pierde su sentido.
 * Se fijan al empezar la petición y se limpian al terminar, para que una conexión reutilizada no arrastre al usuario anterior.
 */
final class FijarActorDeAuditoria
{
    public function handle(Request $peticion, Closure $siguiente): Response
    {
        $this->fijar((string) $peticion->user()?->getAuthIdentifier(), (string) $peticion->ip(), (string) $peticion->userAgent());

        try {
            return $siguiente($peticion);
        } finally {
            $this->fijar('', '', '');
        }
    }

    private function fijar(string $usuario, string $ip, string $agente): void
    {
        DB::select(
            "SELECT set_config('app.user_id', ?, false), set_config('app.ip', ?, false), set_config('app.user_agent', ?, false)",
            [$usuario, $ip, $agente],
        );
    }
}
