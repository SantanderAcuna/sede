<?php

declare(strict_types=1);

namespace App\Support\Acceso;

/**
 * Las frases con que la auditoría se lee en el panel. Una sola fuente: el servidor las entrega con cada
 * registro (`descripcion`, `recurso_nombre`) y el panel solo las muestra.
 *
 * Toda acción que el código registra debe estar aquí; una prueba rastrea el código y falla si falta alguna.
 * Una acción que no esté (por ejemplo, de una versión anterior) se muestra tal cual, marcada como sin
 * descripción, en vez de ocultarla o inventarle un significado.
 */
final class TextosDeAuditoria
{
    /** @var array<string, string> */
    public const ACCIONES = [
        // Sesión y permisos
        'login' => 'Inició sesión',
        'login_failed' => 'Intento fallido de inicio de sesión',
        'logout' => 'Cerró sesión',
        'role_attached' => 'Asignó un rol a una cuenta',
        'role_detached' => 'Quitó un rol a una cuenta',
        'permission_attached' => 'Asignó permisos',
        'permission_detached' => 'Quitó permisos',
        // Usuarios y roles
        'usuario_creado' => 'Creó una cuenta de usuario',
        'usuario_actualizado' => 'Cambió los datos de una cuenta de usuario',
        'usuario_estado_cambiado' => 'Activó o desactivó una cuenta de usuario',
        'rol_creado' => 'Creó un rol',
        'rol_actualizado' => 'Cambió un rol y sus permisos',
        'rol_eliminado' => 'Eliminó un rol',
        // Carrusel
        'banner_creado' => 'Creó una diapositiva del carrusel',
        'banner_actualizado' => 'Cambió una diapositiva del carrusel',
        'banner_imagen_cambiada' => 'Cambió la imagen de una diapositiva',
        'banner_eliminado' => 'Eliminó una diapositiva del carrusel',
        'banners_reordenados' => 'Cambió el orden del carrusel',
        // Fichas de dependencias y servidores
        'imagen_cambiada' => 'Cambió una imagen de una dependencia o de un servidor',
        'imagen_quitada' => 'Quitó una imagen de una dependencia o de un servidor',
        // Noticias
        'noticia_creada' => 'Creó una noticia',
        'noticia_actualizada' => 'Cambió una noticia',
        'noticia_imagen_cambiada' => 'Cambió la imagen de una noticia',
        'noticia_eliminada' => 'Eliminó una noticia',
        // Políticas
        'politica_creada' => 'Creó una política',
        'politica_actualizada' => 'Cambió una política',
        'politica_eliminada' => 'Eliminó una política',
        'politica_documento_adjuntado' => 'Adjuntó un documento a una política',
        'politica_documento_quitado' => 'Quitó el documento de una política (el archivo se conserva)',
        // Trámites y entidad
        'tramite_creado' => 'Creó un trámite',
        'tramite_actualizado' => 'Cambió un trámite',
        'tramite_eliminado' => 'Eliminó un trámite',
        'entidad_actualizada' => 'Cambió los datos de la entidad',
        // Catálogos de la Fase 1
        'creado' => 'Creó un registro del catálogo',
        'actualizado' => 'Cambió un registro del catálogo',
        'retirado' => 'Retiró un registro del catálogo',
        // CMS: páginas y rutas
        'pagina_creada' => 'Creó una página del sitio',
        'pagina_actualizada' => 'Cambió o movió una página del sitio',
        'ruta_creada' => 'Agregó una ruta a una página',
        'ruta_actualizada' => 'Cambió una ruta de una página',
        'ruta_eliminada' => 'Eliminó una ruta de una página',
        'version_creada' => 'Abrió una versión de una página',
        'version_actualizada' => 'Editó una versión en borrador de una página',
        'version_transicion' => 'Cambió el estado editorial de una versión de página',
        'bloque_creado' => 'Agregó un bloque a una versión de página',
        'bloque_actualizado' => 'Cambió un bloque de una versión de página',
        'bloque_eliminado' => 'Eliminó un bloque de una versión de página',
        'bloques_ordenados' => 'Reordenó los bloques de una región de una versión de página',
        'seccion_editorial_otorgada' => 'Otorgó un rol editorial sobre una sección del sitio',
        'seccion_editorial_revocada' => 'Revocó un rol editorial sobre una sección del sitio',
        'formulario_creado' => 'Creó un formulario del sitio',
        'formulario_actualizado' => 'Cambió los datos de un formulario del sitio',
        'formulario_campo_creado' => 'Agregó un campo a un formulario del sitio',
        'formulario_campo_actualizado' => 'Cambió un campo de un formulario del sitio',
        'formulario_campo_eliminado' => 'Quitó un campo de un formulario del sitio',
        'formulario_campos_ordenados' => 'Reordenó los campos de un formulario del sitio',
        'redireccion_creada' => 'Creó una redirección del sitio',
        'redireccion_actualizada' => 'Cambió una redirección del sitio',
        'redireccion_eliminada' => 'Eliminó una redirección del sitio',
        'aviso_creado' => 'Creó un aviso del sitio',
        'aviso_actualizado' => 'Cambió un aviso del sitio',
        'aviso_retirado' => 'Retiró un aviso del sitio',
        'aviso_reactivado' => 'Volvió a poner un aviso del sitio',
        'evaluacion_accesibilidad_creada' => 'Registró una evaluación de accesibilidad',
        'evaluacion_accesibilidad_retirada' => 'Retiró una evaluación de accesibilidad',
        'certificado_accesibilidad_creado' => 'Creó un borrador del certificado de accesibilidad',
        'certificado_accesibilidad_actualizado' => 'Cambió un borrador del certificado de accesibilidad',
        'certificado_accesibilidad_publicado' => 'Publicó el certificado de accesibilidad',
        'certificado_accesibilidad_retirado' => 'Retiró el certificado de accesibilidad',
        'menu_creado' => 'Creó un menú del sitio',
        'menu_actualizado' => 'Cambió un menú del sitio',
        'menu_item_creado' => 'Agregó un ítem a un menú del sitio',
        'menu_item_actualizado' => 'Cambió un ítem de un menú del sitio',
        'menu_item_retirado' => 'Retiró un ítem de un menú del sitio',
        'medio_creado' => 'Agregó un archivo a la mediateca del sitio',
        'medio_actualizado' => 'Cambió la ficha de un archivo de la mediateca',
        'medio_eliminado' => 'Eliminó un archivo de la mediateca',
        'medio_retirado' => 'Retiró un archivo de la mediateca',
        'medio_reactivado' => 'Reactivó un archivo de la mediateca',
        // Intentos rechazados
        'acceso_denegado' => 'Intento sin permiso suficiente',
        'datos_rechazados' => 'Cambio rechazado por datos inválidos o una regla del sistema',
        'conflicto_rechazado' => 'Cambio rechazado: el contenido había cambiado',
    ];

