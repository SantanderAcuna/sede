# Plan: dominio de transparencia completo

Fecha: 2026-12-05. Decisión de José: se construyen **todos** los módulos de transparencia, sin dejar ninguno,
y `/panel/mfa` queda **para el final**, cuando todo lo demás esté construido y él decida.

Fuentes: `15_Diseno_Frontend/diseño-01…11`, la matriz Ley 1712 2026 (268 filas; 17 cumplen, 57 parciales,
187 no cumplen, 7 no verificables), `contract/openapi.yaml` y `docs/auditoria-ley-1712-fila-por-fila-2026-12-04.md`.

## Qué ya existe

| Pieza | Estado |
|---|---|
| Documentos publicables (`doc.documento`), API pública, panel y sitio | Fusionado (#926). Es la base de todos los módulos que publican documentos |
| Subsecciones y búsqueda (`/transparencia/subsecciones`, `/buscar`) | Fusionado (#922) |
| Directorio de servidores (1.5), hojas de vida (1.14), dependencias, organigrama, contactos, sedes, entes | Construido (F1 a F3) |
| Trámites (módulo 5) y PQRSD (parcial) | Construido |
| Políticas y pie de página | Construido |

## Módulos por construir

| # | Módulo | Filas de la matriz | Esquemas | Contrato pendiente |
|---|---|---|---|---|
| 0 | **Catálogo de ítems de la matriz** y vínculo documento ↔ ítem | las 268 | nuevo `ita.*` (catálogo) y columna de ítem en `doc.documento` | — |
| 1 | Información de la entidad: lo que falta (funciones, mapas de procesos, directorio de entidades, agremiaciones, protocolos, decisiones, calendario de actividades, entes de control) | 39, 41, 57-58, 60-63, 65-73 | `ent.*`, `atn.*`, `inf.enlace_ente_control` | `/transparencia/directorio` |
| 2 | Normativa: normas, búsqueda y proyectos para comentarios | 75-88 | `norm.*` | — |
| 3 | Contratación: PAA, contratos, ejecución, manual, pliegos | 89, 91-100 | `contr.*` | — |
| 4 | Planeación, presupuesto e informes | 101-134 | `plan.*`, `inf.*` | — |
| 5 | Trámites | 135-139 | `tram.*` | ya construido |
| 6 | Participa: seis fases | 140-189 | `part.*` (29 tablas) | — |
| 7 | Datos abiertos: instrumentos de gestión de la información | 190-229 | `act.*`, `da.*`, `gi.*` | — |
| 8 | Información para grupos de interés | 230-232 | `esp.grupo_interes` | — |
| 9 | Reporte de información específica | 233 | `esp.normativa_especial` | — |
| 10 | Información tributaria y calendario | 234-246 | `trib.*` | `/transparencia/calendario-tributario` |
| 11 | Alertas de publicación y tablero ITA interno | todas | `ita.*`, `act.registro_publicacion` | `/panel/alertas`, `/panel/ita/tablero` |
| 12 | `/panel/mfa` | — | — | `/panel/mfa`: **al final, decide José** |

## Orden propuesto y por qué

1. **Módulo 0.** Hoy todas las filas dicen «Contenido en preparación» porque un documento solo se
   clasifica por subsección, no por ítem. Con el catálogo de ítems, cada documento se vincula a su fila de la
   matriz y la mayoría de las filas documentales pasan a «cumple» al publicar. Además alimenta las alertas y el tablero ITA.
2. **Módulos 2, 3 y 4.** Son los que más filas tienen y reutilizan los documentos.
3. **Módulo 10** (con el calendario tributario), después **8 y 9**, que son pequeños.
4. **Módulo 7** y **módulo 6** (el más grande: 29 tablas).
5. **Módulo 1** pendiente, incluido el directorio.
6. **Módulo 11**, porque las alertas y el tablero necesitan los datos de todos los demás.
7. **Módulo 12**, cuando José lo decida.

## Cómo se construye cada módulo

Mismo patrón del primer corte, sin excepciones:

- Arquitectura **Controller → FormRequest → Service → Repository → Model**, con contrato e implementación de
  service y repository, DTO para entradas largas y excepciones de dominio para la ausencia.
- Migración con `DROP SCHEMA IF EXISTS … CASCADE` previo (`migrate:fresh` solo limpia `public`), vista pública
  `security_invoker`, privilegios de `sede_lectura` solo sobre la vista, sin datos personales.
- Panel: permisos propios, auditoría con `Huella`, retiro lógico con motivo.
- Contrato OpenAPI actualizado; el CI valida con Redocly y regenera los tipos.
- Pruebas HTTP y unitarias; sitio y panel con sus pruebas.
- Seguimiento del módulo en `docs/` y en español; un PR por módulo; fusión solo con el CI en verde.

## Colisiones ya detectadas

- `/transparencia/directorio` (contrato pendiente) repite lo que ya publica `/servidores` (F3). Hay que decidir si
  se implementa como alias del directorio existente o se retira del contrato.
- El contrato describe un `DocumentoItem` con flujo de cinco estados, versiones y metadatos; el modelo del paquete
  y lo construido usan publicado o retirado. Las versiones y los metadatos quedan para F7 (`cms.*`).
- `FilesMediaService` guarda `csv`, `json` y `xml` como `.bin`: los módulos de datos abiertos (7) lo necesitan resuelto.

## Límites

- Los documentos y datos reales los carga la Entidad; el código solo deja el mecanismo.
- No hay prueba con lector de pantalla ni en staging hasta promover.
