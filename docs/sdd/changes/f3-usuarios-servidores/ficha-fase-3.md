# Ficha de fase 3 — Usuarios y servidores públicos

**Estado:** **borrador** · pendiente de aprobación de José antes de ejecutar.
**Rama prevista:** `feat/f3-usuarios-servidores` (desde `develop` con F1/F2 archivadas).
**Arquitectura:** D-10 = 24 esquemas; F3 introduce el subconjunto mínimo de `per` y enlaza `public.users`.
**Entorno de verificación:** staging (producción aplazada, D-12).
**Plan rector:** `claude/plan-correccion-bd-modulos-2026-11-13.md` §6 (Fase 3).
**Diseño de referencia:** `AUDITORIA/elicitacion-deepseek/15_Diseno_Frontend/diseño-01-informacion-entidad.md` §5.5 y §5.14.

---

## 0. Resumen ejecutivo

F3 no debe duplicar el SIGEP. La recomendación de José es correcta para **ahorrar código y reutilizar
la fuente oficial**, pero el SIGEP **no cubre todos los campos** del ítem 1.5. La ficha propone un
enfoque híbrido: modelo mínimo local para usuarios/responsables y para los datos que el SIGEP no
expone, con enlace al SIGEP como fuente oficial complementaria. `escalas_salariales` queda como
decisión explícita antes de ejecutar.

**Decisiones previas necesarias:** D-21 (alcance del directorio 1.5 frente al SIGEP), D-22
(`escalas_salariales`) y D-23 (modelo interno mínimo).

---

## 1. Estado actual verificado

| # | Hecho | Evidencia |
|---|---|---|
| 1 | `users` existe intacta en `public`; no tiene vínculo con servidor público | Migraciones actuales del repo |
| 2 | No existe el esquema `per` aplicado en la app; el modelo objetivo está en `04_BD_PostgreSQL18` | `backend/database/migrations` solo tiene F1/F2 |
| 3 | El SIGEP devuelve 324 resultados de la Alcaldía y campos básicos | Consulta del 2026-12-01; ver §2 |
| 4 | El SIGEP muestra datos básicos en el listado y cargo/dependencia/formación/experiencia/escala en el detalle | HTML del listado y de `detallarHV` |
| 5 | El diseño 1.5 exige cargo, dependencia, vinculación, correo, teléfono, escala y contrato | `diseño-01` §5.5 |
| 6 | El diseño 1.14 exige aspirante, cargo, proceso, fecha, hoja de vida y correo de comentarios | `diseño-01` §5.14 |
| 7 | `dependencias.responsable_id` ya existe en el modelo objetivo | `02_tables.sql` línea 4151 |
| 8 | `per.persona` guarda documento, nombres, nacimiento y PEP; `per.vinculacion` guarda cargo, dependencia, correo, teléfono y escala | `02_tables.sql` líneas 1232 y 4374 |
| 9 | `per.v_servidor_publico` y `per.v_hoja_vida_publica` son las vistas públicas con PII protegida | `06_rls_policies.sql` |
| 10 | El directorio 1.5 del diseño está marcado «Por construir» en panel y sitio | `diseño-01` §10 |

---

## 2. Revisión del SIGEP (corregida 2026-12-01)

**URL revisada:** buscador HV del SIGEP, entidad `0043`, municipio `SANTA MARTA`.

| Aspecto | Resultado |
|---|---|
| Disponibilidad desde el equipo | HTTP 200 con curl y agente de navegador; **403 del WAF** en navegador headless |
| Resultados | **324** servidores públicos |
| Paginación | 10 por página, 33 páginas |
| Filtros | nombre, institución, ciudad; departamento, entidad, municipio, tipo de contrato |
| Listado | nombre, tipo «Servidor Público», entidad, correo (algunos), teléfono, ciudad/departamento |
| Detalle `detallarHV/{código}` | nombre, **cargo**, entidad, **dependencia**, correo, teléfono/fax, nacimiento, **formación**, **experiencia** y **tabla de escala salarial de la entidad** |
| Campos del diseño 1.5 aún ausentes | grado/valor salarial individual, objeto y valor del contrato de prestación |
| Enlace por persona | sí, `detallarHV/{código}` |
| 1.14 hojas de vida de aspirantes | no: SIGEP es directorio de servidores/contratistas, no de aspirantes |
| Accesibilidad | no verificada con axe por el bloqueo 403; página externa antigua (JSF) |

**Conclusión corregida:** el **detalle** del SIGEP cubre la mayor parte del ítem 1.5, incluidos
cargo, dependencia, formación, experiencia y escala salarial de la entidad. Puede usarse como
**fuente oficial enlazada** para ahorrar la duplicación del directorio. Quedan fuera el grado/valor
salarial individual, el objeto/valor del contrato y la hoja de vida de aspirantes (1.14). Si se opta
por solo enlace, 1.5 queda **casi completo** y 1.14 debe resolverse aparte.

---

## 3. Decisiones que José debe aprobar

### D-21 · Alcance del directorio 1.5

