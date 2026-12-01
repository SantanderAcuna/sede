# Diseño — Fase 1 (primer incremento)

## Enfoque

**Expand-contract ligero** sobre una sola migración:

1. `Schema::rename('entidads','entidades')` — la app usa el modelo `Entidad`, por lo que solo
   hay que actualizar `$table`, la línea base y las pruebas que usan `DB::table('entidads')`.
2. Columnas nuevas en `entidades`: `entidad_padre_id` (FK auto-referente, RESTRICT, indexada),
   `mision`, `vision`, `funciones` (texto) y `activa` (booleano, por defecto true).
3. Índice único parcial para la raíz:
   `CREATE UNIQUE INDEX entidades_raiz_unica ON entidades ((1)) WHERE entidad_padre_id IS NULL;`
4. Catálogos `departamentos` (código 2 único) y `municipios` (código 5 único, FK a departamento,
   índice de FK).
5. No se tocan todavía las columnas heredadas (`direccion`, `telefono`, `redes`, `politicas`,
   `datos_por_confirmar`): se migran en tareas posteriores para no romper el contrato.

## Riesgos y mitigación

| Riesgo | Mitigación |
|---|---|
| La guarda de esquema detecta defectos nuevos | Toda FK con índice; línea base actualizada solo por el renombre |
| Pruebas con `DB::table('entidads')` fallan | Actualización mecánica en `EntidadTest` y `UuidsFaltantesTest` |
| Rollback deja datos huérfanos | `down()` elimina primero catálogos e índices y restaura el nombre |
| D-10 sin decidir | Se implementa en `public` como expand; mover a esquemas es una migración posterior |

## Pruebas (TDD)

- `EntidadesRaizTest`: raíz única, FK de padre, hijas.
- `CatalogosTerritorialesTest`: código único, FK departamento.
- `EntidadTest`, `UuidsFaltantesTest`, `GuardaEsquemaTest`: regresión.
