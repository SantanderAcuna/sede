# Propuesta SDD — Fase 1: entidad y dependencias

**Cambio:** `f1-entidad-dependencias`
**Rama:** `feat/f1-entidad-dependencias` (desde `develop`)
**Fecha:** 2026-11-30
**Estado:** aprobado para iniciar por instrucción directa de José («empieza a construir»).
**Plan rector:** `claude/plan-correccion-bd-modulos-2026-11-13.md` §5 (Fase 1).
**Plan de convergencia:** `AUDITORIA/elicitacion-deepseek/PLAN_MAESTRO_CORRECCION.md`.

## Por qué

El sistema actual tiene una sola tabla `entidads` plana (con `redes`, `politicas` y
`datos_por_confirmar` en JSON) y `dependencias` sin entidad, padre ni tipo. No permite
representar la estructura real (Alcaldía raíz, entes hijos, secretarías y alcaldías locales),
ni cargar el catálogo DANE, ni publicar contactos/sedes/horarios por tabla. La matriz ITA
marca 36 filas del dominio `ent.*` y hoy 223 filas del total están en `FALTA` o `INCOMPLETO`.

## Alcance de este cambio

1. Renombrar `entidads` → `entidades` y añadir: `entidad_padre_id` (auto-FK), `mision`,
   `vision`, `funciones`, `activa`; una sola raíz por índice único parcial.
2. Crear catálogos territoriales `departamentos` y `municipios` (códigos DANE como texto).
3. Actualizar modelo, referencias y línea base del esquema.
4. Pruebas de raíz única, jerarquía y catálogos.

## Fuera de alcance (siguientes tareas del mismo cambio)

- Extensión de `dependencias` (entidad, padre, tipo, anticiclos).
- Contactos, sedes físicas y horarios.
- Importador `divipola:importar`, API, contrato y panel.
- Migración de datos históricos de `redes`/`politicas`/`datos_por_confirmar` a tablas.

## Decisión D-10 (esquemas) — diferida

Este cambio se implementa en `public` como paso **expand** compatible con las opciones A
(24 esquemas) y B (`public`) del plan maestro. Si José aprueba A, una migración posterior
mueve las tablas a `ent.*` con vistas de compatibilidad; no se bloquea el avance por ello.

## Criterio de aceptación del cambio completo

- 36 filas ITA del dominio `ent` con campo de BD y evidencia.
- `php artisan migrate:fresh --seed` limpio y migraciones reversibles.
- Suite backend en verde, incluida la guarda de esquema.
- API `/api/v1/entidad` y panel de entidad siguen funcionando sin cambios de contrato.
