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

## Deuda menor

- Formularios de formación/experiencia/contrato en el panel: el API los acepta; la UI inicial
  cubre persona y vinculación.
- Persistencia de la relación de formación/experiencia en el panel se completará con la UI.

