# Progreso de aplicación — Fase 3

**Fecha:** 2026-12-01
**Rama:** `feat/f3-panel-directorio`
**Estado:** T1–T12 implementadas y verificadas en staging.

## Implementado

1. **Esquema `per`** con persona (documento cifrado + hash), vinculación, formación,
   experiencia, escala, contrato y hoja de vida; `users.persona_id` y
   `ent.dependencia.responsable_id`; vistas de lista blanca y permisos de lectura.
2. **API pública:** `/api/v1/servidores`, `/api/v1/servidores/{uuid}` y `/api/v1/hojas-vida`.
3. **Panel:** CRUD de servidores y escalas (`/panel/servidores`, `/panel/escalas`), con
   Policies, permisos `servidores.*`/`escalas.*`, auditoría y pantallas Vue.
4. **Sitio:** índice y ficha del directorio 1.5, y página 1.14 de hojas de vida, enlazadas
   desde el bloque 1 de Transparencia.
5. **Contrato OpenAPI** con endpoints públicos y de panel; tipos regenerados.
6. **Pruebas:** esquema, privacidad, API pública, CRUD de panel, escalas y hojas de vida.

## Verificación en staging

- Sidebar: Servidores públicos, Escalas salariales y Hojas de vida visibles y accesibles.
- Rutas `/configuracion/servidores`, `/configuracion/escalas` y `/configuracion/hojas-vida` responden 200.
- API pública de servidores y hojas de vida responde 200.

## Deuda

- **Resuelta (2026-12-02):** formularios de formación y experiencia en el panel. El listado del
  panel ahora precarga ambas listas; el formulario las envía completas (el servidor las
  **reemplaza**, así que nunca se envía una lista parcial). Pruebas en
  `PanelServidorTest` y `panel/tests/f3-servidores-escalas-hojas.test.ts`.
- **Abierta:** vinculaciones por contrato (`per.vinculacion_contrato`): tabla creada, sin API ni
  pantalla. Requiere decidir si F3 las incluye.
- **Resuelta (2026-12-02):** el formulario de servidores ya no depende de la paginación del
  listado: usa `GET /panel/servidores/{uuid}`.
- **Abierta:** los formularios de escalas y hojas de vida siguen buscando en las primeras 100 filas.
- **Regla de migraciones:** las que dependan del esquema `per` se fechan después de
  `2026_12_03_000001`.
