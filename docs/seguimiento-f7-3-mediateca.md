# Seguimiento · F7.3 Mediateca

Rama de trabajo por cortes, cada uno con su verificación y su aprobación (D-26). La fase se apoya en
`docs/sdd/specs/f7-cms-editorial.md` (F7.3: medios, variantes, `alt`, hash, usos; integración con `file_media`).

| Corte | Alcance | Estado |
|---|---|---|
| F7.3a | Datos abiertos (CSV, JSON y XML) como archivos: validación por contenido, un solo lugar para los tipos permitidos y descarga como adjunto | Hecho en local |
| F7.3b | API de la mediateca sobre `cms.medio`: subir, texto alternativo, crédito y licencia, y dónde se usa cada medio | Pendiente |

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
