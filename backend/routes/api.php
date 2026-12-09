<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AccesibilidadPublicaController;
use App\Http\Controllers\Api\V1\ArchivoController;
use App\Http\Controllers\Api\V1\AuditoriaController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BannerController;
use App\Http\Controllers\Api\V1\BusquedaController;
use App\Http\Controllers\Api\V1\Cms\CmsAvisoController;
use App\Http\Controllers\Api\V1\Cms\CmsBloqueController;
use App\Http\Controllers\Api\V1\Cms\CmsCatalogoController;
use App\Http\Controllers\Api\V1\Cms\CmsFormularioController;
use App\Http\Controllers\Api\V1\Cms\CmsMedioController;
use App\Http\Controllers\Api\V1\Cms\CmsMenuController;
use App\Http\Controllers\Api\V1\Cms\CmsPaginaController;
use App\Http\Controllers\Api\V1\Cms\CmsPublicoController;
use App\Http\Controllers\Api\V1\Cms\CmsRedireccionController;
use App\Http\Controllers\Api\V1\Cms\CmsRutaPaginaController;
use App\Http\Controllers\Api\V1\Cms\CmsSitioController;
use App\Http\Controllers\Api\V1\Cms\CmsVersionPaginaController;
use App\Http\Controllers\Api\V1\ConsentimientoController;
use App\Http\Controllers\Api\V1\ContactoPublicoController;
use App\Http\Controllers\Api\V1\DependenciaPublicaController;
use App\Http\Controllers\Api\V1\DocumentoTransparenciaPublicoController;
use App\Http\Controllers\Api\V1\EntidadController;
use App\Http\Controllers\Api\V1\FuncionarioPublicoController;
use App\Http\Controllers\Api\V1\HojaVidaPublicaController;
use App\Http\Controllers\Api\V1\IdentidadController;
use App\Http\Controllers\Api\V1\ImagenContenidoController;
use App\Http\Controllers\Api\V1\NoticiaController;
use App\Http\Controllers\Api\V1\PanelAccesibilidadController;
use App\Http\Controllers\Api\V1\PanelBannerController;
use App\Http\Controllers\Api\V1\PanelContactoController;
use App\Http\Controllers\Api\V1\PanelDependenciaController;
use App\Http\Controllers\Api\V1\PanelDocumentoTransparenciaController;
use App\Http\Controllers\Api\V1\PanelEntidadController;
use App\Http\Controllers\Api\V1\PanelEscalaSalarialController;
use App\Http\Controllers\Api\V1\PanelHojaVidaController;
use App\Http\Controllers\Api\V1\PanelImagenFichaController;
use App\Http\Controllers\Api\V1\PanelMenuController;
use App\Http\Controllers\Api\V1\PanelNoticiaController;
use App\Http\Controllers\Api\V1\PanelPoliticaController;
use App\Http\Controllers\Api\V1\PanelReferenciasController;
use App\Http\Controllers\Api\V1\PanelRolController;
use App\Http\Controllers\Api\V1\PanelSedeController;
use App\Http\Controllers\Api\V1\PanelServidorController;
use App\Http\Controllers\Api\V1\PanelTramiteController;
use App\Http\Controllers\Api\V1\PanelUsuarioController;
use App\Http\Controllers\Api\V1\PanelUsuarioSeccionController;
use App\Http\Controllers\Api\V1\PoliticaController;
use App\Http\Controllers\Api\V1\PqrsdController;
use App\Http\Controllers\Api\V1\SedePublicaController;
use App\Http\Controllers\Api\V1\ServidorPublicoController;
use App\Http\Controllers\Api\V1\SitemapController;
use App\Http\Controllers\Api\V1\TramiteController;
use App\Http\Controllers\Api\V1\TransparenciaController;
use App\Http\Middleware\AuditarRechazosDelPanel;
use App\Http\Middleware\FijarActorDeAuditoria;
use App\Http\Middleware\SesionDelPanelVigente;
use App\Http\Middleware\SesionSoloSiYaExiste;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

/*
|--------------------------------------------------------------------------
| API de la sede — versión 1
|--------------------------------------------------------------------------
|
| Ninguna ruta vive aquí sin su operación declarada en `contract/openapi.yaml`:
| el contrato es la fuente de verdad del intercambio HTTP y la prueba de deriva
| comprueba que no sobre ni falte ninguna.
|
| El prefijo `/v1` y el nombre de grupo ya los aplica el arranque de la
| aplicación; aquí sólo se declaran las rutas dentro de la versión.
|
*/

