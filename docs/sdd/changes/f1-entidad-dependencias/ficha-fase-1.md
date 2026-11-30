# Ficha de fase 1 — Entidad y dependencias

**Estado:** aprobada por José el 2026-11-30 (alcance verificado en
`docs/verificacion-entidad-dependencia-2026-11-29.md`).
**Rama:** `feat/f1-entidad-dependencias` · **Arquitectura:** D-10 = 24 esquemas, aplicada en migraciones Laravel 13.
**Entorno de verificación:** staging (producción aplazada, D-12).

## 1. Alcance

1. `ent.entidad` (renombre de `entidads`, uuid NOT NULL, raíz única, `entidad_padre_id`, misión/visión, publicación y auditoría).
2. `ent.dependencia` (entidad, padre, código, nivel jerárquico, funciones, responsable; anticiclos y profundidad ≤ 5).
3. Catálogos `ref.departamentos`, `ref.municipios`, `ref.tipos_contacto`, `ref.redes_sociales`.
4. `ent.contacto`, `ent.sede`, `ent.horario_atencion`.
5. Importador `divipola:importar` (33 departamentos, 1.122 municipios) desde el archivo DANE de octubre 2026.
6. API y contrato de la fase; sitio leyendo de la API; formulario de petición con dependencias reales.
7. Adaptación del panel `/admin/configuracion/entidad`.

## 2. Tabla de conversión (columna por columna)

| Origen (public) | Destino | Transformación |
|---|---|---|
| `entidads.nombre, sigla, nit` | `ent.entidad.*` | copia directa |
| `entidads.redes` (JSON) | `cms.pie_red_social` (F7) | migración posterior; mientras se conserva |
| `entidads.politicas` (JSON) | `ent.politica_web` (F4) | migración posterior |
| `entidads.direccion, telefono, correo` | `ent.sede`, `ent.contacto` | una sede principal + contactos tipados |
| `entidads.municipio, departamento` (texto) | `ent.sede.departamento_id, municipio_id` | match por nombre contra DIVIPOLA; no inventar códigos |
| `dependencias.*` | `ent.dependencia.*` | conserva ids; añade entidad raíz, nivel y auditoría |
| (nuevo) | `ref.departamentos`, `ref.municipios` | DIVIPOLA: solo 33 y 1.122; no centros poblados |

## 3. Retroceso

1. Restaurar la copia verificada de staging previa a la fase.
2. Revertir la rama (`git revert` del merge) y ejecutar `php artisan migrate:rollback --step=...` de las migraciones de la fase.
3. Las migraciones `down()` devuelven las tablas a `public` con sus nombres anteriores; no destruyen datos.

## 4. Estimación

5 persona-semana (backend 3, panel/sitio 1, pruebas/verificación 1). En curso: T1-T8 completados;
T9-T13 abiertos.

## 5. Criterios de aceptación

- [ ] Suite backend completa en verde (111 archivos) y Pint.
- [ ] `migrate:fresh` y `migrate:rollback` en verde con las migraciones de la fase.
- [ ] 33 departamentos y 1.122 municipios cargados y verificados contra el archivo DANE.
- [ ] API `/api/v1/entidad` pública y contrato actualizado; sitio sin datos institucionales escritos en código.
- [ ] Verificación en staging y aprobación de José antes del merge.
