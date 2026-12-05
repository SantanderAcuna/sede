# Seguimiento: F7.1 · esquema `cms` completo

Fase 1 de 10 de F7 (`docs/sdd/specs/f7-cms-editorial.md`, decisiones D-24 a D-31). Rama `feat/cms-f7-1-esquema`.
Estándar de revisión: `docs/sdd/criterios-de-revision-integral.md`. Al cerrar la fase se pide la aprobación de José
antes de empezar F7.2 (P-013, P-096).

## Alcance

Crear en la base de datos el esquema `cms` del paquete (ADR-004): **57 tablas, 10 vistas, 9 funciones, 55
disparadores, siembra de catálogos y de las 12 transiciones del flujo editorial**, con sus privilegios. No incluye API,
panel ni sitio: llegan en las fases siguientes.

## Qué se hizo

| Tarea | Resultado |
|---|---|
| T1 · Migraciones | 9 migraciones `2026_12_10_000001` a `000009`, por capas: esquema y catálogos; sitio y mediateca; páginas; formularios; navegación y pie; entidad, noticias y avisos; bloques; flujo, permisos y auditoría; vistas y privilegios |
| T2 · Fidelidad | El DDL, los índices, los disparadores, las funciones, los comentarios de trazabilidad y la siembra salen **tal cual** del paquete (`04_BD_PostgreSQL18/`), generados por un script que comprueba que cada clave foránea apunte a una tabla ya creada |
| T3 · Privilegios | Las vistas se ejecutan con los privilegios de su dueño y el rol `sede_lectura` solo lee 9 de las 10 vistas, nunca las tablas (ADR-005). `cms.v_sitios_publicados` queda sin conceder, como en el paquete |
| T4 · Corrección en `RolesBaseDeDatos` | Ver «Hallazgo» |
| T5 · Pruebas | `CmsEsquemaTest` (17 pruebas: las reglas de la base portadas de `cms_smoke.sql`) y `PrivilegiosDeLecturaTest` (3 pruebas) |

## Hallazgo: el rol de lectura volvía a abrir `doc` y `cms` en cada despliegue

`RolesBaseDeDatos::aplicar()` concede `SELECT` sobre todas las tablas de todos los esquemas en cada despliegue y solo
revertía `per`. Con una prueba nueva se comprobó que, después de `aplicar()`, `sede_lectura` leía **`doc.documento`**
(con borradores y retirados, esquema de #926 ya fusionado) y `cms.v_sitios_publicados`; con F7.1 habría leído también
las 57 tablas de `cms`.

Corrección: `cerrarEsquemasConVistasPublicas()` cierra `per`, `doc` y `cms` a partir de una lista de vistas públicas,
revierte también el privilegio por omisión de las tablas futuras y vuelve a conceder solo las vistas que existen.
Es una corrección **retroactiva a #926**.

No se verificó que algún consumidor use `sede_lectura` sobre esas tablas: en el repositorio solo aparece como
credencial, y `per` ya estaba cerrado de la misma forma.

## Verificación

| Comprobación | Resultado |
|---|---|
| Migraciones subir, bajar, subir | Las 9 bajan (el esquema `cms` desaparece) y vuelven a subir: 57 tablas y 10 vistas |
| Batería del paquete `cms_smoke.sql` sobre la base migrada | 31 de 31 aserciones en verde (con un solo ajuste del alta de la entidad de prueba, que en el código exige `uuid`) |
| `CmsEsquemaTest` | 17 de 17 |
| Comprobación de que la prueba detecta el fallo | Quitando de la migración el disparador del flujo editorial fallan 5 pruebas; restaurado, pasan las 17 |
| `PrivilegiosDeLecturaTest` | Falló antes de la corrección (rojo) y pasa después |
| Suite completa, Pint, PHPStan | Ver el cierre de la fase |

## Decisiones y desviaciones

- **Funciones comunes.** `public.set_updated_at`, `public.bloquear_borrado_publicado` y `public.solo_insercion` no existían en el
  código; la primera migración las crea con `CREATE OR REPLACE`, porque los disparadores del CMS las usan.
- **Sin RLS.** El paquete activa RLS en 7 tablas de `cms`. Aquí no se activa: `sede_lectura` no tiene privilegios sobre
  las tablas (ADR-005 descarta RLS sobre las tablas del CMS) y `sede_app` accede a todas. Queda como decisión abierta si
  José quiere RLS adicional.
- **Catálogos.** El paquete documenta 17 catálogos; el DDL trae 18 tablas de catálogo más `transicion_estado`, que se
  siembra con 12 filas. Se respeta el DDL.
- **Datos de prueba.** No se siembra el contenido de prueba del paquete (menús, micrositios), por D-20.
- **SQL literal en las migraciones.** Las migraciones ejecutan el SQL verificado con `DB::unprepared` en vez de
  traducirlo a `Blueprint`: así no diverge de la especificación. Es la forma que ya usan las vistas del repositorio.

## Pendiente de la fase

Suite completa y CI en verde, PR, y la aprobación de José para pasar a F7.2.
