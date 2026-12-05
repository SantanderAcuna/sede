# Seguimiento: documentos de transparencia (F9, primer corte)

Objetivo: publicar desde el panel los documentos de las diez subsecciones de la Ley 1712 y mostrarlos en el sitio.
Rama: `feat/transparencia-documentos` (base `origin/develop` `02be441`). PR: borrador hasta cerrar las pendientes.
Pruebas: `backend` → `php artisan test`, `./vendor/bin/pint --test`, `./vendor/bin/phpstan analyse`; `panel` → `npx vitest run`, `npx vue-tsc -b`, `npx eslint .`; `sitio` → `npx vitest run`, `npm run typecheck`.

## Especificaciones

- **S1** «Dominio transparencia»: construir el dominio de transparencia empezando por los documentos que publican las diez subsecciones (LEY-02: todas dicen «Contenido en preparación, publicado desde el panel»).
- **S2** «Sí, opción 1»: se usa el modelo del paquete `doc.documento`, ampliado solo con lo que la ley exige: `slug`, `subseccion`, `fecha_documento` (vigencia) y `formato_abierto`. El estado es publicado o retirado, sin flujo editorial. El contrato pendiente se ajusta a este modelo. Versiones, metadatos y el flujo de cinco estados pasan a F7 (`cms.*`).
- **S3** API pública: `GET /transparencia/documentos` (filtros `subseccion`, `tipo`, `vigencia`, `formato_abierto`, `q`) y `GET /transparencia/documentos/{slug}`; solo lo publicado y no retirado; la descarga del archivo es una ruta pública.
- **S4** API del panel: `/panel/transparencia/documentos` con listado, detalle, alta, edición y retiro, tras los permisos del módulo `documentos` y con auditoría (`Huella`).
- **S5** Los archivos son filas de `file_media` referenciadas por uuid (`ON DELETE RESTRICT`), como las fotos de dependencias y personas: «file_media centraliza todas las cargas del sistema». No se crea `doc.archivo`; `FileMedia::enUso` conoce la columna nueva.
- **S6** Privacidad y acceso: `sede_lectura` solo lee la vista pública; `sede_app` tiene los privilegios de las tablas; sin datos personales.
- **S7** «No veo contract de service, contract de repository, services, repository esto debe ser siempre» (memoria `arquitectura-capas-service-repository`): Controller → FormRequest → Service → Repository → Model, con contrato e implementación de service y repository.
- **S8** «Todo plan, documento o archivo que se cree va en `docs/` y en español» (memoria `planes-y-archivos-en-docs`).

Supuestos: los 15 tipos de documento salen del paquete (Res. 1519/2020, Anexo 2, §2.4.1 y §2.4.2); no se inventa contenido de documentos reales.

## Tareas

| ID | Especificaciones | Estado | Evidencia |
|---|---|---|---|
| T1 | S2, S5, S6 | hecha | migración `2026_12_09_000001`: catálogo `ref.tipos_documento_publicable` con su siembra, esquema `doc`, `doc.documento`, vista pública y privilegios. Se verificó subir, bajar y subir. La migración borra `doc` antes de crearlo porque `migrate:fresh` solo limpia `public` |
| T2 | S3, S7 | hecha | `DocumentoPublico` (modelo de la vista), `DocumentoTransparenciaServiceInterface` y servicio, controlador público delgado, `ListarDocumentosTransparenciaRequest::filtros()`, `FiltrosDeDocumentos`, `DocumentoNoEncontrado`; `DocumentosTransparenciaPublicosTest` 9/9 |
| T3 | S4, S7 | hecha | módulo de permisos `documentos`, política, `GuardarDocumentoTransparenciaRequest::entrada()`, `EntradaDeDocumento`, `PanelDocumentoTransparenciaServiceInterface` y servicio, controlador del panel delgado; `PanelDocumentoTransparenciaTest` 9/9 |
| T4 | S7 | hecha | `DocumentoTransparenciaRepositoryInterface` y `DocumentoTransparenciaRepository` (Eloquent encapsulado), bindings en `AppServiceProvider`; pruebas unitarias de servicios (14) y de repositorio (6) |
| T5 | S2, S3, S4 | hecha | contrato: 6 operaciones pasan a `implemented`, 2 nuevas (descarga y detalle del panel), 7 esquemas; quedan 5 `pending` (antes 11). Redocly sin errores |
| T6 | S3, S4 | hecha | panel: `api/documentos.ts`, lista y formulario, ruta, menú, mapa de permisos y tipos en `/panel/catalogos/referencias` (15 pruebas). Sitio: `[seccion].vue` lista los documentos del bloque (8 pruebas) |
| T7 | S8 | hecha | este documento, en `docs/` y en español |
| T8 | todas | parcial | verificación local y CI: ver «Verificación» |

## Verificación

Local, antes de la refactorización de capas: backend 1406 pruebas (1400 pasan, 5 omitidas, 1 falla conocida de `CopiasDeSeguridadTest` por el `.env` local), panel 872, sitio 1231. Pint, PHPStan, `vue-tsc` y `typecheck` limpios. Redocly valida el contrato (0 errores, 27 avisos que ya existían).

Pendiente: CI verde sobre la rama refactorizada, prueba en staging y prueba con lector de pantalla.

## Límites conocidos

- `FilesMediaService` guarda `csv`, `json` y `xml` como `.bin` (no están en su lista de extensiones); los documentos en formato abierto se enlazan por `url_externa` por ahora.
- No hay publicación programada: publicar es inmediato.
- Las filas de la matriz Ley 1712 no cambian hasta que la Entidad cargue documentos reales.

## Registro

- **L1** (2026-12-05) usuario: «Dominio transparencia».
- **L2** (2026-12-05) usuario: «Sí, empieza».
- **L3** (2026-12-05) usuario: «Sí, opción 1».
- **L4** (2026-12-05) revisión del usuario: faltaban contratos e implementaciones de service y repository, el seguimiento estaba en `odd/tasks/` y en inglés, y el CI no estaba verde. Se verificaron las tres afirmaciones contra el código y la memoria del proyecto: eran ciertas. Se refactorizó a las capas pedidas, se movió este documento y se corrigió el CI.
- **L5** (2026-12-05) fallo del job `Contrato`: una coma sin comillas dentro de un mapa en línea de YAML (`hash_sha256`) rompía Redocly. Corregido y validado.