| Opción | Qué implica | Riesgo | Recomendación |
|---|---|---|---|
| **A. SIGEP enlazado + página de aterrizaje** | Página propia que explica el directorio y enlaza al listado/detalles del SIGEP; sin duplicar datos | Ahorra código y usa la fuente oficial; el detalle cubre casi todo 1.5; 1.14 queda aparte | **Recomendada por José / bajo esfuerzo** |
| **B. Híbrido local** | Directorio propio con `per.v_servidor_publico` + enlace SIGEP | Cumple 1.5 completo, pero duplica datos y añade ~3 semanas | Para cumplimiento estricto |
| **C. Diferir 1.5/1.14 a F7** | F3 solo usuarios internos; directorio público espera CMS | Deja la obligación ITA abierta | No recomendada |

### D-22 · `escalas_salariales`

| Opción | Qué implica | Riesgo | Recomendación |
|---|---|---|---|
| **A. Sin tabla local; usar la escala del SIGEP** | El detalle del SIGEP ya publica la tabla de rangos de la entidad; se enlaza | Ahorra ~1 semana; no hay grado/valor individual | **Recomendada si D-21 A** |
| **B. Incluir `per.escala_salarial`** | Catálogo local y asignación individual | Cumple 1.5.9 completo; +1 semana | Solo si se exige el grado individual |
| **C. Diferir a F7** | No se toca en F3 | Deuda ITA | No recomendada |

### D-23 · Modelo interno mínimo

| Opción | Qué implica | Recomendación |
|---|---|---|
| **A. Solo usuarios/responsables; sin directorio local** | F3 enlaza SIGEP y no crea tablas de personas; `users.servidor_publico_id` y `dependencias.responsable_id` se difieren | **Recomendada si D-21 A** |
| B. `per.persona` + `per.vinculacion` (modelo objetivo) | Modelo completo para directorio local y responsables | Recomendada si D-21 B |
| C. Tabla plana `servidores_publicos` | Duplica el modelo objetivo | No |

---

## 4. Alcance propuesto (si se aprueba D-21 A + D-22 A)

1. **Esquema**
   - Si D-21 A: **no** se crean `per.*` en F3; se usa el SIGEP enlazado y se difieren las tablas locales.
   - Si D-21 B: `per.persona`, `per.vinculacion`, `per.formacion_academica`,
     `per.experiencia_laboral`, `per.escala_salarial` y `per.vinculacion_contrato`.
   - Identificación cifrada + hash; `users.servidor_publico_id`; `ent.dependencia.responsable_id`
     con índice único parcial, solo si D-23 B.
2. **API**
   - Panel: CRUD de servidores, formación, experiencia, vinculación, escala y contrato.
   - Público: `GET /api/v1/site/servidores?page=&dependencia=&tipo=&q=` y `/servidores/{uuid}`.
   - Hojas de vida: `GET /api/v1/site/hojas-vida` (solo publicadas).
3. **Panel**
   - Si D-21 A: pantalla de configuración del enlace SIGEP y editorial del texto de la página.
   - Si D-21 B: CRUD de servidores con subpantallas, publicación y retiro lógico.
4. **Sitio**
   - `/transparencia/informacion-entidad/directorio-servidores`: página de aterrizaje con enlace
     filtrado al SIGEP y explicación de qué datos contiene.
   - `/transparencia/informacion-entidad/hojas-de-vida`: 1.14 no la cubre el SIGEP; se decide entre
     página local o diferir a F7.
5. **Privacidad**
   - Documento de identidad, tipo y PEP nunca salen al sitio; solo panel autorizado.
   - Pruebas de minimización y `robots: noindex` en fichas individuales (decisión de entidad).
6. **Pruebas**
   - Migraciones, jerarquía y únicos; CRUD con permisos; PII fuera de respuestas públicas; filtros y
     paginación; accesibilidad de tabla/ficha; staging.

---

## 5. Estimación

**3 persona-semana** (plan v3.5): backend 1,5; panel 0,75; sitio y pruebas 0,75.
Si se elige solo enlace al SIGEP (D-21 B), baja a ~0,5 semana, pero deja 1.5 parcial.
Si se incluye `escalas_salariales` (D-22 A), sumar ~1 semana.

---

## 6. Criterios de aceptación

- [ ] D-21, D-22 y D-23 aprobadas por José.
- [ ] `users.servidor_publico_id` y `dependencias.responsable_id` funcionando.
- [ ] Documento de identidad/PEP nunca aparecen en API pública ni sitio.
- [ ] Directorio 1.5 con filtros, paginación y enlace SIGEP.
- [ ] Hojas de vida 1.14 solo publicadas.
- [ ] Pruebas backend/panel/sitio y contrato OpenAPI en verde.
- [ ] Verificación en staging y acta de cierre.

---

## 7. Riesgos

| Riesgo | Impacto | Mitigación |
|---|---|---|
| SIGEP cae o bloquea (WAF 403) | Directorio externo inaccesible | Enlace complementario y página propia con datos mínimos |
| Publicar documento/PEP por error | Muy alto (Ley 1581) | Vistas de lista blanca, pruebas de fuga |
| Duplicar datos con SIGEP | Medio | Enlace como fuente oficial; no copiar HV completa |
| `escalas_salariales` sin fuente oficial | Medio | Diferir o exigir fuente antes de cargar |
| Datos personales sin base legal | Alto | Revisión de privacidad antes de publicar |
