# Ficha de fase 3 — Usuarios y servidores públicos

**Estado:** **ficha aprobada** el 2026-12-01 · D-22 resuelta: **incluir escalas en F3** · pendiente generar `specs`, `design` y `tasks` y ejecutar.
**Rama prevista:** `feat/f3-usuarios-servidores` (desde `develop` con F1/F2 archivadas).
**Arquitectura:** D-10 = 24 esquemas; F3 introduce el subconjunto mínimo de `per` y enlaza `public.users`.
**Entorno de verificación:** staging (producción aplazada, D-12).
**Plan rector:** `claude/plan-correccion-bd-modulos-2026-11-13.md` §6 (Fase 3).
**Diseño de referencia:** `AUDITORIA/elicitacion-deepseek/15_Diseno_Frontend/diseño-01-informacion-entidad.md` §5.5 y §5.14.

---

## 0. Resumen ejecutivo

José decidió **no usar el SIGEP**: el directorio de servidores públicos y las hojas de vida se
construyen y publican desde la sede. F3 implementa el modelo `per`, el CRUD del panel, el directorio
público 1.5 y la publicación 1.14, con privacidad por vistas de lista blanca.

La única decisión abierta es **`escalas_salariales`**. Si se incluye, el directorio muestra
categoría, grado, código y valor; si se difiere, el ítem 1.5.9 queda pendiente y se documenta.

**Decisiones:** D-21 (directorio propio), D-22 (**incluir `escalas_salariales`**) y D-23
(modelo `per`) **resueltas**.

---

## 1. Estado actual verificado

| # | Hecho | Evidencia |
|---|---|---|
| 1 | `users` existe intacta en `public`; no tiene vínculo con persona/servidor | Migraciones actuales del repo |
| 2 | No existe el esquema `per` aplicado en la app | `backend/database/migrations` solo tiene F1/F2 |
| 3 | El modelo objetivo tiene `per.persona`, `per.vinculacion`, `per.formacion_academica`, `per.experiencia_laboral`, `per.escala_salarial` y `per.vinculacion_contrato` | `04_BD_PostgreSQL18/02_tables.sql` |
| 4 | `per.v_servidor_publico` y `per.v_hoja_vida_publica` son las vistas públicas con PII protegida | `06_rls_policies.sql` |
| 5 | `ent.dependencia` **no** tiene `responsable_id` en el DDL objetivo; F3 lo agrega | `02_tables.sql` líneas 1770-1791 |
| 6 | El diseño 1.5 exige cargo, dependencia, vinculación, correo, teléfono, escala y contrato | `diseño-01` §5.5 |
| 7 | El diseño 1.14 exige aspirante, cargo, proceso, fecha, hoja de vida y correo de comentarios | `diseño-01` §5.14 |
| 8 | El directorio 1.5 y la página 1.14 están marcados «Por construir» en panel y sitio | `diseño-01` §10 |
| 9 | El SIGEP fue revisado y **descartado** por decisión de José el 2026-12-01 | `proposal.md`; `evidencia-sigep.md` |

---

## 2. Decisión D-21 · Directorio propio (resuelta)

Se implementa un directorio propio en la sede. No se enlaza al SIGEP ni se depende de un sitio externo.

- Fuente: `per.v_servidor_publico` (lista blanca de columnas).
- Ficha individual: `per.v_servidor_publico` + formación, experiencia, escala (si D-22 A) y contrato.
- 1.14: `per.v_hoja_vida_publica`, solo publicadas.
- El panel es la única vía de alta, edición, publicación y retiro.

---

## 3. Decisión D-23 · Modelo interno (resuelta)

Se usa el modelo objetivo `per`:

- `per.persona` (documento cifrado + hash, nombres, nacimiento, PEP).
- `per.vinculacion` (persona, dependencia, tipo, cargo, correo, teléfono, escala, fechas).
- `per.formacion_academica`, `per.experiencia_laboral`, `per.vinculacion_contrato`.
- `per.hoja_vida_publicada` para 1.14.
- `public.users` se vincula con `per.persona` mediante `users.persona_id` (FK), porque el modelo
  objetivo no tiene una tabla `servidores_publicos` separada; la persona es la entidad canónica.
- `ent.dependencia.responsable_id` se **agrega en F3** como FK a `users`, con índice único parcial
  de responsables activos (el DDL objetivo no lo trae).

