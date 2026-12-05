# Seguimiento · F7.3 Mediateca

Rama de trabajo por cortes, cada uno con su verificación y su aprobación (D-26). La fase se apoya en
`docs/sdd/specs/f7-cms-editorial.md` (F7.3: medios, variantes, `alt`, hash, usos; integración con `file_media`).

| Corte | Alcance | Estado |
|---|---|---|
| F7.3a | Datos abiertos (CSV, JSON y XML) como archivos: validación por contenido, un solo lugar para los tipos permitidos y descarga como adjunto | Fusionado (#934) |
| F7.3b | Mediateca del CMS sobre `file_media`: ficha editorial, subida con el servicio central, usos y baja protegida | Hecho en local |

## F7.3a · datos abiertos

**El problema.** La Ley 1712 pide publicar datos en formatos abiertos. El sistema no los admitía: la lista de tipos de la
subida no incluía CSV, JSON ni XML, y el servicio de archivos guardaba como `.bin` lo que el detector de tipos de PHP no
reconocía. Además la lista estaba repetida en dos formularios (la subida general y los documentos de transparencia).

**Qué se hizo.**

| Pieza | Detalle |
|---|---|
| `TiposDeArchivo` | Única lista de tipos permitidos y de cómo se sirven; `extensionSegura()` decide la extensión de un archivo y `seMuestraEnLinea()` dice si se puede mostrar dentro de la página |
| `FormatoAbierto` | Reconoce CSV, JSON y XML por su contenido: UTF-8 sin bytes nulos, JSON que se decodifica, XML bien formado y sin declaración de tipo de documento ni entidades |
| `TipoDeArchivoPermitido` | Regla de validación que sustituye a `mimes:`; exige extensión permitida en el nombre y tipo permitido en el contenido |
| Descarga | Solo PDF e imágenes se muestran en línea; CSV, JSON y XML se entregan como adjunto, porque un XML servido en línea puede ejecutar scripts |
| Usuarios de la lista | La subida general (`SubirArchivoRequest`), los documentos de transparencia y `FilesMediaService` usan la misma |

**Por qué por contenido y no solo por nombre.** `UploadedFile::guessExtension()` mira los bytes y ve un CSV como texto plano,
así que `mimes:csv` lo rechaza. Y un XML con entidades externas (XXE) o un JSON roto no deben entrar con el nombre de otro
formato. El nombre y el contenido se comprueban por separado: un PNG llamado `x.php` sigue rechazado.

Verificación del corte:

| Comprobación | Resultado |
|---|---|
| `FormatosAbiertosTest` | 13 pruebas con archivos reales en disco (el `fake` de Laravel deduce el tipo del nombre y tapa lo que se prueba): válidos de los tres formatos, seis tipos de archivo inválido, PDF en línea, SVG rechazado y el servicio que guarda `.bin` lo que no es del formato |
| Pruebas relacionadas | 359 de 359 (archivos, imágenes, políticas, documentos de transparencia) |
| PHPStan y Pint | Sin errores |

## F7.3b · mediateca sobre `file_media`

**Decisión de José.** Ya existe una tabla que centraliza los archivos del sistema (`file_media`, con `FileMedia` y
`FilesMediaService`). Se verificó que no existe ninguna tabla `media_file` y que `cms.medio` repetía lo mismo (ruta, tipo,
tamaño, hash). Se eligió el camino A: **`cms.medio` pasa a ser la ficha editorial** del archivo en un sitio y apunta a
`file_media`; no hay dos fuentes de verdad. El camino B (eliminar `cms.medio`) cambiaba el esquema de F7.1 y los bloques de F7.2c.

| Pieza | Detalle |
|---|---|
| Migración | `cms.medio` gana `file_media_uuid` (obligatorio, clave foránea, única por sitio) y pierde `ruta`, `mime`, `bytes` y `hash_sha256`; las vistas `v_medio_publico` y `v_noticias_publicadas` se rehacen leyendo de `file_media`; reversible (probada subiendo, bajando y volviendo a subir con datos) |
| Modelos | `Medio` y `TipoMedio` |
| Capas | `MedioRepository` y `MedioService` con contratos; la subida usa `FilesMediaService`; `MedioEnUso` para el 409 |
| API | 5 rutas: listar con búsqueda y filtro, subir, ver con usos, editar la ficha y eliminar; con los permisos de archivos que ya existen (`archivos.ver`, `archivos.crear`, `archivos.eliminar`), sin módulo nuevo |
| `file_media` | `FileMedia::enUso()` cuenta las fichas del CMS, así la limpieza y el borrado no eliminan un archivo que la mediateca usa |
| Contrato | 5 operaciones y 3 esquemas |

Reglas: el mismo archivo no se sube dos veces al mismo sitio (se reconoce por el hash). Los usos de un medio se descubren de
las claves foráneas de la base, de modo que un uso nuevo se cuenta sin tocar el código. Un medio en uso no se elimina (409);
si ningún otro lugar del sistema usa el archivo, se elimina también el archivo.

Verificación del corte:

| Comprobación | Resultado |
|---|---|
| `MediatecaCmsTest` | 13 de 13: permisos, subida de imagen y de datos abiertos, duplicado, tipo no permitido, búsqueda, edición, usos, baja con y sin uso, archivo compartido, `file_media` y auditoría |
| `MedioSobreFileMediaMigracionTest` | La migración sube, baja y vuelve a subir conservando la ficha y el archivo. Encontró un fallo real: al volver a subir con filas faltaba emparejarlas por la ruta; corregido |
| Las pruebas detectan el fallo | Sin la guarda de uso fallan 2; sin la ficha en `enUso()` falla 1 |
