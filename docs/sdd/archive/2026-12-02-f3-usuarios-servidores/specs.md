# Especificación — Fase 3: usuarios y servidores públicos

## Requisitos funcionales

| ID | Requisito | Fuente |
|---|---|---|
| RF-F3-01 | `public.users` se vincula a una persona mediante `users.persona_id`, única por usuario | Plan v3.5 §6 F3; D-23 |
| RF-F3-02 | La persona se registra con documento cifrado + hash, nombres, nacimiento y PEP; el documento nunca se publica | Diseño 1.5; Ley 1581/2012 |
| RF-F3-03 | La vinculación registra persona, dependencia, tipo, cargo, correo, teléfono, escala, desde/hasta y acto | `per.vinculacion`; diseño 1.5 |
| RF-F3-04 | La escala salarial se administra en `per.escala_salarial` y se asigna a la vinculación | D-22; diseño 1.5.9 |
| RF-F3-05 | La formación académica y la experiencia laboral se registran por persona y se publican en la ficha | Diseño 1.5 |
| RF-F3-06 | Los contratistas de prestación de servicios registran objeto, valor, inicio y fin | `per.vinculacion_contrato`; diseño 1.5.10 |
| RF-F3-07 | Una dependencia tiene como máximo un responsable activo (`responsable_id`) | Plan v3.5 F3 |
| RF-F3-08 | El directorio público 1.5 se publica con filtros, paginación y ficha por UUID, solo con datos vigentes y publicados | Diseño 1.5; RF-47 |
| RF-F3-09 | Las hojas de vida de aspirantes 1.14 se publican solo entre fecha de publicación y retiro, con correo de comentarios | Diseño 1.14 |
| RF-F3-10 | Todo alta/edición/retiro queda auditado; el retiro es lógico con motivo | Res. 1519/2020 art. 5 |

## Escenarios verificables

### E1 — Vínculo usuario/persona
- Dado un usuario del panel, cuando se vincula a una persona, entonces `users.persona_id` queda único y la persona no se duplica.

### E2 — Privacidad
- Dada una persona con documento, cuando se consulta la API pública, entonces el documento, tipo y PEP no aparecen; la consulta directa a `per.persona` con rol público falla.

### E3 — Escala
- Dada una escala con categoría/grado/código/valor, cuando se asigna a una vinculación publicada, entonces la ficha 1.5 muestra la escala formateada en COP.

### E4 — Directorio
- Dado un directorio con 30 personas publicadas, cuando se consulta con `page=2&per_page=10`, entonces devuelve 10 y el total correcto; un retirado no aparece.

### E5 — Responsable único
- Dada una dependencia con responsable activo, cuando se intenta asignar otro, entonces PostgreSQL rechaza por el índice único parcial.

### E6 — 1.14
- Dada una hoja de vida publicada, cuando se consulta `/site/hojas-vida`, entonces aparece; una retirada no aparece.

## Requisitos no funcionales

| ID | Requisito |
|---|---|
| RNF-F3-01 | Documento cifrado en reposo; hash para búsqueda; nunca en logs |
| RNF-F3-02 | Contrato OpenAPI actualizado y tipos regenerados |
| RNF-F3-03 | Permisos `servidores.*`, Policy y auditoría |
| RNF-F3-04 | Tabla y ficha accesibles (th scope, teclado, axe) |
| RNF-F3-05 | Suite backend/panel/sitio y verificación en staging |