**Nota de nomenclatura:** el plan v3.5 dice `users.servidor_publico_id`; el DDL objetivo no tiene
`per.servidor_publico`. Se usa `users.persona_id` para no duplicar identidad y se documenta la
desviación en el diseño.

---

## 4. Decisión D-22 · `escalas_salariales` — **resuelta: opción A**

| Opción | Qué implica | Costo | Efecto |
|---|---|---|---|
| **A. Incluir en F3** | `per.escala_salarial` + `per.vinculacion.escala_salarial_id`; CRUD y ficha 1.5 muestra categoría/grado/código/valor | +1 semana | Cumple 1.5.9 completo |
| **B. No incluir** | No se crea tabla ni se muestra escala; se documenta 1.5.9 pendiente | Menor | 1.5 parcial |
| **C. Diferir a F7** | Se implementa con el CMS | Sin costo ahora | Deuda ITA |

**Elegida:** **A. Incluir en F3.** Se creará `per.escala_salarial`, se asignará a la vinculación y la
ficha 1.5 mostrará categoría, grado, código y valor. El diseño 1.5.9 queda completo.

---

## 5. Alcance propuesto

1. **Esquema**
   - `per.persona`, `per.vinculacion`, `per.formacion_academica`, `per.experiencia_laboral`,
     `per.vinculacion_contrato` y `per.hoja_vida_publicada`.
   - `per.escala_salarial` si D-22 A.
   - Documento de identidad cifrado + hash; nunca en vistas públicas.
   - `users.persona_id`; `ent.dependencia.responsable_id` con único parcial.
   - Vistas `per.v_servidor_publico` y `per.v_hoja_vida_publica` con lista blanca.
2. **API**
   - Panel: CRUD de personas, vinculaciones, formación, experiencia, escala (si aplica), contrato y hojas de vida.
   - Público: `GET /api/v1/site/servidores?page=&dependencia=&tipo=&q=`, `/servidores/{uuid}`.
   - Público: `GET /api/v1/site/hojas-vida` solo publicadas.
3. **Panel**
   - Lista, alta y edición de servidores con subpantallas; publicación y retiro lógico con motivo.
   - Permisos `servidores.*`; auditoría.
4. **Sitio**
   - `/transparencia/informacion-entidad/directorio-servidores`: índice con filtros, tabla paginada y ficha.
   - `/transparencia/informacion-entidad/hojas-de-vida`: aspirantes publicados y correo de comentarios.
   - Fichas con `robots: noindex` (decisión de entidad).
5. **Privacidad y seguridad**
   - Documento, tipo de documento y PEP nunca en API pública ni HTML.
   - Vistas de lista blanca y pruebas de minimización.
   - Revisión de base legal y autorización antes de cargar datos reales.
6. **Pruebas**
   - Migraciones/rollback, únicos, jerarquía, fechas.
   - CRUD y permisos; PII fuera de respuestas; filtros/paginación; accesibilidad; staging.

---

## 6. Estimación

**3 persona-semana** (plan v3.5): backend 1,5; panel 0,75; sitio/pruebas 0,75.
Si D-22 A, sumar **~1 semana** para escalas.

---

## 7. Criterios de aceptación

- [ ] D-22 aprobada por José.
- [ ] `users.persona_id` y `dependencias.responsable_id` funcionando.
- [ ] Documento, tipo y PEP nunca salen al sitio ni a la API pública.
- [ ] Directorio 1.5 con filtros, paginación y ficha individual.
- [ ] Escala salarial publicada si D-22 A; documentada como pendiente si B/C.
- [ ] Hojas de vida 1.14 solo publicadas.
- [ ] Pruebas backend/panel/sitio y contrato OpenAPI en verde.
- [ ] Verificación en staging y acta de cierre.

---

## 8. Riesgos

| Riesgo | Impacto | Mitigación |
|---|---|---|
| Publicar documento/PEP por error | Muy alto (Ley 1581) | Vistas de lista blanca y pruebas de fuga |
| Duplicar identidad entre `users` y `per.persona` | Alto | FK única por persona; no crear tabla `servidores_publicos` |
| Escalas sin fuente oficial | Medio | D-22 A exige fuente documentada antes de cargar |
| Datos personales sin base legal | Alto | Revisión de privacidad antes de publicar |
| Fichas indexadas masivamente | Medio | `noindex` y revisión de la entidad |
