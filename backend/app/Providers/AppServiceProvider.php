<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\Repositories\Acc\AccesibilidadRepositoryInterface;
use App\Contracts\Repositories\Acc\EvaluacionPublicaRepositoryInterface;
use App\Contracts\Repositories\AuthRepositoryInterface;
use App\Contracts\Repositories\BusquedaRepositoryInterface;
use App\Contracts\Repositories\CatalogoAdminRepositoryInterface;
use App\Contracts\Repositories\CatalogoPublicoRepositoryInterface;
use App\Contracts\Repositories\Cms\AvisoRepositoryInterface;
use App\Contracts\Repositories\Cms\BloqueRepositoryInterface;
use App\Contracts\Repositories\Cms\FormularioRepositoryInterface;
use App\Contracts\Repositories\Cms\LecturaPublicaRepositoryInterface;
use App\Contracts\Repositories\Cms\MedioRepositoryInterface;
use App\Contracts\Repositories\Cms\MenuCmsRepositoryInterface;
use App\Contracts\Repositories\Cms\PaginaRepositoryInterface;
use App\Contracts\Repositories\Cms\PermisoSeccionRepositoryInterface;
use App\Contracts\Repositories\Cms\RedireccionRepositoryInterface;
use App\Contracts\Repositories\Cms\ReferenciasDeBloqueRepositoryInterface;
use App\Contracts\Repositories\Cms\RutaPaginaRepositoryInterface;
use App\Contracts\Repositories\Cms\SitioRepositoryInterface;
use App\Contracts\Repositories\Cms\VersionPaginaRepositoryInterface;
use App\Contracts\Repositories\DocumentoTransparenciaRepositoryInterface;
use App\Contracts\Repositories\EntidadRepositoryInterface;
use App\Contracts\Repositories\MenuRepositoryInterface;
use App\Contracts\Repositories\NoticiaRepositoryInterface;
use App\Contracts\Repositories\PqrsdRepositoryInterface;
use App\Contracts\Repositories\TramitePanelRepositoryInterface;
use App\Contracts\Repositories\TramiteRepositoryInterface;
use App\Contracts\Repositories\TransparenciaRepositoryInterface;
use App\Contracts\Services\Acc\AccesibilidadServiceInterface;
use App\Contracts\Services\Acc\EvaluacionPublicaServiceInterface;
use App\Contracts\Services\AuthServiceInterface;
use App\Contracts\Services\BannerServiceInterface;
use App\Contracts\Services\BusquedaServiceInterface;
use App\Contracts\Services\CatalogoAdminServiceInterface;
use App\Contracts\Services\CatalogoPublicoServiceInterface;
use App\Contracts\Services\Cms\AvisoServiceInterface;
use App\Contracts\Services\Cms\BloqueServiceInterface;
use App\Contracts\Services\Cms\FormularioServiceInterface;
use App\Contracts\Services\Cms\GeneradorDeVariantesInterface;
use App\Contracts\Services\Cms\LecturaPublicaServiceInterface;
use App\Contracts\Services\Cms\MedioServiceInterface;
use App\Contracts\Services\Cms\MenuCmsServiceInterface;
use App\Contracts\Services\Cms\PaginaServiceInterface;
use App\Contracts\Services\Cms\RedireccionServiceInterface;
use App\Contracts\Services\Cms\RutaPaginaServiceInterface;
use App\Contracts\Services\Cms\SeccionEditorialServiceInterface;
use App\Contracts\Services\Cms\SitioServiceInterface;
use App\Contracts\Services\Cms\VersionPaginaServiceInterface;
use App\Contracts\Services\DocumentoTransparenciaServiceInterface;
use App\Contracts\Services\EntidadServiceInterface;
use App\Contracts\Services\FilesMediaServiceInterface;
use App\Contracts\Services\IdentidadServiceInterface;
use App\Contracts\Services\ImagenContenidoServiceInterface;
use App\Contracts\Services\NoticiaServiceInterface;
use App\Contracts\Services\PanelDocumentoTransparenciaServiceInterface;
use App\Contracts\Services\PqrsdServiceInterface;
use App\Contracts\Services\RolPanelServiceInterface;
use App\Contracts\Services\TramitePanelServiceInterface;
use App\Contracts\Services\TramiteServiceInterface;
use App\Contracts\Services\TransparenciaServiceInterface;
use App\Contracts\Services\UsuarioPanelServiceInterface;
use App\Models\AuditLog;
use App\Models\Banner;
use App\Models\Consentimiento;
use App\Models\Contacto;
use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\FileMedia;
use App\Models\Menu;
use App\Models\Noticia;
use App\Models\Politica;
use App\Models\Sede;
use App\Models\Tramite;
use App\Models\TramiteCategoria;
use App\Models\TramiteValoracion;
use App\Models\User;
use App\Policies\ArchivoPolicy;
use App\Policies\AuditoriaPolicy;
use App\Policies\BannerPolicy;
use App\Policies\ConsentimientoPolicy;
use App\Policies\ContactoPolicy;
use App\Policies\DependenciaPolicy;
use App\Policies\EntidadPolicy;
use App\Policies\MenuPolicy;
use App\Policies\NoticiaPolicy;
use App\Policies\PoliticaPolicy;
use App\Policies\RolPolicy;
use App\Policies\SedePolicy;
use App\Policies\TemaTramitePolicy;
use App\Policies\TramitePolicy;
use App\Policies\UsuarioPolicy;
use App\Policies\ValoracionPolicy;
use App\Repositories\Eloquent\Acc\AccesibilidadRepository;
use App\Repositories\Eloquent\Acc\EvaluacionPublicaRepository;
use App\Repositories\Eloquent\AuthRepository;
use App\Repositories\Eloquent\BusquedaRepository;
use App\Repositories\Eloquent\CatalogoAdminRepository;
use App\Repositories\Eloquent\CatalogoPublicoRepository;
use App\Repositories\Eloquent\Cms\AvisoRepository;
use App\Repositories\Eloquent\Cms\BloqueRepository;
use App\Repositories\Eloquent\Cms\FormularioRepository;
use App\Repositories\Eloquent\Cms\LecturaPublicaRepository;
use App\Repositories\Eloquent\Cms\MedioRepository;
use App\Repositories\Eloquent\Cms\MenuCmsRepository;
use App\Repositories\Eloquent\Cms\PaginaRepository;
use App\Repositories\Eloquent\Cms\PermisoSeccionRepository;
use App\Repositories\Eloquent\Cms\RedireccionRepository;
use App\Repositories\Eloquent\Cms\ReferenciasDeBloqueRepository;
use App\Repositories\Eloquent\Cms\RutaPaginaRepository;
use App\Repositories\Eloquent\Cms\SitioRepository;
use App\Repositories\Eloquent\Cms\VersionPaginaRepository;
use App\Repositories\Eloquent\DocumentoTransparenciaRepository;
use App\Repositories\Eloquent\EntidadRepository;
use App\Repositories\Eloquent\MenuRepository;
use App\Repositories\Eloquent\NoticiaRepository;
use App\Repositories\Eloquent\PqrsdRepository;
use App\Repositories\Eloquent\TramitePanelRepository;
use App\Repositories\Eloquent\TramiteRepository;
use App\Repositories\Eloquent\TransparenciaRepository;
use App\Services\Acc\AccesibilidadService;
use App\Services\Acc\EvaluacionPublicaService;
use App\Services\AuthService;
use App\Services\BannerService;
use App\Services\BusquedaService;
use App\Services\CatalogoAdminService;
use App\Services\CatalogoPublicoService;
use App\Services\Cms\AvisoService;
use App\Services\Cms\BloqueService;
use App\Services\Cms\FormularioService;
use App\Services\Cms\GeneradorDeVariantes;
use App\Services\Cms\LecturaPublicaService;
use App\Services\Cms\MedioService;
use App\Services\Cms\MenuCmsService;
use App\Services\Cms\PaginaService;
use App\Services\Cms\RedireccionService;
use App\Services\Cms\RutaPaginaService;
use App\Services\Cms\SeccionEditorialService;
use App\Services\Cms\SitioService;
use App\Services\Cms\VersionPaginaService;
use App\Services\DocumentoTransparenciaService;
use App\Services\EntidadService;
use App\Services\FilesMediaService;
use App\Services\IdentidadService;
use App\Services\ImagenContenidoService;
use App\Services\Monitoreo\LectorRedis;
use App\Services\Monitoreo\LectorRedisReal;
use App\Services\NoticiaService;
use App\Services\PanelDocumentoTransparenciaService;
use App\Services\PqrsdService;
use App\Services\RolPanelService;
use App\Services\TramitePanelService;
use App\Services\TramiteService;
use App\Services\TransparenciaService;
use App\Services\UsuarioPanelService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /** Radicaciones de PQRSD por minuto y por IP cuando la configuración no trae un valor válido. */
    private const PQRSD_RADICACIONES_POR_MINUTO = 5;

    /** Consultas de seguimiento por minuto y por IP cuando la configuración no trae un valor válido. */
    private const PQRSD_CONSULTAS_POR_MINUTO = 20;

    /**
     * Registra las implementaciones de las interfaces del proyecto.
     *
     * Se atan con `bind` y no con `singleton`: ni el servicio ni el repositorio
     * guardan estado entre peticiones, así que compartir la instancia sólo
     * serviría para que un dato de una petición sobreviviera a la siguiente. Lo
     * que sí importa es que el controlador pida la interfaz y no la clase
     * concreta: es lo que permite sustituirla en una prueba sin tocar la base.
     */
    public function register(): void
    {
        $this->app->bind(LectorRedis::class, LectorRedisReal::class);
        $this->app->bind(TramiteRepositoryInterface::class, TramiteRepository::class);
        $this->app->bind(TramiteServiceInterface::class, TramiteService::class);

        // Noticias del home (M01-6)
        $this->app->bind(NoticiaRepositoryInterface::class, NoticiaRepository::class);
        $this->app->bind(NoticiaServiceInterface::class, NoticiaService::class);
        $this->app->bind(BannerServiceInterface::class, BannerService::class);

        // PQRSD público: radicación y seguimiento
        $this->app->bind(PqrsdRepositoryInterface::class, PqrsdRepository::class);
        $this->app->bind(PqrsdServiceInterface::class, PqrsdService::class);

        // Trámites en el panel
        $this->app->bind(TramitePanelRepositoryInterface::class, TramitePanelRepository::class);
        $this->app->bind(TramitePanelServiceInterface::class, TramitePanelService::class);
        $this->app->bind(UsuarioPanelServiceInterface::class, UsuarioPanelService::class);
        $this->app->bind(RolPanelServiceInterface::class, RolPanelService::class);

        // Entidad: datos institucionales para cabecera y pie de página
        $this->app->bind(EntidadRepositoryInterface::class, EntidadRepository::class);
        $this->app->bind(CatalogoPublicoRepositoryInterface::class, CatalogoPublicoRepository::class);
        $this->app->bind(CatalogoAdminRepositoryInterface::class, CatalogoAdminRepository::class);
        $this->app->bind(CatalogoPublicoServiceInterface::class, CatalogoPublicoService::class);
        $this->app->bind(CatalogoAdminServiceInterface::class, CatalogoAdminService::class);
        $this->app->bind(EntidadServiceInterface::class, EntidadService::class);

        // Identidad: top-bar, footer y menú
        $this->app->bind(MenuRepositoryInterface::class, MenuRepository::class);
        $this->app->bind(IdentidadServiceInterface::class, IdentidadService::class);

        // Auth: login, logout y perfil
        $this->app->bind(AuthRepositoryInterface::class, AuthRepository::class);
        $this->app->bind(AuthServiceInterface::class, AuthService::class);

        // Búsqueda de la sede (T-22)
        $this->app->bind(BusquedaRepositoryInterface::class, BusquedaRepository::class);
        $this->app->bind(BusquedaServiceInterface::class, BusquedaService::class);

        // Transparencia: subsecciones y búsqueda sobre el contenido indexado
        $this->app->bind(TransparenciaRepositoryInterface::class, TransparenciaRepository::class);
        $this->app->bind(TransparenciaServiceInterface::class, TransparenciaService::class);

        // CMS editorial (F7): sitios, páginas y rutas
        $this->app->bind(SitioRepositoryInterface::class, SitioRepository::class);
        $this->app->bind(SitioServiceInterface::class, SitioService::class);
        $this->app->bind(PaginaRepositoryInterface::class, PaginaRepository::class);
        $this->app->bind(PaginaServiceInterface::class, PaginaService::class);
        $this->app->bind(RutaPaginaRepositoryInterface::class, RutaPaginaRepository::class);
        $this->app->bind(RutaPaginaServiceInterface::class, RutaPaginaService::class);
        $this->app->bind(VersionPaginaRepositoryInterface::class, VersionPaginaRepository::class);
        $this->app->bind(VersionPaginaServiceInterface::class, VersionPaginaService::class);
        $this->app->bind(BloqueRepositoryInterface::class, BloqueRepository::class);
        $this->app->bind(ReferenciasDeBloqueRepositoryInterface::class, ReferenciasDeBloqueRepository::class);
        $this->app->bind(BloqueServiceInterface::class, BloqueService::class);
        $this->app->bind(PermisoSeccionRepositoryInterface::class, PermisoSeccionRepository::class);
        $this->app->bind(SeccionEditorialServiceInterface::class, SeccionEditorialService::class);
        $this->app->bind(FormularioRepositoryInterface::class, FormularioRepository::class);
        $this->app->bind(FormularioServiceInterface::class, FormularioService::class);
        $this->app->bind(RedireccionRepositoryInterface::class, RedireccionRepository::class);
        $this->app->bind(RedireccionServiceInterface::class, RedireccionService::class);
        $this->app->bind(AvisoRepositoryInterface::class, AvisoRepository::class);
        $this->app->bind(AvisoServiceInterface::class, AvisoService::class);
        $this->app->bind(MenuCmsRepositoryInterface::class, MenuCmsRepository::class);
        $this->app->bind(MenuCmsServiceInterface::class, MenuCmsService::class);
        $this->app->bind(MedioRepositoryInterface::class, MedioRepository::class);
        $this->app->bind(MedioServiceInterface::class, MedioService::class);
        $this->app->bind(GeneradorDeVariantesInterface::class, GeneradorDeVariantes::class);
        $this->app->bind(LecturaPublicaRepositoryInterface::class, LecturaPublicaRepository::class);
        $this->app->bind(EvaluacionPublicaRepositoryInterface::class, EvaluacionPublicaRepository::class);
        $this->app->bind(AccesibilidadRepositoryInterface::class, AccesibilidadRepository::class);
        $this->app->bind(AccesibilidadServiceInterface::class, AccesibilidadService::class);
        $this->app->bind(EvaluacionPublicaServiceInterface::class, EvaluacionPublicaService::class);
        $this->app->bind(LecturaPublicaServiceInterface::class, LecturaPublicaService::class);

        // Documentos de transparencia: lectura pública y gestión desde el panel
        $this->app->bind(DocumentoTransparenciaRepositoryInterface::class, DocumentoTransparenciaRepository::class);
        $this->app->bind(DocumentoTransparenciaServiceInterface::class, DocumentoTransparenciaService::class);
        $this->app->bind(PanelDocumentoTransparenciaServiceInterface::class, PanelDocumentoTransparenciaService::class);

        // FilesMedia: archivos subidos
        $this->app->bind(FilesMediaServiceInterface::class, FilesMediaService::class);
        $this->app->bind(ImagenContenidoServiceInterface::class, ImagenContenidoService::class);

        // La ingesta y su fuente. La interfaz de la fuente es lo que permite probar
        // la ingesta entera —incluido su comportamiento de reanudación— sin salir a
        // la red: la fuente del Estado limita la tasa y una prueba que dependiera
        // de ella fallaría los días que la fuente decide no contestar.
    }

    /**
     * Arranca los servicios transversales: sobre plano, autorización y límites.
     */
    public function boot(): void
    {
        // El sobre plano es global, no del controlador. Sin esto, cualquier
        // `JsonResource` que se devuelva sin pasar por `ApiResponse` sale con el
        // envoltorio `{"data": …}` de Laravel y aparecen dos formas de respuesta
        // según quién escriba la línea; con esto, `data` es siempre el objeto que
        // el contrato declara.
        JsonResource::withoutWrapping();

        // El super-admin no pasa por las comprobaciones de permisos. El `null` del
        // caso contrario no es un descuido: devolver `false` aquí negaría el
        // permiso antes de que la Policy o el `Gate` pudieran concederlo, y un
        // `Gate::before` que deniega no se puede revertir después.
        Gate::before(function (User $usuario, string $habilidad) {
            return $usuario->hasRole('super-admin') ? true : null;
        });

        // Registro explícito de policies. Laravel 13 puede auto-descubrir policies que
        // sigan la convención de nombres (App\Models\X → App\Policies\XPolicy), pero
        // el registro explícito es más legible y no depende de la convención.
        Gate::policy(Entidad::class, EntidadPolicy::class);
        Gate::policy(Noticia::class, NoticiaPolicy::class);
        Gate::policy(Banner::class, BannerPolicy::class);
        Gate::policy(Tramite::class, TramitePolicy::class);
        Gate::policy(FileMedia::class, ArchivoPolicy::class);
        Gate::policy(Politica::class, PoliticaPolicy::class);
        Gate::policy(Dependencia::class, DependenciaPolicy::class);
        Gate::policy(Contacto::class, ContactoPolicy::class);
        Gate::policy(Sede::class, SedePolicy::class);
        Gate::policy(TramiteCategoria::class, TemaTramitePolicy::class);
        Gate::policy(Menu::class, MenuPolicy::class);
        Gate::policy(TramiteValoracion::class, ValoracionPolicy::class);
        Gate::policy(Consentimiento::class, ConsentimientoPolicy::class);
        Gate::policy(AuditLog::class, AuditoriaPolicy::class);
        Gate::policy(User::class, UsuarioPolicy::class);
        Gate::policy(Role::class, RolPolicy::class);

        // El acceso se limita por correo y por IP a la vez: el primer límite frena
        // el ataque contra una cuenta concreta —cinco intentos— y el segundo frena
        // el barrido de muchas cuentas desde una misma máquina, que el primero no
        // vería porque cada correo es distinto.
        RateLimiter::for('login', function (Request $peticion) {
            return [
                // Tres intentos por minuto por cuenta: suficientemente generoso para
                // el usuario que yerra una letra, suficientemente estricto para
                // desalentar ataques de fuerza bruta distribuidos.
                Limit::perMinute(3)->by($peticion->input('email')),
                // Veinte por minuto por IP: frena el barrido masivo de cuentas.
                Limit::perMinute(20)->by($peticion->ip()),
            ];
        });

        // El registro de consentimientos lo llama cada navegador una o dos veces al año
        // (y de nuevo si cambia de decisión). Treinta por minuto y por IP deja de sobra
        // a una oficina entera que comparte salida y frena el relleno de la tabla.
        RateLimiter::for('consentimientos', function (Request $peticion) {
            return Limit::perMinute(30)->by($peticion->ip());
        });

        // La valoración de una ficha es una escritura pública (el ciudadano califica su experiencia):
        // cupo propio y ajustado por IP. El valor se lee dentro del cierre para que una prueba lo
        // cambie con `config([...])` sin reiniciar la aplicación.
        RateLimiter::for('valoraciones', function (Request $peticion) {
            return Limit::perMinute((int) config('valoraciones.limite_por_minuto'))
                ->by('valoraciones|'.$peticion->ip());
        });

        // La radicación de PQRSD es una escritura abierta a internet que además envía correo: cupo
        // ajustado por IP. El seguimiento tiene el suyo, separado, para que consultar no gaste el
        // cupo de radicar. Los valores se leen dentro del cierre para que una prueba los cambie; uno
        // vacío o en cero vuelve al de omisión, porque `perMinute(0)` cerraría el endpoint.
        RateLimiter::for('pqrsd-radicacion', function (Request $peticion) {
            return Limit::perMinute(self::limitePositivo(config('pqrsd.radicacion_por_minuto'), self::PQRSD_RADICACIONES_POR_MINUTO))
                ->by('pqrsd-radicacion|'.$peticion->ip());
        });
        RateLimiter::for('pqrsd-seguimiento', function (Request $peticion) {
            return Limit::perMinute(self::limitePositivo(config('pqrsd.seguimiento_por_minuto'), self::PQRSD_CONSULTAS_POR_MINUTO))
                ->by('pqrsd-seguimiento|'.$peticion->ip());
        });

        // La búsqueda se llama mientras el ciudadano escribe (una petición por cada
        // pausa), así que su límite es más holgado que el de las escrituras. El valor
        // se lee dentro del cierre y no al registrarlo: así una prueba puede bajarlo
        // con `config([...])` sin reiniciar la aplicación. Se cuenta por IP —la real
        // del cliente, que nginx restituye desde Cloudflare— y compartido por las dos
        // operaciones: el cupo de quien escribe es uno, no uno por endpoint.
        RateLimiter::for('busqueda', function (Request $peticion) {
            return Limit::perMinute((int) config('busqueda.limite_por_minuto'))
                ->by('busqueda|'.$peticion->ip());
        });

        // Las lecturas públicas las pide el sitio al servir cada página (dos o tres por
        // página), en nombre del visitante y con su IP. Comparten un cupo propio, más
        // holgado que el general, y el valor se lee dentro del cierre por la misma razón
        // que en la búsqueda: una prueba lo cambia con `config([...])`.
        RateLimiter::for('lecturas-publicas', function (Request $peticion) {
            return Limit::perMinute((int) config('lecturas.limite_por_minuto'))
                ->by('lecturas|'.$peticion->ip());
        });

        // Las imágenes de las noticias: cada visita al home pide seis (y las repite
        // sólo si el navegador no las guardó: llevan ETag y `max-age`). Con su propio
        // contador no gastan el de las lecturas de datos.
        RateLimiter::for('imagenes-publicas', function (Request $peticion) {
            return Limit::perMinute((int) config('lecturas.imagenes_por_minuto'))
                ->by('imagenes|'.$peticion->ip());
        });

        // El resto de la API —el panel— cabe en sesenta peticiones por minuto. Se cuenta por
        // usuario cuando hay sesión y por IP cuando no, para que un cliente
        // autenticado no consuma el cupo de la oficina entera que comparte salida.
        RateLimiter::for('api', function (Request $peticion) {
            return Limit::perMinute(60)->by($peticion->user()?->id ?: $peticion->ip());
        });
    }

    /**
     * Un límite de peticiones utilizable a partir de un valor de configuración.
     *
     * @param  mixed  $valor  Valor leído de la configuración; puede llegar vacío o en cero desde el entorno.
     * @param  int  $porOmision  Límite que se usa cuando el valor no es un entero positivo.
     * @return int Peticiones por minuto, siempre mayor que cero.
     */
    private static function limitePositivo(mixed $valor, int $porOmision): int
    {
        $limite = is_numeric($valor) ? (int) $valor : 0;

        return $limite > 0 ? $limite : $porOmision;
    }
}
