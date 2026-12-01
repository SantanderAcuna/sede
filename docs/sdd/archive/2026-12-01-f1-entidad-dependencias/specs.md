# Especificación — Fase 1: entidad y dependencias

## Requisitos funcionales

| ID | Requisito | Fuente |
|---|---|---|
| RF-F1-01 | El sistema tiene una entidad raíz única (la Alcaldía) y entidades hijas (entes descentralizados) | Plan v3.5 §5; Ley 1712 art. 5 |
| RF-F1-02 | La entidad publica misión y visión; las funciones se publican por dependencia (`ent.dependencia.funciones`) | Ley 1712 art. 9 lit. a) |
| RF-F1-03 | Las dependencias pertenecen a una entidad y pueden tener dependencia padre | Plan v3.5 §5 |
| RF-F1-04 | El catálogo territorial usa códigos DANE (departamento 2 dígitos, municipio 5) | DANE DIVIPOLA 2026 |
| RF-F1-05 | La entidad y los registros de catálogo se retiran lógicamente (`retirado_en` + `motivo_retiro`) sin borrarse | Res. 1519/2020 art. 5 (retiro lógico) |

## Escenarios verificables

### E1 — Raíz única
- Dado que existe una entidad con `entidad_padre_id = NULL`,
- cuando se intenta insertar otra con `entidad_padre_id = NULL`,
- entonces PostgreSQL rechaza la inserción por el índice único parcial.

### E2 — Jerarquía
- Dada una entidad hija con padre,
- cuando se consulta la relación `padre`/`hijas`,
- entonces se obtienen los registros correctos; borrar el padre con hijas se rechaza (RESTRICT).

### E3 — Catálogo DANE
- Dado un departamento `47` (Magdalena),
- cuando se crea el municipio `47001` (Santa Marta),
- entonces la FK apunta al departamento y no se permiten códigos duplicados.

### E4 — Regresión de API
- Dado el contrato vigente,
- cuando se ejecutan las pruebas de `EntidadTest`,
- entonces `GET /api/v1/entidad` y `PATCH /api/v1/panel/entidad` siguen funcionando.

### E5 — Reversibilidad
- `php artisan migrate` y `php artisan migrate:rollback --step=4` dejan el esquema en el estado
  anterior (tabla `entidads` restaurada, catálogos y esquemas `ent`/`ref` eliminados).

### E6 — Retiro lógico
- Dado un registro activo de un catálogo,
- cuando el panel lo retira (`DELETE`),
- entonces deja de aparecer en los listados públicos y del panel, y la fila se conserva con
  `retirado_en` y `motivo_retiro`.

## Requisitos no funcionales

| ID | Requisito |
|---|---|
| RNF-F1-01 | Toda FK tiene índice (guarda de esquema en verde) |
| RNF-F1-02 | La línea base de defectos del esquema no crece |
| RNF-F1-03 | El contrato OpenAPI se actualiza en la misma entrega que la API (T10/T11) y queda validado con Redocly |
| RNF-F1-04 | `declare(strict_types=1)` y formato Pint en todo el código nuevo |
