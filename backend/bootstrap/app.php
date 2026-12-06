<?php

declare(strict_types=1);

use App\Http\Middleware\CabecerasDeSeguridad;
use App\Support\Api\ApiResponse;
use App\Support\Api\UuidMalFormado;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Las sondas viven fuera de la API versionada y sin el grupo de
            // middleware de la API: no son parte del contrato público.
            Route::group([], base_path('routes/salud.php'));
            // La descarga de las políticas (T-20), también sin sesión ni cookies.
            Route::group([], base_path('routes/descargas.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Las cabeceras de seguridad se añaden a todas las respuestas —también a
        // las sondas— porque un `nosniff` que sólo proteja unas rutas deja el
        // resto a merced del navegador, y el coste de la cabecera de más es cero.
        $middleware->append(CabecerasDeSeguridad::class);

        // El limitador `api` se registra en `AppServiceProvider`, pero Laravel 11+
        // no lo aplica al grupo de la API por su cuenta: sin esta llamada el
        // limitador existiría y no limitaría nada.
        $middleware->throttleApi();

        // Habilita Sanctum para autenticación con cookie en SPAs (panel Vue).
        //
        // IMPORTANTE: Esta llamada registra EnsureFrontendRequestsAreStateful, que
        // añade los middlewares de sesión (EncryptCookies, AddQueuedCookiesToResponse,
        // StartSession) SOLO cuando la petición viene de un origen en SANCTUM_STATEFUL_DOMAINS.
        // Para peticioneses que NO son stateful, esos middlewares NO se aplican.
        //
        // NO se añade `prepend` al grupo `api` con esos middlewares porque causaría
        // que StartSession se ejecutara DOS VECES para peticiones stateful (una
        // por el prepend y otra por el EnsureFrontendRequestsAreStateful), lo cual
        // provoca que se creen dos sesiones en la BD por request, una con auth y
        // otra sin, y el navegador recibe la cookie de la sesión incorrecta.
        //
        // Para los tests, el helper `actingAs` configura la sesión manualmente
        // y los endpoints protegidos con auth:sanctum siguen funcionando.
        $middleware->statefulApi();

        // Un invitado en una ruta protegida no se redirige a ninguna parte: la API
        // responde 401 con su sobre (ver `AuthenticationException` más abajo). Sin
        // esto, `auth:sanctum` pide `route('login')` para una petición que no declara
        // `Accept: application/json` —un `curl` sin cabeceras, una sonda, un HEAD—, la
        // aplicación no tiene esa ruta y la respuesta era un 500 en vez de un 401.
        $middleware->redirectGuestsTo(static fn (): ?string => null);

        // Middleware aliases para Spatie Permission. Permite usar 'role:admin',
        // 'permission:users.create' y 'role_or_permission:admin|users.create' en
        // las definiciones de rutas.
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // El contrato declara el error como una respuesta con la misma forma que
        // las buenas —`{success, message, data, errors}`—, no como el cuerpo
        // suelto que Laravel devuelve por defecto. Se traduce en un solo sitio
        // para que cualquier operación futura herede la forma y no haya dos
        // maneras de responder mal según quién escriba el controlador.
        //
        // La guarda `api/*` es deliberada: fuera de la API la aplicación no
        // responde JSON —las sondas de salud incluidas—, y devolver un sobre aquí
        // convertiría un error de una página en algo que su cliente no sabe leer.
        //
        // Las dos primeras devuelven el mismo texto a propósito: distinguir «no
        // existe» de «no está publicado» revelaría qué trámites tiene la Entidad
        // sin publicar.
        $exceptions->render(function (ModelNotFoundException $excepcion, Request $peticion): ?JsonResponse {
            return $peticion->is('api/*') ? ApiResponse::notFound('El recurso no fue encontrado.') : null;
        });

        $exceptions->render(function (NotFoundHttpException $excepcion, Request $peticion): ?JsonResponse {
            return $peticion->is('api/*') ? ApiResponse::notFound('El recurso no fue encontrado.') : null;
        });

        $exceptions->render(function (ValidationException $excepcion, Request $peticion): ?JsonResponse {
            return $peticion->is('api/*')
                ? ApiResponse::validationError($excepcion->errors())
                : null;
        });

        // Los tres estados que la guía pide y que faltaban: autenticación,
        // autorización y límite de peticiones. Sin ellos, un `401`, un `403` o un
        // `429` salían con el cuerpo por defecto de Laravel y el cliente tenía que
        // adivinar el sobre según el código, que es justo lo que el contrato evita.
        $exceptions->render(function (AuthenticationException $excepcion, Request $peticion): ?JsonResponse {
            return $peticion->is('api/*') ? ApiResponse::unauthorized() : null;
        });

        $exceptions->render(function (AuthorizationException $excepcion, Request $peticion): ?JsonResponse {
            return $peticion->is('api/*') ? ApiResponse::forbidden() : null;
        });

        $exceptions->render(function (TooManyRequestsHttpException $excepcion, Request $peticion): ?JsonResponse {
            if (! $peticion->is('api/*')) {
                return null;
            }

            // Las cabeceras traen `Retry-After`, y el contrato las expone en CORS
            // justamente para que el cliente sepa cuándo volver. Un render propio
            // las perdería: Laravel no las copia de la excepción a la respuesta
            // que devuelve el callback.
            return ApiResponse::tooManyRequests()->withHeaders($excepcion->getHeaders());
        });

        // La base corta lo que se atasca (0D, D7): una consulta que pasa del límite (57014) o un
        // bloqueo que no se suelta (55P03). Es saturación pasajera, no un defecto del código: 503 con
        // `Retry-After` en lugar de un 500 que además llenaría el registro de falsos errores. Se REPORTA
        // igual (la excepción sigue en el registro: es la señal de que el límite se está tocando). Cualquier
        // otro error de base devuelve `null` y sigue su camino: no se enmascaran los defectos reales.
        $exceptions->render(function (QueryException $excepcion, Request $peticion): ?JsonResponse {
            if (! $peticion->is('api/*')) {
                return null;
            }

            // Un identificador de la dirección que no es un uuid (`/paginas/undefined`) es un error de quien llama: 404, como
            // cualquier recurso que no existe, y sin registrarlo como error del servidor.
            if (UuidMalFormado::es($excepcion)) {
                return ApiResponse::notFound('El recurso no fue encontrado.');
            }

            return in_array($excepcion->errorInfo[0] ?? null, ['57014', '55P03'], true)
                ? ApiResponse::serviceUnavailable()
                : null;
        });

        $exceptions->dontReportWhen(
            fn (\Throwable $excepcion): bool => $excepcion instanceof QueryException
                && request()->is('api/*')
                && UuidMalFormado::es($excepcion),
        );
    })->create();
