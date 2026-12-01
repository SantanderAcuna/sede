# Progreso de aplicación — Fase 3

**Fecha:** 2026-12-01
**Rama:** `feat/f3-usuarios-servidores`
**Estado:** implementación en curso (T1–T4, T7); panel y sitio pendientes.

## Implementado

1. **Migración `per`** (`2026_12_03_000001_per_personas_y_servidores`):
   - `per.persona`, `per.vinculacion`, `per.formacion_academica`,
     `per.experiencia_laboral`, `per.escala_salarial`,
     `per.vinculacion_contrato`, `per.hoja_vida_publicada`.
   - `users.persona_id` y `ent.dependencia.responsable_id` con índice único parcial.
   - Catálogos `ref.tipos_documento_identidad`, `ref.tipos_vinculacion` y
     `ref.niveles_educativos`.
   - Vistas `per.v_servidor_publico` y `per.v_hoja_vida_publica` con lista blanca.
   - `RolesBaseDeDatos` revoca las tablas `per` a `sede_lectura` y deja solo las vistas.
2. **Modelos** `Persona` (documento cifrado + hash), `Vinculacion`, `EscalaSalarial`,
   formación, experiencia, contrato y hoja de vida; relaciones en `User` y `Dependencia`.
3. **API pública**:
   - `GET /api/v1/servidores` con paginación, búsqueda y filtro por dependencia.
   - `GET /api/v1/servidores/{uuid}`.
   - `GET /api/v1/hojas-vida`.
4. **Contrato OpenAPI** con los tres endpoints y tipos regenerados.
5. **Pruebas**:
   - `PerEsquemaTest` (5): cifrado/hash, documento único, `users.persona_id`,
     responsable activo único, vista sin PII.
   - `ServidorPublicoTest` (3): directorio paginado sin documento/PEP, 404 y
     exclusión de no publicados.
   - `DerivaDelContratoTest` y `GuardaEsquemaTest` en verde.

## Pendiente

- Panel: CRUD de servidores, escalas y hojas de vida (T5, T6, T9).
- API de panel y Policy/permisos.
- Sitio: índice 1.5, ficha y 1.14 (T10).
- T11 (contrato completo), T12 (staging).
