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
| 4 | El SIGEP no muestra cargo, dependencia, escala ni contrato en el listado | HTML del buscador; no hay enlaces individuales |
| 5 | El diseño 1.5 exige cargo, dependencia, vinculación, correo, teléfono, escala y contrato | `diseño-01` §5.5 |
| 6 | El diseño 1.14 exige aspirante, cargo, proceso, fecha, hoja de vida y correo de comentarios | `diseño-01` §5.14 |
| 7 | `dependencias.responsable_id` ya existe en el modelo objetivo | `02_tables.sql` línea 4151 |
| 8 | `per.persona` guarda documento, nombres, nacimiento y PEP; `per.vinculacion` guarda cargo, dependencia, correo, teléfono y escala | `02_tables.sql` líneas 1232 y 4374 |
| 9 | `per.v_servidor_publico` y `per.v_hoja_vida_publica` son las vistas públicas con PII protegida | `06_rls_policies.sql` |
| 10 | El directorio 1.5 del diseño está marcado «Por construir» en panel y sitio | `diseño-01` §10 |

---

## 2. Revisión del SIGEP

**URL revisada:** buscador HV del SIGEP, entidad `0043`, municipio `SANTA MARTA`.

| Aspecto | Resultado |
|---|---|
| Disponibilidad desde el equipo | HTTP 200 con curl y agente de navegador; **403 del WAF** en navegador headless |
| Resultados | **324** servidores públicos |
| Paginación | 10 por página, 33 páginas |
| Filtros | nombre, institución, ciudad; departamento, entidad, municipio, tipo de contrato |
| Campos visibles | nombre, tipo «Servidor Público», entidad, correo (algunos), teléfono, ciudad/departamento |
| Campos del diseño 1.5 ausentes | cargo, dependencia, tipo de vinculación, escala salarial, formación, experiencia, contrato |
| Enlace por persona | no se observa enlace individual a la hoja de vida |
| Accesibilidad | no verificada con axe por el bloqueo 403; es una página externa antigua (JSF) |

**Conclusión:** el SIGEP sirve como **enlace oficial complementario** y puede ahorrar la duplicación de
la hoja de vida, pero no reemplaza el directorio propio que exige el diseño 1.5 en sus campos
mínimos. Si José decide usar solo el enlace, el ítem 1.5 queda **parcial** y debe declararse como
decisión de la entidad, no como cumplimiento pleno.

---

## 3. Decisiones que José debe aprobar

### D-21 · Alcance del directorio 1.5

| Opción | Qué implica | Riesgo | Recomendación |
|---|---|---|---|
| **A. Híbrido** | Página propia con datos mínimos (`per.v_servidor_publico`) + enlace al SIGEP como complemento | Más código, pero cumple 1.5 y 1.14 | **Recomendada para cumplimiento** |
| **B. Solo enlace al SIGEP** | Una página con el enlace oficial y texto explicativo; sin directorio local | Ahorra código; 1.5 queda parcial porque faltan cargo/dependencia/escala | Alternativa de bajo esfuerzo, **no cumple pleno** |
| **C. Diferir 1.5/1.14 a F7** | F3 solo hace usuarios internos; el directorio público espera al CMS | Menor alcance, pero deja la obligación ITA abierta | No recomendada |

### D-22 · `escalas_salariales`

| Opción | Qué implica | Riesgo | Recomendación |
|---|---|---|---|
| **A. Incluir en F3** | Catálogo `per.escala_salarial` y publicación de categoría/grado/código/valor en la ficha 1.5 | +1 semana; requiere fuente oficial de escalas | **Recomendada si se elige D-21 A** |
| **B. Sin tabla local** | No se publica escala; se enlaza al SIGEP/DAFP | 1.5.9 incompleto | Solo si se acepta 1.5 parcial |
| **C. Diferir a F7** | No se toca en F3 | Deuda ITA | No recomendada |

### D-23 · Modelo interno mínimo

| Opción | Qué implica | Recomendación |
|---|---|---|
| **A. `per.persona` + `per.vinculacion` (modelo objetivo)** | Identificación cifrada/hash, vinculación, dependencia, cargo, correo, teléfono; documento nunca público | **Recomendada** |
| B. Tabla plana `servidores_publicos` | Más simple, pero duplica el modelo objetivo y complica F7 | No |

---

## 4. Alcance propuesto (si se aprueba D-21 A + D-22 A)

1. **Esquema**
   - `per.persona`, `per.vinculacion`, `per.formacion_academica`, `per.experiencia_laboral`,
     `per.escala_salarial`, `per.vinculacion_contrato` (subconjunto F3).
   - Identificación cifrada + hash; `users.servidor_publico_id`; `ent.dependencia.responsable_id` con
     índice único parcial de responsables activos.
   - Vistas públicas `per.v_servidor_publico` y `per.v_hoja_vida_publica` con lista blanca.
2. **API**
   - Panel: CRUD de servidores, formación, experiencia, vinculación, escala y contrato.
   - Público: `GET /api/v1/site/servidores?page=&dependencia=&tipo=&q=` y `/servidores/{uuid}`.
   - Hojas de vida: `GET /api/v1/site/hojas-vida` (solo publicadas).
3. **Panel**
   - Lista, alta y edición de servidores con subpantallas; publicación y retiro lógico.
   - Enlace a SIGEP como dato complementario.
4. **Sitio**
   - `/transparencia/informacion-entidad/directorio-servidores`: índice con filtros, tabla y ficha.
   - Aviso y enlace al SIGEP (`ent.entidad.url_sigep`) como fuente complementaria.
   - `/transparencia/informacion-entidad/hojas-de-vida`: aspirantes publicados y correo de comentarios.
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
