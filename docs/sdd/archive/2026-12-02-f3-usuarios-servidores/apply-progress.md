# Progreso de aplicación — Fase 3

**Fecha:** 2026-12-02
**Estado:** H2, H3 y H5 corregidos; verificación backend/panel/contrato en verde.

## Implementado

1. **Esquema `per`** con persona (documento cifrado + hash), vinculación, formación,
   experiencia, escala, contrato y hoja de vida; `users.persona_id` y
   `ent.dependencia.responsable_id`; vistas de lista blanca y permisos de lectura.
2. **API pública:** `/api/v1/servidores`, `/api/v1/servidores/{uuid}` y `/api/v1/hojas-vida`.
3. **Panel:** CRUD de servidores y escalas; endpoints individuales para editar sin depender de
   la primera página (`/servidores/{uuid}`, `/escalas/{id}`, `/hojas-vida/{uuid}`); CRUD de
   hojas de vida y de contrato de prestación de servicios.
4. **Sitio:** índice y ficha del directorio 1.5 —con contrato cuando está publicado— y página
   1.14 de hojas de vida.
5. **Contrato OpenAPI** con endpoints públicos y de panel; tipos regenerados.
6. **Pruebas:** esquema, privacidad, API pública, CRUD de panel, escalas, hojas de vida y contrato.

## Correcciones de revisión (2026-12-02)

- **H7:** acción de auditoría `guardado` sustituida por `actualizado` (no estaba en el catálogo).
- **H8:** el recurso público tolera filas sin contrato (`data_get`).
- **H2:** `GET /panel/servidores/{uuid}` para el formulario.
- **H3:** `GET /panel/escalas/{id}` y `GET /panel/hojas-vida/{uuid}`.
- **H5:** contrato en el panel y en la ficha pública; campos publicados: objeto, valor y fechas.

## Verificación

- Backend F3: 23 pruebas / 92 aserciones; PHPStan y Pint limpios.
- Panel: build y 772 pruebas.
- Sitio: typecheck y 1135 pruebas (14 omitidas).
- Contrato: Redocly válido y tipos regenerados.

## Deuda menor

- Prueba de componente de la UI de edición de contrato (el backend ya cubre la actualización).
- Captura visual de la ficha pública con contrato en staging.