    /** @var array<string, string> */
    public const RECURSOS = [
        'banners' => 'Carrusel de la portada',
        'noticias' => 'Noticias',
        'politicas' => 'Políticas',
        'tramites' => 'Trámites y servicios',
        'entidad' => 'Entidad',
        'usuarios' => 'Usuarios',
        'roles' => 'Roles',
        'archivos' => 'Archivos',
        'dependencias' => 'Dependencias',
        'menus' => 'Menús del sitio',
        'servidores' => 'Servidores públicos',
        'escalas' => 'Escalas salariales',
        'hojasvida' => 'Hojas de vida',
        'contactos' => 'Contactos',
        'sedes' => 'Sedes',
        'contenido' => 'Imágenes del contenido',
        'documentos' => 'Documentos de transparencia',
        'paginas' => 'Páginas del sitio (CMS)',
        'rutas' => 'Rutas de página (CMS)',
        'versiones' => 'Versiones de página (CMS)',
        'bloques' => 'Bloques de página (CMS)',
        'medios' => 'Mediateca del sitio (CMS)',
        'avisos' => 'Avisos del sitio (CMS)',
        'redirecciones' => 'Redirecciones del sitio (CMS)',
        'formularios' => 'Formularios del sitio (CMS)',
        'session' => 'Sesión',
    ];

    public static function descripcion(string $accion): string
    {
        return self::ACCIONES[$accion] ?? "Acción sin descripción: {$accion}";
    }

    /** El nombre del módulo; lo que no sea un módulo conocido (nombres de rol o de permiso) pasa igual. */
    public static function recurso(string $recurso): string
    {
        return self::RECURSOS[$recurso] ?? $recurso;
    }
}
