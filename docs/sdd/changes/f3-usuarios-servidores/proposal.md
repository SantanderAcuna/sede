# Propuesta SDD — Fase 3: usuarios y servidores públicos

**Cambio:** `f3-usuarios-servidores`
**Fecha:** 2026-12-01
**Estado:** ficha aprobada el 2026-12-01 · D-22 resuelta: **incluir escalas en F3**
**Plan rector:** `claude/plan-correccion-bd-modulos-2026-11-13.md` §6 (Fase 3)
**Depende de:** F1 y F2 archivadas

## Por qué

F3 resuelve tres necesidades:

1. **Uso interno:** vincular `public.users` con la persona que presta el servicio, para responsables de dependencia, auditoría y permisos.
2. **Publicación 1.5:** directorio de servidores públicos, empleados y contratistas con los datos que exige la matriz ITA.
3. **Publicación 1.14:** hojas de vida de aspirantes, con su correo de comentarios.

## Decisión de José (2026-12-01)

**No se usará el SIGEP.** El directorio será propio, administrado desde el panel y publicado desde la
base de datos de la sede, para no depender de un sitio externo y para controlar campos, privacidad,
accesibilidad y disponibilidad.

El enlace al SIGEP queda descartado como solución; la evidencia de su revisión se conserva en
`evidencia-sigep.md` solo como antecedente.

## Resultado esperado

Una ficha F3 que implemente:

- el modelo `per` mínimo para personas, vinculaciones, formación, experiencia y hojas de vida;
- el directorio público 1.5 con filtros y ficha por persona;
- la publicación 1.14 de hojas de vida de aspirantes;
- el vínculo con usuarios y responsables de dependencia;
- pruebas de privacidad: documento, tipo de documento y PEP nunca salen al sitio.

## Decisión pendiente

**`escalas_salariales`:** **aprobado incluir el catálogo y el grado/valor en F3.** No quedan
decisiones bloqueantes; el siguiente paso es generar `specs`, `design` y `tasks`.

## Fuera de alcance

- Los demás módulos de transparencia (F4–F7).
- Cargar datos personales reales sin revisión de privacidad y autorización de la entidad.
- Duplicar la hoja de vida completa del SIGEP o de cualquier fuente externa.