Route::prefix('v1')->name('v1.')->group(function (): void {
    // Las lecturas públicas —entidad, políticas, identidad y trámites— no usan
    // `throttle:api` (60 por minuto) sino `throttle:lecturas-publicas`: el sitio pide
    // dos o tres por cada página que sirve, así que 60 eran 20 a 30 páginas por minuto
    // para todos los que salen por una misma IP. Se quita el general de cada una porque,
    // con dos limitadores, manda el más estricto (ver `config/lecturas.php`).

    // Todo lo público va sin el middleware de «frontend con estado» de Sanctum: el sitio y el panel
    // comparten dominio y, con él, una lectura anónima abría sesión y ponía XSRF-TOKEN y la cookie de
    // sesión antes de que la persona eligiera nada en el banner (AC-26.2). Solo el panel necesita estado.
    Route::withoutMiddleware(EnsureFrontendRequestsAreStateful::class)->group(function (): void {
        // Datos institucionales — pública (sin autenticación)
        Route::get('/entidad', [EntidadController::class, 'mostrar'])
            ->name('entidad.mostrar')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');

        // Fase 1: catálogos públicos que alimentan el sitio (formulario, atención y accesibilidad).
        Route::get('/dependencias', [DependenciaPublicaController::class, 'index'])
            ->name('dependencias.index')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');
        Route::get('/dependencias/{uuid}', [DependenciaPublicaController::class, 'show'])
            ->name('dependencias.show')
            ->whereUuid('uuid')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');
        Route::get('/dependencias/{uuid}/imagen', [DependenciaPublicaController::class, 'imagen'])
            ->name('dependencias.imagen')
            ->whereUuid('uuid')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:imagenes-publicas');
        Route::get('/dependencias/{uuid}/organigrama', [DependenciaPublicaController::class, 'organigrama'])
            ->name('dependencias.organigrama')
            ->whereUuid('uuid')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:imagenes-publicas');
        Route::get('/dependencias/{uuid}/responsable/foto', [DependenciaPublicaController::class, 'responsableFoto'])
            ->name('dependencias.responsable.foto')
            ->whereUuid('uuid')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:imagenes-publicas');
        Route::get('/funcionarios', [FuncionarioPublicoController::class, 'index'])
            ->name('funcionarios.index')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');
        Route::get('/sedes', [SedePublicaController::class, 'index'])
            ->name('sedes.index')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');
        Route::get('/contactos', [ContactoPublicoController::class, 'index'])
            ->name('contactos.index')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');

        // F3: directorio 1.5 y hojas de vida 1.14 (vistas de lista blanca).
        Route::get('/servidores', [ServidorPublicoController::class, 'index'])
            ->name('servidores.index')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');
        Route::get('/servidores/{uuid}', [ServidorPublicoController::class, 'show'])
            ->name('servidores.show')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');
        Route::get('/servidores/{uuid}/foto', [ServidorPublicoController::class, 'foto'])
            ->name('servidores.foto')
            ->whereUuid('uuid')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:imagenes-publicas');
        Route::get('/hojas-vida', [HojaVidaPublicaController::class, 'index'])
            ->name('hojas-vida.index')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');

        // Alias del contrato público `/site/*` del diseño frontend (misma lista blanca).
        Route::get('/site/servidores', [ServidorPublicoController::class, 'index'])
            ->name('site.servidores.index')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');
        Route::get('/site/servidores/{uuid}', [ServidorPublicoController::class, 'show'])
            ->name('site.servidores.show')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');
        Route::get('/site/hojas-vida', [HojaVidaPublicaController::class, 'index'])
            ->name('site.hojas-vida.index')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');

        // Registro del consentimiento de cookies — público (lo llama el navegador del
        // ciudadano) y con límite propio por IP: no guarda nada identificable, pero
        // sigue siendo una escritura abierta a internet.
        Route::post('/consentimientos', [ConsentimientoController::class, 'store'])
            ->name('consentimientos.store')
            ->withoutMiddleware('auth:sanctum')
            ->middleware('throttle:consentimientos');

        // Políticas de la sede — públicas. El texto vive en base de datos y se edita desde el panel.
        Route::get('/politicas', [PoliticaController::class, 'index'])
            ->name('politicas.index')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');
        Route::get('/politicas/{slug}', [PoliticaController::class, 'show'])
            ->name('politicas.show')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');

        // Identidad: top-bar, footer y menú — públicos
        Route::get('/identidad/top-bar', [IdentidadController::class, 'topBar'])
            ->name('identidad.top-bar')
            ->withoutMiddleware('throttle:api')
            ->middleware('throttle:lecturas-publicas');
        Route::get('/identidad/footer', [IdentidadController::class, 'footer'])
            ->name('identidad.footer')
            ->withoutMiddleware('throttle:api')
            ->middleware('throttle:lecturas-publicas');
        Route::get('/identidad/menu', [IdentidadController::class, 'menu'])
            ->name('identidad.menu')
            ->withoutMiddleware('throttle:api')
            ->middleware('throttle:lecturas-publicas');
        Route::get('/identidad/sitemap', [SitemapController::class, 'index'])
            ->name('identidad.sitemap')
            ->withoutMiddleware('throttle:api')
            ->middleware('throttle:lecturas-publicas');

        // Noticias del home (M01-6, RF-01-013): lecturas públicas. La imagen tiene su
        // propio límite: cada visita al home pide seis y no debe gastar el cupo de las
        // lecturas de datos.
        Route::get('/noticias', [NoticiaController::class, 'index'])
            ->name('noticias.index')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');
        Route::get('/noticias/{slug}', [NoticiaController::class, 'show'])
            ->name('noticias.mostrar')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');
        // Carrusel de la portada: solo diapositivas vigentes. Misma política de lectura pública que las noticias.
        Route::get('/banners', [BannerController::class, 'listar'])
            ->name('banners.listar')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');
        Route::get('/banners/{uuid}/imagen', [BannerController::class, 'imagen'])
            ->name('banners.imagen')
            ->whereUuid('uuid')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:imagenes-publicas');

        Route::get('/noticias/{slug}/imagen', [NoticiaController::class, 'imagen'])
            ->name('noticias.imagen')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:imagenes-publicas');

        // Imágenes insertadas en el contenido editado en el panel: públicas, con su propio límite.
        Route::get('/contenido/imagenes/{uuid}', [ImagenContenidoController::class, 'show'])
            ->whereUuid('uuid')
            ->name('contenido.imagenes.ver')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            // Quien edita ve también lo sin publicar: la sesión se carga solo si la petición ya trae su cookie.
            ->middleware(['throttle:imagenes-publicas', SesionSoloSiYaExiste::class]);

        // El catálogo de trámites. Las dos operaciones son públicas —el contrato las
        // declara con `security: []`— y por eso no llevan middleware de sesión.
        Route::get('/tramites', [TramiteController::class, 'listar'])
            ->name('tramites.listar')
            ->withoutMiddleware('throttle:api')
            ->middleware('throttle:lecturas-publicas');
        Route::get('/tramites/{slug}', [TramiteController::class, 'mostrar'])
            ->name('tramites.mostrar')
            ->withoutMiddleware('throttle:api')
            ->middleware('throttle:lecturas-publicas');
        // La valoración de una ficha — escritura pública con su propio límite por IP.
        Route::post('/tramites/{slug}/valoracion', [TramiteController::class, 'valorar'])
            ->name('tramites.valorar')
            ->withoutMiddleware('throttle:api')
            ->middleware('throttle:valoraciones');

        // PQRSD: radicación y seguimiento públicos. La radicación es una escritura abierta a internet
        // (multipart, por los adjuntos) con su propio límite por IP y una trampa contra el correo
        // basura; el seguimiento devuelve sólo estado y fechas y tiene otro límite, para que adivinar
        // códigos sea inútil. Ambas quitan `throttle:api`: con dos limitadores manda el más estricto.
        Route::post('/pqrsd', [PqrsdController::class, 'radicar'])
            ->name('pqrsd.radicar')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:pqrsd-radicacion');
        Route::get('/pqrsd/seguimiento/{codigo}', [PqrsdController::class, 'seguimiento'])
            ->name('pqrsd.seguimiento')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:pqrsd-seguimiento');

        // La búsqueda de la sede (T-22). Las dos operaciones son públicas y comparten un
        // límite por IP: se llaman mientras el ciudadano escribe, así que son las más
        // expuestas a un uso abusivo. Lo escrito no se registra en la aplicación.
        //
        // `throttle:api` (60 por minuto) se quita de estas dos rutas: el grupo `api` lo trae
        // y, sumado al límite propio, dejaba el tope real de la búsqueda en 60 y no en los 120
        // documentados —se midió en staging: 200 hasta la petición 60 y 429 desde la 61—.
        // Con dos limitadores, el más estricto manda y el configurable no sirve de nada.
        Route::get('/busqueda/sugerencias', [BusquedaController::class, 'sugerir'])
            ->name('busqueda.sugerir')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:busqueda');
        Route::get('/buscar', [BusquedaController::class, 'buscar'])
            ->name('busqueda.buscar')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:busqueda');

        // Transparencia: las 10 subsecciones y la búsqueda sobre el contenido ya indexado.
        Route::get('/transparencia/subsecciones', [TransparenciaController::class, 'subsecciones'])
            ->name('transparencia.subsecciones')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');

        Route::get('/transparencia/buscar', [TransparenciaController::class, 'buscar'])
            ->name('transparencia.buscar')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:busqueda');

        // Accesibilidad: estado de cada criterio del Anexo 1 y certificado vigente.
        Route::get('/accesibilidad/evaluacion', [AccesibilidadPublicaController::class, 'evaluacion'])
            ->name('accesibilidad.evaluacion')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');

        // CMS: lectura pública de lo publicado, por clave de sitio (`principal` o el slug de un micrositio).
        Route::get('/cms/medios/{uuid}/variantes/{sufijo}', [CmsPublicoController::class, 'varianteDeMedio'])
            ->name('cms-publico.medio-variante')
            ->whereUuid('uuid')
            ->where('sufijo', '[0-9]{2,5}w')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:imagenes-publicas');
        Route::get('/cms/medios/{uuid}/archivo', [CmsPublicoController::class, 'archivoDeMedio'])
            ->name('cms-publico.medio')
            ->whereUuid('uuid')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:imagenes-publicas');
        Route::get('/cms/{sitio}/paginas/{slug}', [CmsPublicoController::class, 'pagina'])
            ->name('cms-publico.pagina')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');
        Route::get('/cms/{sitio}/mapa', [CmsPublicoController::class, 'mapa'])
            ->name('cms-publico.mapa')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');
        Route::get('/cms/{sitio}/menus/{ubicacion}', [CmsPublicoController::class, 'menu'])
            ->name('cms-publico.menu')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');
        Route::get('/cms/{sitio}/pie', [CmsPublicoController::class, 'pie'])
            ->name('cms-publico.pie')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');
        Route::get('/cms/{sitio}/avisos', [CmsPublicoController::class, 'avisos'])
            ->name('cms-publico.avisos')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');
        Route::get('/cms/{sitio}/redirecciones', [CmsPublicoController::class, 'redireccion'])
            ->name('cms-publico.redireccion')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');

        // Transparencia: documentos publicados de las diez subsecciones y la descarga de su archivo.
        Route::get('/transparencia/documentos', [DocumentoTransparenciaPublicoController::class, 'index'])
            ->name('transparencia.documentos.index')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');

        Route::get('/transparencia/documentos/{slug}', [DocumentoTransparenciaPublicoController::class, 'show'])
            ->name('transparencia.documentos.show')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:lecturas-publicas');

        Route::get('/transparencia/documentos/{slug}/archivo', [DocumentoTransparenciaPublicoController::class, 'archivo'])
            ->name('transparencia.documentos.archivo')
            ->withoutMiddleware(['auth:sanctum', 'throttle:api'])
            ->middleware('throttle:imagenes-publicas');
    });

    // Panel — Auth (requiere autenticación Sanctum)
    Route::prefix('panel')->name('panel.')->group(function (): void {
        Route::post('/login', [AuthController::class, 'login'])
            ->name('login')
            ->middleware('throttle:login');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware(['auth:sanctum', SesionDelPanelVigente::class]);
        Route::get('/perfil', [AuthController::class, 'perfil'])->name('perfil')->middleware(['auth:sanctum', SesionDelPanelVigente::class]);

        // Cada ruta exige el permiso de SU acción (`modulo.accion`): «ver» no da «editar» ni «eliminar».
        // Las Policies de cada modelo lo vuelven a comprobar en el controlador.
        // `SesionDelPanelVigente`: la sesión deja de valer si la cuenta no está activa o su contraseña cambió.
        Route::middleware(['auth:sanctum', SesionDelPanelVigente::class, AuditarRechazosDelPanel::class])->group(function (): void {
            // Auditoría — quién hizo qué (H-07: sin el permiso, cualquier cuenta lo leía).
            Route::get('/auditoria', [AuditoriaController::class, 'index'])
                ->name('auditoria.index')->middleware('can:auditoria.ver');

            // Entidad — datos institucionales.
            Route::patch('/entidad', [EntidadController::class, 'actualizar'])
                ->name('entidad.actualizar')->middleware('can:entidad.editar');
            Route::delete('/entidad', [EntidadController::class, 'retirar'])
                ->name('entidad.retirar')->middleware('can:entidad.editar');

            // Entidades: la raíz y los entes adscritos (jerarquía de dos niveles).
            Route::get('/entidades', [PanelEntidadController::class, 'index'])
                ->name('entidades.index')->middleware('can:entidad.ver');
            Route::post('/entidades', [PanelEntidadController::class, 'store'])
                ->name('entidades.store')->middleware('can:entidad.crear');
            Route::patch('/entidades/{entidad:id}', [PanelEntidadController::class, 'update'])
                ->name('entidades.update')->middleware('can:entidad.editar');
            Route::delete('/entidades/{entidad:id}', [PanelEntidadController::class, 'destroy'])
                ->name('entidades.destroy')->middleware('can:entidad.editar');

            // Servidores públicos y escalas salariales (F3).
            Route::get('/servidores', [PanelServidorController::class, 'index'])
                ->name('servidores.index')->middleware('can:servidores.ver');
            Route::get('/servidores/{persona:uuid}', [PanelServidorController::class, 'show'])
                ->name('servidores.show')->middleware('can:servidores.ver');
            Route::post('/servidores', [PanelServidorController::class, 'store'])
                ->name('servidores.store')->middleware('can:servidores.crear');
            Route::get('/servidores/{persona:uuid}/contrato', [PanelServidorController::class, 'showContrato'])
                ->name('servidores.contrato.show')->middleware('can:servidores.ver');
            Route::patch('/servidores/{persona:uuid}/contrato', [PanelServidorController::class, 'guardarContrato'])
                ->name('servidores.contrato.guardar')->middleware('can:servidores.editar');
            Route::delete('/servidores/{persona:uuid}/contrato', [PanelServidorController::class, 'retirarContrato'])
                ->name('servidores.contrato.retirar')->middleware('can:servidores.eliminar');
            Route::get('/servidores/{persona:uuid}/foto', [PanelImagenFichaController::class, 'verFotoDeServidor'])
                ->name('servidores.foto.ver')->middleware('can:servidores.ver');
            Route::post('/servidores/{persona:uuid}/foto', [PanelImagenFichaController::class, 'guardarDeServidor'])
                ->name('servidores.foto.guardar')->middleware('can:servidores.editar');
            Route::delete('/servidores/{persona:uuid}/foto', [PanelImagenFichaController::class, 'quitarDeServidor'])
                ->name('servidores.foto.quitar')->middleware('can:servidores.editar');
            Route::patch('/servidores/{persona:uuid}', [PanelServidorController::class, 'update'])
                ->name('servidores.update')->middleware('can:servidores.editar');
            Route::delete('/servidores/{persona:uuid}', [PanelServidorController::class, 'destroy'])
                ->name('servidores.destroy')->middleware('can:servidores.eliminar');
            Route::get('/hojas-vida', [PanelHojaVidaController::class, 'index'])
                ->name('hojas-vida.index')->middleware('can:hojasvida.ver');
            Route::get('/hojas-vida/{hojaVida:uuid}', [PanelHojaVidaController::class, 'show'])
                ->name('hojas-vida.show')->middleware('can:hojasvida.ver');
            Route::post('/hojas-vida', [PanelHojaVidaController::class, 'store'])
                ->name('hojas-vida.store')->middleware('can:hojasvida.crear');
            Route::patch('/hojas-vida/{hojaVida:uuid}', [PanelHojaVidaController::class, 'update'])
                ->name('hojas-vida.update')->middleware('can:hojasvida.editar');
            Route::delete('/hojas-vida/{hojaVida:uuid}', [PanelHojaVidaController::class, 'destroy'])
                ->name('hojas-vida.destroy')->middleware('can:hojasvida.eliminar');
            Route::get('/transparencia/documentos', [PanelDocumentoTransparenciaController::class, 'index'])
                ->name('transparencia.documentos.index')->middleware('can:documentos.ver');
            Route::get('/transparencia/documentos/{documento:uuid}', [PanelDocumentoTransparenciaController::class, 'show'])
                ->name('transparencia.documentos.show')->middleware('can:documentos.ver');
            Route::post('/transparencia/documentos', [PanelDocumentoTransparenciaController::class, 'store'])
                ->name('transparencia.documentos.store')->middleware('can:documentos.crear');
            Route::patch('/transparencia/documentos/{documento:uuid}', [PanelDocumentoTransparenciaController::class, 'update'])
                ->name('transparencia.documentos.update')->middleware('can:documentos.editar');
            Route::delete('/transparencia/documentos/{documento:uuid}', [PanelDocumentoTransparenciaController::class, 'destroy'])
                ->name('transparencia.documentos.destroy')->middleware('can:documentos.eliminar');

            // Evaluación de accesibilidad y certificado (F7.8).
            Route::prefix('accesibilidad')->name('accesibilidad.')->middleware(FijarActorDeAuditoria::class)->group(function (): void {
                Route::get('/evaluaciones', [PanelAccesibilidadController::class, 'evaluaciones'])
                    ->name('evaluaciones.index')->middleware('can:accesibilidad.ver');
                Route::post('/evaluaciones', [PanelAccesibilidadController::class, 'evaluar'])
                    ->name('evaluaciones.store')->middleware('can:accesibilidad.crear');
                Route::post('/evaluaciones/{evaluacion:uuid}/retirar', [PanelAccesibilidadController::class, 'retirarEvaluacion'])
                    ->name('evaluaciones.retirar')->middleware('can:accesibilidad.publicar');
                Route::get('/certificados', [PanelAccesibilidadController::class, 'certificados'])
                    ->name('certificados.index')->middleware('can:accesibilidad.ver');
                Route::post('/certificados', [PanelAccesibilidadController::class, 'crearCertificado'])
                    ->name('certificados.store')->middleware('can:accesibilidad.crear');
                Route::patch('/certificados/{certificado:uuid}', [PanelAccesibilidadController::class, 'actualizarCertificado'])
                    ->name('certificados.update')->middleware('can:accesibilidad.editar');
                Route::post('/certificados/{certificado:uuid}/publicar', [PanelAccesibilidadController::class, 'publicarCertificado'])
                    ->name('certificados.publicar')->middleware('can:accesibilidad.publicar');
                Route::post('/certificados/{certificado:uuid}/retirar', [PanelAccesibilidadController::class, 'retirarCertificado'])
                    ->name('certificados.retirar')->middleware('can:accesibilidad.publicar');
            });

            // CMS editorial (F7): sitios, árbol de páginas y rutas. `FijarActorDeAuditoria` alimenta la bitácora inmutable.
            Route::prefix('cms')->name('cms.')->middleware(FijarActorDeAuditoria::class)->group(function (): void {
                Route::get('/catalogos', [CmsCatalogoController::class, 'index'])
                    ->name('catalogos')->middleware('can:paginas.ver');
                Route::get('/sitios', [CmsSitioController::class, 'index'])
                    ->name('sitios.index')->middleware('can:paginas.ver');
                Route::get('/sitios/{sitio:uuid}/paginas', [CmsPaginaController::class, 'index'])
                    ->name('paginas.index')->middleware('can:paginas.ver');
                Route::post('/sitios/{sitio:uuid}/paginas', [CmsPaginaController::class, 'store'])
                    ->name('paginas.store')->middleware('can:paginas.crear');
                Route::get('/paginas/{pagina:uuid}', [CmsPaginaController::class, 'show'])
                    ->name('paginas.show')->middleware('can:paginas.ver');
                Route::patch('/paginas/{pagina:uuid}', [CmsPaginaController::class, 'update'])
                    ->name('paginas.update')->middleware('can:paginas.editar');
                Route::get('/paginas/{pagina:uuid}/versiones', [CmsVersionPaginaController::class, 'index'])
                    ->name('versiones.index')->middleware('can:paginas.ver');
                Route::post('/paginas/{pagina:uuid}/versiones', [CmsVersionPaginaController::class, 'store'])
                    ->name('versiones.store')->middleware('can:paginas.editar');
                Route::get('/versiones/{version:uuid}', [CmsVersionPaginaController::class, 'show'])
                    ->name('versiones.show')->middleware('can:paginas.ver');
                Route::patch('/versiones/{version:uuid}', [CmsVersionPaginaController::class, 'update'])
                    ->name('versiones.update')->middleware('can:paginas.editar');
                Route::post('/versiones/{version:uuid}/transiciones', [CmsVersionPaginaController::class, 'transicionar'])
                    ->name('versiones.transicionar')->middleware('can:paginas.editar');
                Route::get('/catalogos/bloques', [CmsBloqueController::class, 'catalogos'])
                    ->name('catalogos.bloques')->middleware('can:paginas.ver');
                Route::get('/versiones/{version:uuid}/bloques', [CmsBloqueController::class, 'index'])
                    ->name('bloques.index')->middleware('can:paginas.ver');
                Route::post('/versiones/{version:uuid}/bloques', [CmsBloqueController::class, 'store'])
                    ->name('bloques.store')->middleware('can:paginas.editar');
                Route::put('/versiones/{version:uuid}/bloques/orden', [CmsBloqueController::class, 'ordenar'])
                    ->name('bloques.ordenar')->middleware('can:paginas.editar');
                Route::patch('/bloques/{bloque:uuid}', [CmsBloqueController::class, 'update'])
                    ->name('bloques.update')->middleware('can:paginas.editar');
                Route::delete('/bloques/{bloque:uuid}', [CmsBloqueController::class, 'destroy'])
                    ->name('bloques.destroy')->middleware('can:paginas.editar');
                Route::get('/sitios/{sitio:uuid}/formularios', [CmsFormularioController::class, 'index'])
                    ->name('formularios.index')->middleware('can:formularios.ver');
                Route::post('/sitios/{sitio:uuid}/formularios', [CmsFormularioController::class, 'store'])
                    ->name('formularios.store')->middleware('can:formularios.crear');
                Route::get('/formularios/{formulario:uuid}', [CmsFormularioController::class, 'show'])
                    ->name('formularios.show')->middleware('can:formularios.ver');
                Route::patch('/formularios/{formulario:uuid}', [CmsFormularioController::class, 'update'])
                    ->name('formularios.update')->middleware('can:formularios.editar');
                Route::post('/formularios/{formulario:uuid}/campos', [CmsFormularioController::class, 'storeCampo'])
                    ->name('formularios.campos.store')->middleware('can:formularios.editar');
                Route::put('/formularios/{formulario:uuid}/campos/orden', [CmsFormularioController::class, 'ordenarCampos'])
                    ->name('formularios.campos.orden')->middleware('can:formularios.editar');
                Route::patch('/formularios/{formulario:uuid}/campos/{campo}', [CmsFormularioController::class, 'updateCampo'])
                    ->whereNumber('campo')->scopeBindings()->name('formularios.campos.update')->middleware('can:formularios.editar');
                Route::delete('/formularios/{formulario:uuid}/campos/{campo}', [CmsFormularioController::class, 'destroyCampo'])
                    ->whereNumber('campo')->scopeBindings()->name('formularios.campos.destroy')->middleware('can:formularios.editar');
                Route::get('/sitios/{sitio:uuid}/redirecciones', [CmsRedireccionController::class, 'index'])
                    ->name('redirecciones.index')->middleware('can:redirecciones.ver');
                Route::post('/sitios/{sitio:uuid}/redirecciones', [CmsRedireccionController::class, 'store'])
                    ->name('redirecciones.store')->middleware('can:redirecciones.crear');
                Route::get('/redirecciones/{redireccion:uuid}', [CmsRedireccionController::class, 'show'])
                    ->name('redirecciones.show')->middleware('can:redirecciones.ver');
                Route::patch('/redirecciones/{redireccion:uuid}', [CmsRedireccionController::class, 'update'])
                    ->name('redirecciones.update')->middleware('can:redirecciones.editar');
                Route::delete('/redirecciones/{redireccion:uuid}', [CmsRedireccionController::class, 'destroy'])
                    ->name('redirecciones.destroy')->middleware('can:redirecciones.eliminar');
                Route::get('/sitios/{sitio:uuid}/avisos', [CmsAvisoController::class, 'index'])
                    ->name('avisos.index')->middleware('can:avisos.ver');
                Route::post('/sitios/{sitio:uuid}/avisos', [CmsAvisoController::class, 'store'])
                    ->name('avisos.store')->middleware('can:avisos.crear');
                Route::get('/avisos/{aviso:uuid}', [CmsAvisoController::class, 'show'])
                    ->name('avisos.show')->middleware('can:avisos.ver');
                Route::patch('/avisos/{aviso:uuid}', [CmsAvisoController::class, 'update'])
                    ->name('avisos.update')->middleware('can:avisos.editar');
                Route::post('/avisos/{aviso:uuid}/retirar', [CmsAvisoController::class, 'retirar'])
                    ->name('avisos.retirar')->middleware('can:avisos.publicar');
                Route::post('/avisos/{aviso:uuid}/reactivar', [CmsAvisoController::class, 'reactivar'])
                    ->name('avisos.reactivar')->middleware('can:avisos.publicar');
                Route::get('/sitios/{sitio:uuid}/menus', [CmsMenuController::class, 'index'])
                    ->name('menus.index')->middleware('can:menus.ver');
                Route::post('/sitios/{sitio:uuid}/menus', [CmsMenuController::class, 'store'])
                    ->name('menus.store')->middleware('can:menus.crear');
                Route::get('/menus/{menu:uuid}', [CmsMenuController::class, 'show'])
                    ->name('menus.show')->middleware('can:menus.ver');
                Route::patch('/menus/{menu:uuid}', [CmsMenuController::class, 'update'])
                    ->name('menus.update')->middleware('can:menus.editar');
                Route::post('/menus/{menu:uuid}/items', [CmsMenuController::class, 'storeItem'])
                    ->name('menus.items.store')->middleware('can:menus.crear');
                Route::patch('/menu-items/{item:uuid}', [CmsMenuController::class, 'updateItem'])
                    ->name('menus.items.update')->middleware('can:menus.editar');
                Route::delete('/menu-items/{item:uuid}', [CmsMenuController::class, 'destroyItem'])
                    ->name('menus.items.destroy')->middleware('can:menus.eliminar');
                Route::get('/sitios/{sitio:uuid}/medios', [CmsMedioController::class, 'index'])
                    ->name('medios.index')->middleware('can:archivos.ver');
                Route::post('/sitios/{sitio:uuid}/medios', [CmsMedioController::class, 'store'])
                    ->name('medios.store')->middleware('can:archivos.crear');
                Route::get('/medios/{medio:uuid}', [CmsMedioController::class, 'show'])
                    ->name('medios.show')->middleware('can:archivos.ver');
                Route::patch('/medios/{medio:uuid}', [CmsMedioController::class, 'update'])
                    ->name('medios.update')->middleware('can:archivos.editar');
                Route::post('/medios/{medio:uuid}/retirar', [CmsMedioController::class, 'retirar'])
                    ->name('medios.retirar')->middleware('can:archivos.eliminar');
                Route::post('/medios/{medio:uuid}/reactivar', [CmsMedioController::class, 'reactivar'])
                    ->name('medios.reactivar')->middleware('can:archivos.eliminar');
                Route::post('/paginas/{pagina:uuid}/rutas', [CmsRutaPaginaController::class, 'store'])
                    ->name('rutas.store')->middleware('can:paginas.editar');
                Route::patch('/rutas/{ruta:uuid}', [CmsRutaPaginaController::class, 'update'])
                    ->name('rutas.update')->middleware('can:paginas.editar');
                Route::delete('/rutas/{ruta:uuid}', [CmsRutaPaginaController::class, 'destroy'])
                    ->name('rutas.destroy')->middleware('can:paginas.editar');
            });
            Route::get('/escalas', [PanelEscalaSalarialController::class, 'index'])
                ->name('escalas.index')->middleware('can:escalas.ver');
            Route::get('/escalas/{escala:id}', [PanelEscalaSalarialController::class, 'show'])
                ->name('escalas.show')->middleware('can:escalas.ver');
            Route::post('/escalas', [PanelEscalaSalarialController::class, 'store'])
                ->name('escalas.store')->middleware('can:escalas.crear');
            Route::patch('/escalas/{escala:id}', [PanelEscalaSalarialController::class, 'update'])
                ->name('escalas.update')->middleware('can:escalas.editar');
            Route::delete('/escalas/{escala:id}', [PanelEscalaSalarialController::class, 'destroy'])
                ->name('escalas.destroy')->middleware('can:escalas.eliminar');

            // Menús del sitio (F2): el menú del panel sigue en código.
            Route::get('/menus', [PanelMenuController::class, 'index'])
                ->name('menus.index')->middleware('can:menus.ver');
            Route::post('/menus', [PanelMenuController::class, 'store'])
                ->name('menus.store')->middleware('can:menus.crear');
            Route::patch('/menus/{menu:id}', [PanelMenuController::class, 'update'])
                ->name('menus.update')->middleware('can:menus.editar');
            Route::delete('/menus/{menu:id}', [PanelMenuController::class, 'destroy'])
                ->name('menus.destroy')->middleware('can:menus.eliminar');

            // Referencias para los selectores de los formularios (solo sesión del panel).
            Route::get('/catalogos/referencias', [PanelReferenciasController::class, 'index'])
                ->name('catalogos.referencias');

            // Catálogos de la Fase 1 — dependencias, contactos y sedes.
            Route::get('/catalogos/dependencias', [PanelDependenciaController::class, 'index'])
                ->name('catalogos.dependencias.index')->middleware('can:dependencias.ver');
            Route::get('/catalogos/dependencias/{dependencia}', [PanelDependenciaController::class, 'show'])
                ->name('catalogos.dependencias.show')->middleware('can:dependencias.ver');
            Route::post('/catalogos/dependencias', [PanelDependenciaController::class, 'store'])
                ->name('catalogos.dependencias.store')->middleware('can:dependencias.crear');
            Route::patch('/catalogos/dependencias/{dependencia}', [PanelDependenciaController::class, 'update'])
                ->name('catalogos.dependencias.update')->middleware('can:dependencias.editar');
            Route::delete('/catalogos/dependencias/{dependencia}', [PanelDependenciaController::class, 'destroy'])
                ->name('catalogos.dependencias.destroy')->middleware('can:dependencias.eliminar');
            Route::post('/catalogos/dependencias/{dependencia}/media/{campo}', [PanelImagenFichaController::class, 'guardarDeDependencia'])
                ->name('catalogos.dependencias.media.guardar')->middleware('can:dependencias.editar')
                ->where('campo', 'imagen|organigrama|responsable-foto');
            Route::delete('/catalogos/dependencias/{dependencia}/media/{campo}', [PanelImagenFichaController::class, 'quitarDeDependencia'])
                ->name('catalogos.dependencias.media.quitar')->middleware('can:dependencias.editar')
                ->where('campo', 'imagen|organigrama|responsable-foto');

            Route::get('/catalogos/contactos', [PanelContactoController::class, 'index'])
                ->name('catalogos.contactos.index')->middleware('can:contactos.ver');
            Route::post('/catalogos/contactos', [PanelContactoController::class, 'store'])
                ->name('catalogos.contactos.store')->middleware('can:contactos.crear');
            Route::patch('/catalogos/contactos/{contacto}', [PanelContactoController::class, 'update'])
                ->name('catalogos.contactos.update')->middleware('can:contactos.editar');
            Route::delete('/catalogos/contactos/{contacto}', [PanelContactoController::class, 'destroy'])
                ->name('catalogos.contactos.destroy')->middleware('can:contactos.eliminar');

            Route::get('/catalogos/sedes', [PanelSedeController::class, 'index'])
                ->name('catalogos.sedes.index')->middleware('can:sedes.ver');
            Route::post('/catalogos/sedes', [PanelSedeController::class, 'store'])
                ->name('catalogos.sedes.store')->middleware('can:sedes.crear');
            Route::patch('/catalogos/sedes/{sede}', [PanelSedeController::class, 'update'])
                ->name('catalogos.sedes.update')->middleware('can:sedes.editar');
            Route::delete('/catalogos/sedes/{sede}', [PanelSedeController::class, 'destroy'])
                ->name('catalogos.sedes.destroy')->middleware('can:sedes.eliminar');

            // Políticas — edición del texto.
            Route::get('/politicas', [PanelPoliticaController::class, 'index'])
                ->name('politicas.index')->middleware('can:politicas.ver');
            Route::post('/politicas', [PanelPoliticaController::class, 'store'])
                ->name('politicas.store')->middleware('can:politicas.crear');
            Route::patch('/politicas/{slug}', [PanelPoliticaController::class, 'update'])
                ->name('politicas.update')->middleware('can:politicas.editar');
            Route::delete('/politicas/{slug}', [PanelPoliticaController::class, 'destroy'])
                ->name('politicas.destroy')->middleware('can:politicas.eliminar');

            // Trámites — alta, edición, eliminación y publicación.
            Route::get('/tramites', [PanelTramiteController::class, 'index'])
                ->name('panel.tramites.index')->middleware('can:tramites.ver');
            Route::post('/tramites', [PanelTramiteController::class, 'store'])
                ->name('panel.tramites.store')->middleware('can:tramites.crear');
            Route::get('/tramites/{uuid}', [PanelTramiteController::class, 'show'])
                ->name('panel.tramites.show')->middleware('can:tramites.ver');
            Route::patch('/tramites/{uuid}', [PanelTramiteController::class, 'update'])
                ->name('panel.tramites.update')->middleware('can:tramites.editar');
            Route::delete('/tramites/{uuid}', [PanelTramiteController::class, 'destroy'])
                ->name('panel.tramites.destroy')->middleware('can:tramites.eliminar');
            // Las dependencias responsables, para el selector del formulario de trámites.
            Route::get('/dependencias', [PanelTramiteController::class, 'dependencias'])
                ->name('panel.tramites.dependencias')->middleware('can:tramites.ver');

            // Carrusel de la portada (banners).
            Route::get('/banners', [PanelBannerController::class, 'index'])
                ->name('panel.banners.index')->middleware('can:banners.ver');
            Route::post('/banners', [PanelBannerController::class, 'store'])
                ->name('panel.banners.store')->middleware('can:banners.crear');
            Route::put('/banners/orden', [PanelBannerController::class, 'ordenar'])
                ->name('panel.banners.orden')->middleware('can:banners.editar');
            Route::get('/banners/{uuid}', [PanelBannerController::class, 'show'])
                ->name('panel.banners.show')->middleware('can:banners.ver');
            Route::patch('/banners/{uuid}', [PanelBannerController::class, 'update'])
                ->name('panel.banners.update')->middleware('can:banners.editar');
            Route::delete('/banners/{uuid}', [PanelBannerController::class, 'destroy'])
                ->name('panel.banners.destroy')->middleware('can:banners.eliminar');
            Route::post('/banners/{uuid}/imagen', [PanelBannerController::class, 'subirImagen'])
                ->name('panel.banners.imagen.subir')->middleware('can:banners.editar');
            Route::get('/banners/{uuid}/imagen', [PanelBannerController::class, 'imagen'])
                ->name('panel.banners.imagen')->middleware('can:banners.ver');

            // Usuarios, roles y permisos. Las reglas contra la escalada de privilegios viven en los servicios.
            Route::get('/usuarios', [PanelUsuarioController::class, 'index'])
                ->name('panel.usuarios.index')->middleware('can:usuarios.ver');
            Route::post('/usuarios', [PanelUsuarioController::class, 'store'])
                ->name('panel.usuarios.store')->middleware('can:usuarios.crear');
            Route::get('/usuarios/{uuid}', [PanelUsuarioController::class, 'show'])
                ->name('panel.usuarios.show')->middleware('can:usuarios.ver');
            Route::patch('/usuarios/{uuid}', [PanelUsuarioController::class, 'update'])
                ->name('panel.usuarios.update')->middleware('can:usuarios.editar');
            Route::get('/usuarios/{uuid}/secciones-editoriales', [PanelUsuarioSeccionController::class, 'index'])
                ->name('panel.usuarios.secciones.index')->middleware('can:usuarios.ver');
            Route::post('/usuarios/{uuid}/secciones-editoriales', [PanelUsuarioSeccionController::class, 'store'])
                ->name('panel.usuarios.secciones.store')->middleware('can:usuarios.editar');
            Route::delete('/usuarios/{uuid}/secciones-editoriales/{permiso}', [PanelUsuarioSeccionController::class, 'destroy'])->whereNumber('permiso')
                ->name('panel.usuarios.secciones.destroy')->middleware('can:usuarios.editar');
            Route::get('/roles-editoriales', [PanelUsuarioSeccionController::class, 'roles'])
                ->name('panel.roles-editoriales.index')->middleware('can:usuarios.ver');
            Route::get('/permisos', [PanelRolController::class, 'permisos'])
                ->name('panel.permisos.index')->middleware('can:roles.ver');
            Route::get('/roles', [PanelRolController::class, 'index'])
                ->name('panel.roles.index')->middleware('can:roles.ver');
            Route::post('/roles', [PanelRolController::class, 'store'])
                ->name('panel.roles.store')->middleware('can:roles.crear');
            Route::get('/roles/{id}', [PanelRolController::class, 'show'])->whereNumber('id')
                ->name('panel.roles.show')->middleware('can:roles.ver');
            Route::patch('/roles/{id}', [PanelRolController::class, 'update'])->whereNumber('id')
                ->name('panel.roles.update')->middleware('can:roles.editar');
            Route::delete('/roles/{id}', [PanelRolController::class, 'destroy'])->whereNumber('id')
                ->name('panel.roles.destroy')->middleware('can:roles.eliminar');

            // Noticias — alta, edición, eliminación y publicación.
            Route::get('/noticias', [PanelNoticiaController::class, 'index'])
                ->name('noticias.index')->middleware('can:noticias.ver');
            Route::post('/noticias', [PanelNoticiaController::class, 'store'])
                ->name('noticias.store')->middleware('can:noticias.crear');
            Route::get('/noticias/{uuid}', [PanelNoticiaController::class, 'show'])
                ->name('noticias.show')->middleware('can:noticias.ver');
            Route::patch('/noticias/{uuid}', [PanelNoticiaController::class, 'update'])
                ->name('noticias.update')->middleware('can:noticias.editar');
            Route::delete('/noticias/{uuid}', [PanelNoticiaController::class, 'destroy'])
                ->name('noticias.destroy')->middleware('can:noticias.eliminar');
            Route::get('/noticias/{uuid}/imagen', [PanelNoticiaController::class, 'imagen'])
                ->name('noticias.imagen.ver')->middleware('can:noticias.ver');
            Route::post('/noticias/{uuid}/imagen', [PanelNoticiaController::class, 'subirImagen'])
                ->name('noticias.imagen')->middleware('can:noticias.editar');

            // Imágenes del editor (noticias, políticas o entidad: la petición valida que quien sube
            // pueda editar el contenido al que va la imagen).
            Route::post('/contenido/imagenes', [ImagenContenidoController::class, 'store'])
                ->name('contenido.imagenes.store');

            // Archivos — gestión de archivos subidos.
            Route::get('/entidad/{modelUuid}/archivos', [ArchivoController::class, 'index'])
                ->name('archivos.index')->middleware('can:archivos.ver');
            Route::post('/entidad/{modelUuid}/archivos', [ArchivoController::class, 'store'])
                ->name('archivos.store')->middleware('can:archivos.crear');
            Route::get('/archivos/{uuid}', [ArchivoController::class, 'show'])->whereUuid('uuid')
                ->name('archivos.show')->middleware('can:archivos.ver');
            Route::delete('/archivos/{uuid}', [ArchivoController::class, 'destroy'])->whereUuid('uuid')
                ->name('archivos.destroy')->middleware('can:archivos.eliminar');
        });
    });
});
