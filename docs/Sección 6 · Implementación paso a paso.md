# 6. Implementación paso a paso de la Sede Electrónica

> Esta sección traduce los requisitos de las secciones 1 a 5 a un plan operativo. Cada paso tiene **verbo + objeto + entregable** y está vinculado por código a uno o más criterios (`CAG-NN` para diseño, `FUN-NN` para funcionalidad, `SEG-NN` para seguridad, `ACC-NN` para accesibilidad, `RN-NN`/`RT-NN` para marco normativo).

## 6.1 Fases del proyecto

| # | Fase | Objetivo principal | Duración sugerida | Entregable principal | Criterio de salida |
|---|---|---|---|---|---|
| 0 | **Definición y aprobación del alcance** | Decidir qué trámites van en v1 y firmar el acta de inicio. | 1 semana | Acta de inicio + inventario de trámites v1 | Listado priorizado y firmado |
| 1 | **Kickoff normativo y casos de uso** | Mapear cada trámite a los artículos del Decreto 2106/2019 y diseñar el journey del ciudadano. | 2 semanas | Matriz **caso de uso ↔ RN ↔ RF** + boceto de journey | RN-01/02/03 cubiertos |
| 2 | **Diseño UX + maquetación con Kit UI 9.2** | Maquetar pantallas con los componentes del layout-govco v5. | 2-3 semanas | Mockups navegables + Kit de estilos | CAG-01…CAG-34 ✓ |
| 3 | **Construcción backend + frontend** | Implementar APIs, vistas, integración con autenticación ciudadana. | 6-10 semanas (3-5 sprints) | Aplicación funcional en staging | FUN-001…FUN-060 ✓ + SEG-001…SEG-012 ✓ |
| 4 | **Accesibilidad y seguridad integradas** | Auditorías A11y + SAST/DAST + pentesting. | 2 semanas | Informes firmados | ACC-* ✓ + SEG-013…SEG-018 ✓ |
| 5 | **Pruebas funcionales, accesibilidad y seguridad** | Regresión, UAT, pruebas exploratorias. | 1-2 semanas | Acta de UAT firmada | 0 defectos críticos |
| 6 | **Piloto, despliegue y transferencia** | Piloto con usuarios reales + go-live + handover. | 2 semanas | Sede en producción + acta de transferencia | Disponibilidad ≥ 99 % mensual |

```mermaid
gantt
    title   Plan de implementación de la Sede Electrónica (cronograma de referencia)
    dateFormat  YYYY-MM-DD
    axisFormat  %d-%b
    section F.0 Alcance          F0-Acta         :a0, 2026-10-05, 7d
    section F.1 Kickoff         F1-MapaRN       :a1, after a0, 14d
    section F.2 Diseño          F2-Maquetacion  :a2, after a1, 21d
    section F.3 Construcción   F3-Sprints      :a3, after a2, 70d
    section F.4 A11y+Seguridad F4-Auditorias   :a4, after a3, 14d
    section F.5 Pruebas         F5-UAT          :a5, after a4, 14d
    section F.6 Piloto+Go-live  F6-GoLive       :a6, after a5, 14d
```

## 6.2 Fase 0 — Definición y aprobación del alcance

**Objetivo:** acotar v1 para evitar una "sede universal" irrealizable en 6 meses.

| Paso | Acción | Entregable | Vinculado a |
|---|---|---|---|
| 0.1 | Inventariar todos los trámites de la entidad y clasificarlos por demanda (consultas/mes) y complejidad. | Hoja de cálculo con scoring MoSCoW | FUN-001 (catálogo) |
| 0.2 | Seleccionar los **5 a 10 trámites v1** según demanda + viabilidad técnica. | Listado priorizado | RN-01 (art. 14 DL 2106/2019) |
| 0.3 | Confirmar que los datos personales a capturar ya tienen habilitación legal en la entidad (Habeas Data, Ley 1581/2012). | Matriz "dato ↔ habilitación legal" | SEG-013 (Habeas Data) |
| 0.4 | Firmar el **acta de inicio** con el sponsor (Secretario General / Director). | PDF firmado | RN-02 |
| 0.5 | Publicar el alcance en la intranet de la entidad para socialización. | Comunicación interna | CAG-12 (miga de pan) |

**Criterio de salida:** acta firmada + 5-10 trámites priorizados.

## 6.3 Fase 1 — Kickoff normativo y casos de uso

| Paso | Acción | Entregable | Vinculado a |
|---|---|---|---|
| 1.1 | Para cada trámite v1, identificar los artículos del Decreto 2106/2019 que aplican (arts. 8, 9, 10, 13, 14, 15, 17). | Matriz **trámite ↔ artículo** | RN-01, RT-01 |
| 1.2 | Levantar el **journey** del ciudadano (descubrimiento → autenticación → captura → pago → entrega → seguimiento). | Boceto de journey | FUN-002, FUN-003 |
| 1.3 | Definir los criterios de aceptación funcionales (`FUN-NNN`) por trámite con el product owner. | Documento de historias de usuario | FUN-004 |
| 1.4 | Aprobar la arquitectura: SPA + API REST, base de datos PostgreSQL, autenticación vía Carpeta Ciudadana Digital (art. 9). | ADR (Architecture Decision Record) | RT-01 (Servicios Ciudadanos Digitales) |
| 1.5 | Configurar el repositorio, CI/CD y los entornos (dev/qa/prod). | Pipeline en verde + URLs de los entornos | RT-04 (cumplimiento) |
| 1.6 | Comprar / renovar el **certificado TLS EV** del dominio institucional. | Certificado instalado | SEG-002 (TLS 1.2+) |

**Criterio de salida:** matriz RN-FUN completa + ADR firmado + entornos accesibles.

## 6.4 Fase 2 — Diseño UX + maquetación con Kit UI 9.2

| Paso | Acción | Entregable | Vinculado a |
|---|---|---|---|
| 2.1 | Auditar el branding actual de la entidad contra la paleta de Gov.co. | Informe de brechas | CAG-03…CAG-08 (paleta) |
| 2.2 | Decidir **versión** (A: 1-3 sedes, B: >3 sedes) del pie de página. | Mockup pie de página | CAG-12 |
| 2.3 | Montar la **cabecera** con barra superior + logo + buscador + menú (≤7 ítems). | HTML navegable | CAG-10, CAG-11 |
| 2.4 | Montar la **barra de accesibilidad** (Aumentar letra · Reducir letra · Contraste). | HTML navegable | CAG-09, ACC-002 |
| 2.5 | Diseñar las plantillas de **Home, Trámites y servicios, Participa, Transparencia, Noticias, Sedes**. | 6 wireframes + mockups | FUN-005…FUN-009 |
| 2.6 | Diseñar las plantillas de **login, formulario, seguimiento, panel de autogestión**. | 4 wireframes + mockups | FUN-010…FUN-013 |
| 2.7 | Pasar los mockups por **revisión de accesibilidad** (contraste 4.5:1, foco visible, tamaños táctiles ≥ 44×44 px). | Checklist firmado | ACC-001, ACC-004 |
| 2.8 | Aprobar el kit visual con el sponsor. | Acta de aprobación | CAG-01…CAG-34 ✓ |

**Criterio de salida:** mockups firmados + 0 desviaciones de la paleta o tipografía institucional.

## 6.5 Fase 3 — Construcción (sprints de 2 semanas)

Distribución sugerida de sprints. Cada sprint termina con demo al sponsor.

| Sprint | Alcance | Salidas clave | Vinculado a |
|---|---|---|---|
| **S1** | Bootstrap del proyecto, CI/CD, **shell de página** (cabecera + barra superior + pie + accesibilidad). Login con Carpeta Ciudadana Digital. | Página shell navegable | CAG-09…CAG-13, RT-01 |
| **S2** | **Catálogo de trámites** + buscador predictivo + paginación + breadcrumbs. | Catálogo funcional | FUN-014, FUN-015 |
| **S3** | **Detalle de trámite** + formulario dinámico + validaciones + CAPTCHA. | Trámite completo en sandbox | FUN-016…FUN-018 |
| **S4** | **Panel de autogestión** del ciudadano (mis solicitudes, notificaciones, datos). | Panel funcional | FUN-019, FUN-020 |
| **S5** | **Pagos PSE** + **notificaciones** (correo certificado si aplica). | Flujo de pago integrado | FUN-021, SEG-005 |
| **S6** | **Transparencia** (publicación activa), **Participa** (foros, encuestas), **Noticias**. | Secciones secundarias | FUN-022…FUN-025 |
| **S7** | Endurecimiento: cabeceras HTTP, CSP, rate limiting, logs, copias de seguridad. | Staging endurecido | SEG-006, SEG-009, SEG-012 |
| **S8** | Hardening accesibilidad (lectores de pantalla, teclado), i18n si aplica. | Listo para auditoría | ACC-001…ACC-008 |

**Criterio de salida del S8:** 0 hallazgos críticos en CI (lint, pruebas, SAST, accesibilidad).

## 6.6 Fase 4 — Accesibilidad y seguridad integradas

| Paso | Acción | Entregable | Vinculado a |
|---|---|---|---|
| 4.1 | Auditoría **WCAG 2.1 AA** con axe-core + revisión manual NVDA/VoiceOver. | Informe de accesibilidad | ACC-001, ACC-002, ACC-004 |
| 4.2 | Auditoría **WCAG 2.2** (criterios nuevos: foco no oculto, arrastrar alternativo, reautenticación, objetivo táctil 24×24 px). | Informe | ACC-003 |
| 4.3 | Auditoría **SAST** (SonarQube/Semgrep) + **DAST** (OWASP ZAP). | Informes firmados | SEG-007, SEG-008 |
| 4.4 | **Pentesting** externo (mínimo 1 caja negra). | Informe + remediaciones | SEG-010, SEG-011 |
| 4.5 | Verificación del **pie de página institucional** (entidad, dirección, teléfono, correo, políticas, términos). | Captura + acta | SEG-006 (CAG-12) |
| 4.6 | Política de **respuesta a incidentes** socializada al equipo. | Plan + roles asignados | RT-05 (Resolución 500/2021) |

**Criterio de salida:** 0 hallazgos críticos sin remediación.

## 6.7 Fase 5 — Pruebas funcionales, accesibilidad y seguridad

| Paso | Acción | Entregable | Vinculado a |
|---|---|---|---|
| 5.1 | Pruebas de **regresión** automatizadas (mínimo 70 % cobertura). | Reporte de cobertura | FUN-026 |
| 5.2 | Pruebas **exploratorias** manuales (4 sesiones de 4 horas con usuarios piloto). | Reporte | FUN-027 |
| 5.3 | Pruebas de **carga y rendimiento** (≥ 500 usuarios concurrentes en homepage). | Reporte | RT-04 |
| 5.4 | **UAT** con el product owner y un usuario real por cada trámite v1. | Acta de UAT firmada | FUN-028 |
| 5.5 | Smoke tests en staging + checklist de go-live. | Checklist firmado | RT-04 |

**Criterio de salida:** 0 defectos críticos, 0 defectos altos sin plan de remediación.

## 6.8 Fase 6 — Piloto, despliegue y transferencia

| Paso | Acción | Entregable | Vinculado a |
|---|---|---|---|
| 6.1 | **Piloto cerrado** con 50-100 usuarios reales durante 1 semana. | Métricas de uso | FUN-029 |
| 6.2 | **Go-live** con despliegue canary (10 % → 50 % → 100 %). | Release notes | RT-04 |
| 6.3 | **Capacitación** al equipo de operaciones (runbook, dashboards, alertas). | Material + acta | RT-05 |
| 6.4 | **Transferencia** al equipo de soporte (matriz de escalamiento). | Documento de handover | RT-05 |
| 6.5 | **Reunión de cierre** con el sponsor + retrospectiva. | Acta de cierre | — |

**Criterio de salida:** Sede en producción con SLA ≥ 99 % mensual durante el primer trimestre.

## 6.9 Backlog inicial priorizado (MoSCoW)

| Prioridad | Historia | Vinculado a |
|---|---|---|
| **Must** | Catálogo de trámites v1 | FUN-001, FUN-014 |
| **Must** | Autenticación con Carpeta Ciudadana Digital | RT-01, SEG-003 |
| **Must** | 5-10 trámites completos en v1 | RN-01 |
| **Must** | Cabecera + barra accesibilidad + pie de página Kit UI | CAG-09, CAG-10, CAG-12 |
| **Must** | TLS 1.2+, cabeceras CSP/HSTS, rate limiting | SEG-002, SEG-006, SEG-012 |
| **Should** | Buscador predictivo | FUN-015 |
| **Should** | Panel de autogestión del ciudadano | FUN-019 |
| **Should** | Pagos PSE | FUN-021 |
| **Should** | Notificaciones por correo certificado | FUN-020 |
| **Should** | Soporte multi-idioma (Lengua de señas, lenguas indígenas) | ACC-007 |
| **Could** | App Gallery (apps GOV.CO en cabecera) | CAG-25 |
| **Could** | Carrusel en Home | CAG-26 |
| **Won't** | Firma electrónica avanzada (escenario v2) | RT-02 |

## 6.10 Riesgos del proyecto y mitigaciones

| Riesgo | Probabilidad | Impacto | Mitigación |
|---|---|---|---|
| Cambios regulatorios durante el desarrollo | Media | Alto | Congelar alcance v1 a 12 meses; backlog para cambios. |
| Brecha de accesibilidad descubierta en producción | Media | Alto | Auditorías en F4 + checklist en CI (axe-core, pa11y). |
| Caída del proveedor de Carpeta Ciudadana Digital | Baja | Crítico | Cachear último token; ruta de fallback con OTP por correo. |
| Filtración de datos personales | Baja | Crítico | SEG-013 (Habeas Data) + cifrado en reposo + monitoreo. |
| Resistencia al cambio del funcionario | Alta | Medio | Capacitación + embajadores internos + manual de usuario. |
| Carga pico en campañas de divulgación | Media | Medio | CDN + pruebas de carga + autoescalado. |

## 6.11 Equipo mínimo recomendado

| Rol | Dedicación | Responsabilidad principal |
|---|---|---|
| **Sponsor** (Secretario / Director) | 10 % | Decisiones de alcance y aceptación. |
| **Product Owner** | 100 % | Backlog, priorización, criterios de aceptación. |
| **Scrum Master / PM** | 100 % | Facilitación, métricas, riesgos. |
| **Diseñador UI/UX** | 100 % en F2, 50 % después | Maquetación con Kit UI. |
| **Frontend senior** | 100 % | Componentes SPA, accesibilidad. |
| **Backend senior** | 100 % | API, BD, integraciones. |
| **Ingeniero DevOps / SRE** | 50 % | CI/CD, infra, observabilidad. |
| **Ingeniero de seguridad** | 50 % | Auditorías SEG, hardening. |
| **QA funcional** | 100 % en F5 | Pruebas, UAT. |
| **Líder de accesibilidad** | 25 % | Auditorías WCAG. |

## 6.12 Cómo usar el layout-govco v5 — guía técnica rápida

> Repo público: https://gitlab.com/govco/layout-govco/-/tree/v5 · CDN oficial: `https://cdn.www.gov.co/layout/v5/`

### 6.12.1 Dos formas de consumir el Kit

| Modo | Cuándo usarlo | Comando / snippet |
|---|---|---|
| **CDN** (recomendado para empezar) | Piloto, demos, integraciones rápidas. | `<link href="https://cdn.www.gov.co/layout/v5/all.css" rel="stylesheet">` |
| **Repositorio** (recomendado para producción) | Cuando necesitas customizar o compilar. | `git clone https://gitlab.com/govco/layout-govco.git -b v5` |

### 6.12.2 Instalación rápida (CDN)

```html
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Mi Sede Electrónica</title>

  <!-- Kit UI 9.2 + BDC v5 vía CDN oficial -->
  <link href="https://cdn.www.gov.co/layout/v5/all.css" rel="stylesheet" crossorigin="anonymous" />
</head>
<body>
  <!-- 1. Barra superior (Top bar) — obligatoria -->
  <!-- 2. Cabecera (Header) — logo + buscador + menú -->
  <!-- 3. Barra de accesibilidad — Aumentar/Reducir/Contraste -->
  <!-- 4. Contenido principal de la página -->
  <main id="main-content">
    <!-- Saltar al contenido principal:
         <a class="sr-only sr-only-focusable" href="#main-content">Saltar al contenido</a>
    -->
  </main>
  <!-- 5. Pie de página (Footer) — Versión A o B según # de sedes -->
  <!-- 6. Volver arriba -->

  <script src="https://cdn.www.gov.co/layout/v5/script.js" crossorigin="anonymous"></script>
</body>
</html>
```

### 6.12.3 Instalación local (repo clonado)

```bash
git clone https://gitlab.com/govco/layout-govco.git -b v5
cd layout-govco

# No requiere npm install: el repo trae CSS y JS precompilados.
# Solo copia los assets que necesites desde src/ a tu proyecto.

# Opción A — copiar todo:
cp -r src/ /ruta/a/tu/proyecto/public/govco/

# Opción B — importar selectivamente (mejor para tree-shaking manual):
# Solo el componente de buscador:
cp src/general/buscador.{css,js} /ruta/a/tu/proyecto/public/govco/general/
cp src/transversal/cabecera.{css,js} /ruta/a/tu/proyecto/public/govco/transversal/
# ... y referencia solo esos en tu HTML.
```

### 6.12.4 Mapa página → componente del Kit UI (resumen ejecutivo)

| Bloque de la página | Componente | Ruta en repo v5 | Ejemplo |
|---|---|---|---|
| Header global | Barra superior | `src/transversal/barra-superior.{css,js}` | [`examples/transversal/barra-superior.html`](https://gitlab.com/govco/layout-govco/-/blob/v5/examples/transversal/barra-superior.html) |
| Logo + buscador + menú | Cabecera | `src/transversal/cabecera.{css,js}` | [`examples/transversal/cabecera.html`](https://gitlab.com/govco/layout-govco/-/blob/v5/examples/transversal/cabecera.html) |
| Aumentar/Reducir/Contraste | Barra accesibilidad | `src/transversal/barra-accesibilidad.{css,js}` | [`examples/transversal/barra-accesibilidad.html`](https://gitlab.com/govco/layout-govco/-/blob/v5/examples/transversal/barra-accesibilidad.html) |
| Menú principal | Menú de navegación | `src/general/menu-de-navegacion.{css,js}` | [`examples/general/menu-de-navegacion.html`](https://gitlab.com/govco/layout-govco/-/blob/v5/examples/general/menu-de-navegacion.html) |
| Path de ubicación | Miga de pan | `src/general/miga-de-pan.css` | [`examples/general/miga-de-pan.html`](https://gitlab.com/govco/layout-govco/-/blob/v5/examples/general/miga-de-pan.html) |
| Catálogo (Home) | Tarjetas + buscador | `src/general/tarjetas-de-informacion.css` + `buscador.{css,js}` | [`examples/general/buscador.html`](https://gitlab.com/govco/layout-govco/-/blob/v5/examples/general/buscador.html) |
| Formulario de trámite | Inputs desplegables / textos / radios / carga archivos | `src/form/*.{css,js}` | [`examples/form/`](https://gitlab.com/govco/layout-govco/-/tree/v5/examples/form) |
| Mensajes flash | Alerta notificación (toast) | `src/general/alerta-notificacion.{css,js}` | [`examples/general/alerta-notificacion.html`](https://gitlab.com/govco/layout-govco/-/blob/v5/examples/general/alerta-notificacion.html) |
| Diálogos de confirmación | Alerta modal | `src/general/alerta-modal.{css,js}` | [`examples/general/alerta-modal.html`](https://gitlab.com/govco/layout-govco/-/blob/v5/examples/general/alerta-modal.html) |
| Tablas de datos | Tablas | `src/general/tablas.{css,js}` | [`examples/general/tablas.html`](https://gitlab.com/govco/layout-govco/-/blob/v5/examples/general/tablas.html) |
| Acordeones (preguntas frecuentes) | Acordeón | `src/general/acordeon.css` | [`examples/general/acordeon.html`](https://gitlab.com/govco/layout-govco/-/blob/v5/examples/general/acordeon.html) |
| Pie de página | Footer (Versión A: 1-3 sedes / Versión B: >3 sedes) | `src/transversal/pie-de-pagina.css` | [`examples/transversal/pie-de-pagina.html`](https://gitlab.com/govco/layout-govco/-/blob/v5/examples/transversal/pie-de-pagina.html) |
| Volver arriba | Botón flotante | `src/transversal/volver-arriba.{css,js}` | [`examples/transversal/volver-arriba.html`](https://gitlab.com/govco/layout-govco/-/blob/v5/examples/transversal/volver-arriba.html) |

### 6.12.5 Reglas duras de uso del Kit UI 9.2

1. **No reescribir CSS del Kit** salvo necesidad justificada (tematización por entidad). Para personalizaciones, sobrescribir variables CSS (`--govcolor-primary`, `--govfont-primary`).
2. **Cargar primero la barra de accesibilidad**, luego la barra superior, luego la cabecera. Cualquier inversión rompe el contraste y el orden de tabulación.
3. **Implementar "Saltar al contenido principal"** con la clase `sr-only sr-only-focusable` apuntando a `#main-content`. Es WCAG 2.4.1.
4. **No anidar desplegables en pestañas**. CAG-NN prohíbe esta combinación.
5. **Tamaño táctil mínimo 44 × 44 px** en móvil (24 × 24 px sólo en WCAG 2.2 AAA; mejor mantener 44 × 44).
6. **Versión del pie de página** depende del número de sedes vinculadas a la autoridad (A: 1-3, B: >3).
7. **Paginación accesible**: incluir siempre `<nav aria-label="Paginación">` y enlaces `aria-current="page"` al ítem activo.
8. **Idioma**: `lang="es"` en `<html>`. Si hay contenido en otra lengua, envolver con `lang="en"` etc.
9. **CDN**: si se usa `https://cdn.www.gov.co/layout/v5/all.css`, fijar por `integrity` y `crossorigin` (SRI).
10. **Personalización tipográfica**: Nunito Sans para títulos, Verdana para cuerpo. No sustituir sin justificación visual.

### 6.12.6 Snippet de página shell completa (lista para v1)

```html
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Mi Entidad — Sede Electrónica</title>
  <meta name="description" content="Sede electrónica oficial de Mi Entidad. Trámites, servicios, transparencia y participación." />
  <link rel="stylesheet" href="https://cdn.gov.co/layout/v5/govco-9.2.css" />
</head>
<body>
  <a class="sr-only sr-only-focusable" href="#main-content">Saltar al contenido principal</a>

  <!-- 1. Barra superior -->
  <!-- 2. Cabecera con buscador + menú + apps -->
  <!-- 3. Barra accesibilidad -->

  <main id="main-content" role="main">
    <!-- Banner de accesibilidad -->
    <!-- Contenido por sección (Home / Trámites / Participa / Transparencia) -->
  </main>

  <!-- 4. Pie de página institucional -->
  <!-- 5. Volver arriba -->

  <script src="https://cdn.gov.co/layout/v5/script.js" defer></script>
</body>
</html>
```

## 6.13 Flujo de un trámite (ejemplo)

```mermaid
flowchart TD
    A[Ciudadano llega a la sede] --> B{¿Conoce el trámite?}
    B -- Sí --> C[Busca por nombre]
    B -- No --> D[Navega por categoría]
    C --> E[Ficha del trámite]
    D --> E
    E --> F[Lee requisitos]
    F --> G[Inicia sesión con<br/>Carpeta Ciudadana Digital]
    G --> H[Autollenado de datos]
    H --> I[Diligencia formulario]
    I --> J{¿Pago?}
    J -- Sí --> K[PSE]
    J -- No --> L[Firma electrónicamente]
    K --> L
    L --> M[Envía solicitud]
    M --> N[Recibe número de radicado]
    N --> O[Recibe notificaciones]
    O --> P[Descarga respuesta]
    P --> Q[Evalúa la experiencia<br/>Califica]
```

## Referencias

- Sección 1 · Marco normativo (`01-marco-normativo.md`) — arts. 8, 9, 10, 13, 14, 15, 16, 17 del Decreto 2106/2019.
- Sección 2 · Diseño (`02-diseno.md`) — CAG-01…CAG-34, Kit UI 9.2, layout-govco v5.
- Sección 3 · Accesibilidad (`03-accesibilidad.md`) — WCAG 2.1 AA obligatorio, WCAG 2.2 recomendado, Resolución 1519/2020.
- Sección 4 · Seguridad (`04-seguridad.md`) — SEG-001…SEG-018 + 24 criterios complementarios (RN, RT, RH, RA, RC, BAK).
- Sección 5 · Funcionalidad (`05-funcionalidad.md`) — FUN-001…FUN-060 + 14 derivados.
- Repositorio público del Kit UI: https://gitlab.com/govco/layout-govco/-/tree/v5
- Documentación oficial del Portal Único: https://www.gov.co/

---

## Seguimiento de avance (verificado el 2026-12-03)

> Esta sección se añadió al final; **no modifica ninguna línea anterior** del plan. Marca cada paso con lo realmente comprobado en
> `origin/develop` (`0dff039`) y en `https://staging.santamarta.gov.co`, con el navegador integrado, `curl` y `axe-core`.
>
> **Leyenda:** ✅ cumplido y verificado · 🟡 parcial · ❌ no cumplido o no implementado · ❓ no verificable desde el repositorio ni desde
> staging (es un acta, un acuerdo o un entregable de la organización: hay que aportar el documento).

### Fase 0 — Definición y aprobación del alcance

| Paso | Estado | Evidencia |
|---|---|---|
| 0.1 | 🟡 | El catálogo existe y tiene 123 trámites cargados (`/api/v1/tramites`, total 123). La hoja de cálculo con el scoring MoSCoW no está en el repositorio. |
| 0.2 | ❓ | No hay listado priorizado de 5 a 10 trámites v1. Staging publica los 123 como ficha informativa. |
| 0.3 | ❓ | Las Secciones 1 y 4 describen Habeas Data como marco normativo; no hay matriz «dato ↔ habilitación legal» propia del proyecto. |
| 0.4 | ❓ | Acta de inicio firmada: no está en el repositorio. |
| 0.5 | ❓ | Comunicación interna: no verificable. |

### Fase 1 — Kickoff normativo y casos de uso

| Paso | Estado | Evidencia |
|---|---|---|
| 1.1 | ❓ | Matriz trámite ↔ artículo del Decreto 2106/2019: no existe como entregable del proyecto (solo el marco de la Sección 1). |
| 1.2 | ❓ | Boceto del journey ciudadano: no está en este repositorio. |
| 1.3 | ❓ | Historias de usuario por trámite: no están en el repositorio (existe el PDF de criterios de aceptación de funcionalidad). |
| 1.4 | 🟡 | ADR 0001 a 0011 en `docs/adr/`. Arquitectura: API Laravel + Nuxt (sitio) + Vue (panel) + PostgreSQL. La autenticación con Carpeta Ciudadana Digital **no está integrada** (el sitio solo enlaza a `carpetaciudadana.gov.co`). |
| 1.5 | 🟡 | `ci.yml` y `despliegue.yml`; CI en verde en los PR recientes; staging operativo. El entorno de producción no está activo (el trabajo de producción del despliegue se omite). |
| 1.6 | ❌ | El certificado de staging lo emite Google Trust Services (CN=WE1, validación de dominio), vigente hasta 2027-02-14. **No es EV.** TLS 1.2+ y HSTS sí están (`max-age=63072000; includeSubDomains; preload`). |

### Fase 2 — Diseño UX + maquetación con Kit UI 9.2

| Paso | Estado | Evidencia |
|---|---|---|
| 2.1 | 🟡 | Hay evidencia parcial (`docs/kit-ui-estados-cubiertos.md`, ADR 0003). El «informe de brechas» formal contra la paleta no está como documento. |
| 2.2 | ✅ | Pie de página con la sede principal, dirección, horario, conmutador, línea gratuita, línea anticorrupción, correos institucional y de notificaciones judiciales, redes y enlaces legales (versión de 1 a 3 sedes; `/sedes` publica 1 sede). |
| 2.3 | ✅ | Barra superior GOV.CO, logo de la Alcaldía, buscador y menú principal con **exactamente 7 ítems** (Inicio, Transparencia, Atención, Participa, Nuestra Entidad, Normativa, Noticias). |
| 2.4 | ✅ | El panel de accesibilidad abre y funciona: texto 100 % a 125 % (`zoom: 1.25` en `<html>`), contraste normal, alto contraste (clase `contraste-govco`), invertido y escala de grises, espaciado, dislexia, resaltar enlaces, guía de lectura y detener animaciones; «Restablecer todo» devuelve a 100 %. Anuncia los cambios con `role=status`. |
| 2.5 | ✅ | Cargan Home, `/tramites`, `/participa`, `/transparencia`, `/noticias` y `/sedes`, cada una con un `h1` y migas. |
| 2.6 | 🟡 | Existen `/realizar-una-peticion` (formulario de 20+ campos, 10 obligatorios, con anexos) y `/seguimiento` (campo «Código de seguimiento»). **No hay login ciudadano ni panel de autogestión** (ver S4). |
| 2.7 | 🟡 | `axe-core` (WCAG 2.0, 2.1 y 2.2 A y AA) sin violaciones en 5 páginas públicas y 3 de F3, en 1280, 375 y 320 px; hay pruebas con axe en 23 archivos de prueba. Tamaño táctil ≥ 44 px: no medido. Checklist firmado: ❓. |
| 2.8 | ❓ | Acta de aprobación del kit visual: no verificable. |

### Fase 3 — Construcción

| Sprint | Estado | Evidencia |
|---|---|---|
| S1 | 🟡 | Shell navegable (cabecera, barra superior, pie, accesibilidad) ✅. Login con Carpeta Ciudadana ❌. |
| S2 | ✅ | `/tramites`: «Mostrando 1 a 10 de 123 resultados», paginación, buscador interno y migas `Inicio > Trámites y servicios`. El buscador predictivo del encabezado (`role=combobox`) muestra 6 sugerencias al escribir «certificado». |
| S3 | 🟡 | La ficha de trámite tiene 10 secciones (proceso, quién, requisitos, pasos, documentos, dónde, estado, resultado, norma, valoración). Formulario con validaciones: `/realizar-una-peticion`. **CAPTCHA: no existe** (límite de peticiones por IP sí). La ficha no es un formulario dinámico de captura. |
| S4 | ❌ | `carpeta`, `citas`, `notificaciones` y otros módulos del panel usan `EnConstruccionView` (marcador). No hay panel de autogestión del ciudadano. |
| S5 | ❌ | No hay pagos PSE ni correo certificado implementados. |
| S6 | 🟡 | Transparencia ✅ (carga con su menú y páginas de la matriz ITA) y Noticias ✅ (9 por página con paginación). Participa 🟡: publica «Mecanismos de participación» y «Portales»; **no hay foros ni encuestas**. |
| S7 | 🟡 | Rate limiting ✅ (`x-ratelimit-limit: 300`), HSTS ✅, `nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy` y `Permissions-Policy` ✅, copias de seguridad documentadas (`docs/copias-de-seguridad.md`) ✅. **La CSP está solo en modo informe** (`content-security-policy-report-only`), no se aplica. |
| S8 | 🟡 | axe sin violaciones (ver 2.7) y navegación por teclado probada en el panel. **Sin lector de pantalla real** (NVDA o VoiceOver). |

### Fase 4 — Accesibilidad y seguridad integradas

| Paso | Estado | Evidencia |
|---|---|---|
| 4.1 | 🟡 | `axe-core` ✅ (informes en `docs/sdd/auditorias/`). Revisión manual con NVDA o VoiceOver ❌. |
| 4.2 | 🟡 | Se ejecutó con la etiqueta `wcag22aa` sin violaciones; el tamaño de objetivo 24×24 px y la reautenticación no tienen informe propio. |
| 4.3 | ❌ | No hay SAST (SonarQube, Semgrep, CodeQL) ni DAST (OWASP ZAP) en `.github/workflows/`. |
| 4.4 | ❓ | Pentesting externo: no hay informe. |
| 4.5 | ✅ | Pie de página verificado en staging (entidad, dirección, teléfonos, correos, términos, privacidad, datos personales, cookies, derechos de autor, accesibilidad). Falta el acta firmada. |
| 4.6 | ❓ | La Sección 4 describe la política; no hay plan de respuesta a incidentes con roles asignados. |

### Fase 5 — Pruebas funcionales, accesibilidad y seguridad

| Paso | Estado | Evidencia |
|---|---|---|
| 5.1 | ❌ | Las pruebas existen y pasan (backend 1347, panel 854, sitio 1223 en la última corrida), pero **la cobertura no se mide** (`coverage: none` en el CI): no se puede afirmar ≥ 70 %. |
| 5.2 | ❓ | Sesiones exploratorias con usuarios piloto: sin reporte. |
| 5.3 | ❌ | Sin pruebas de carga (≥ 500 usuarios concurrentes): no hay herramienta ni reporte. |
| 5.4 | ❓ | UAT firmado: no verificable. |
| 5.5 | 🟡 | La sonda de disponibilidad (`sonda.yml`, cada 15 minutos) y el CI cubren parte del smoke test; el checklist de go-live firmado es ❓. |

### Fase 6 — Piloto, despliegue y transferencia

| Paso | Estado | Evidencia |
|---|---|---|
| 6.1 | ❌ | No hay piloto ni métricas de uso. |
| 6.2 | ❌ | Sin go-live: el trabajo de producción del despliegue se omite. |
| 6.3 | ❓ | Capacitación de operaciones: sin material ni acta (existen `docs/despliegue-secretos.md` y `docs/entorno-local.md`). |
| 6.4 | ❓ | Documento de handover: no existe. |
| 6.5 | ❓ | Acta de cierre: no verificable. |

### Backlog MoSCoW (6.9)

| Prioridad | Historia | Estado |
|---|---|---|
| Must | Catálogo de trámites v1 | ✅ |
| Must | Autenticación con Carpeta Ciudadana Digital | ❌ |
| Must | 5-10 trámites completos en v1 | ❓ (hay 123 fichas informativas, ninguno con flujo completo en línea) |
| Must | Cabecera + barra de accesibilidad + pie Kit UI | ✅ |
| Must | TLS 1.2+, CSP/HSTS, rate limiting | 🟡 (TLS, HSTS y rate limiting ✅; CSP solo en modo informe) |
| Should | Buscador predictivo | ✅ |
| Should | Panel de autogestión del ciudadano | ❌ |
| Should | Pagos PSE | ❌ |
| Should | Notificaciones por correo certificado | ❌ |
| Should | Soporte multi-idioma (lengua de señas, lenguas indígenas) | 🟡 (banner y enlace a videollamadas en lengua de señas colombiana; sin lenguas indígenas) |
| Could | App Gallery (apps GOV.CO en cabecera) | ✅ («Abrir aplicaciones y servicios») |
| Could | Carrusel en Home | ✅ (5 diapositivas, con control de reproducción) |
| Won't | Firma electrónica avanzada | — (fuera de v1) |

### Resumen

| Estado | Cantidad |
|---|---|
| ✅ | 11 |
| 🟡 | 16 |
| ❌ | 12 |
| ❓ | 16 |

Los conteos incluyen los pasos de las Fases 0 a 6, los ocho sprints y las trece historias del backlog (56 filas; 1 fuera de v1 sin estado).

## 6.14 Estado de ejecución verificado (auditoría 2026-12-04)

> **Marcado aditivo.** Esta sección no modifica ni reescribe el contenido anterior: solo registra,
> paso por paso, qué existe hoy en `/home/sacunapolo/Documentos/sede` con evidencia verificable.
> Leyenda: **HECHO** = entregable localizado y contrastado; **PARCIAL** = existe una parte, falta
> el entregable completo o su verificación; **NO EJECUTADO** = no hay evidencia; **NO VERIFICABLE**
> = el artefacto no es accesible desde este entorno.

**Límite de esta pasada:** el entorno no tiene PHP, Node, PostgreSQL ni Docker
(`command -v php|node|psql|docker` → ausentes), por lo que **no se ejecutaron** pruebas, migraciones
ni seeders. La validación fue estática (código, contrato, CI, documentos) más una comprobación HTTP
de staging (`https://staging.santamarta.gov.co/` → 200). `gentle-sdd-verify` **no está instalado**
(no existe binario; los `archive-report.md` de F1 y F2 lo declaran: «gentle-ai 5.1.0 no expone el
comando nativo `sdd-status`»).

### Fase 0 — Definición y aprobación del alcance

| Paso | Estado | Evidencia verificada / brecha |
|---|---|---|
| 0.1 Inventario y scoring MoSCoW de trámites | **NO EJECUTADO** | Solo existe el catálogo SUIT (`backend/database/datos/tramites-0043-suit.json`) y `TramiteSeeder`; no hay hoja de scoring. |
| 0.2 Selección de 5-10 trámites v1 | **NO EJECUTADO** | No hay listado priorizado ni acta de alcance. |
| 0.3 Matriz «dato ↔ habilitación legal» (Ley 1581) | **NO EJECUTADO** | No hay matriz; solo referencias genéricas en `docs/Sección 1` y `docs/Sección 4`. |
| 0.4 Acta de inicio firmada | **NO EJECUTADO** | No existe acta de inicio. La única acta es de cierre de F1 (`docs/sdd/archive/2026-12-01-f1-entidad-dependencias/acta-cierre-fase1.md`). |
| 0.5 Publicación del alcance en intranet | **NO VERIFICABLE** | Sin evidencia documental ni captura. |

### Fase 1 — Kickoff normativo y casos de uso

| Paso | Estado | Evidencia verificada / brecha |
|---|---|---|
| 1.1 Matriz trámite ↔ artículo (Decreto 2106/2019) | **PARCIAL** | `docs/investigacion/informe-requisitos-obligatorios.md` mapea requisitos a secciones, no trámite por trámite. |
| 1.2 Journey del ciudadano | **PARCIAL** | El flujo se describe en `docs/verificacion-entidad-dependencia-2026-11-29.md`; no hay entregable de journey independiente. |
| 1.3 Criterios FUN / historias por trámite | **PARCIAL** | Existen specs SDD de F1-F3 (`docs/sdd/specs/`); no hay historias FUN por trámite v1. |
| 1.4 ADR de arquitectura | **HECHO** | `docs/adr/README.md` → ADR-0001 (Laravel 13 + Vue 3 + PostgreSQL 18 + API REST). |
| 1.5 Repositorio, CI/CD y entornos | **HECHO** | `.github/workflows/ci.yml` con 8 trabajos; staging responde 200; `docs/entorno-local.md`. |
| 1.6 Certificado TLS EV | **PARCIAL** | TLS en staging vía Cloudflare; el certificado EV no está evidenciado y el TLS a la base está apagado en staging (`docs/adr/0004…`, `docs/verificacion-fase-0a-2026-11-17.md:31-32`). Producción aplazada (D-12). |

### Fase 2 — Diseño UX + maquetación con Kit UI 9.2

| Paso | Estado | Evidencia verificada / brecha |
|---|---|---|
| 2.1 Auditoría de branding vs paleta Gov.co | **PARCIAL** | `docs/kit-ui-licencia-tipografias.md` y `docs/kit-ui-estados-cubiertos.md`; no hay informe de brechas de marca. |
| 2.2 Decisión versión A/B del pie | **PARCIAL** | `sitio/app/components/govco/PiePaginaGovco.vue` implementado; no hay decisión A/B documentada. |
| 2.3 Cabecera (barra superior, logo, buscador, menú) | **HECHO** | `BarraSuperior.vue`, `CabeceraGovco.vue`, `BuscadorGovco.vue`, `MenuNavegacionGovco.vue`. |
| 2.4 Barra de accesibilidad | **HECHO** | `BotonAccesibilidad.vue`, `PanelAccesibilidad.vue`. |
| 2.5 Plantillas Home, Trámites, Participa, Transparencia, Noticias, Sedes | **HECHO** | `sitio/app/pages/`: `index`, `tramites/index`, `participa/index`, `transparencia/index`, `noticias/index`, `sedes`. |
| 2.6 Plantillas login, formulario, seguimiento, autogestión | **PARCIAL** | Existen formulario (`realizar-una-peticion.vue`), seguimiento (`seguimiento.vue`) y login de panel; no hay panel de autogestión ciudadana. |
| 2.7 Revisión de accesibilidad de mockups | **PARCIAL** | `docs/revision-movil.md` y `kit-ui-estados-cubiertos.md`; no hay checklist firmado de contraste/foco/táctil. |
| 2.8 Aprobación del kit visual | **NO VERIFICABLE** | Sin acta ni evidencia de aprobación. |

### Fase 3 — Construcción (sprints S1-S8)

| Sprint | Estado | Evidencia verificada / brecha |
|---|---|---|
| S1 Bootstrap, CI, shell, login CCD | **PARCIAL** | Shell y CI hechos; el login es de panel con Sanctum, no con Carpeta Ciudadana Digital (solo enlaces informativos en `barra-superior`). |
| S2 Catálogo, buscador, paginación, migas | **HECHO** | `tramites/index.vue`, `buscar.vue`, `PaginacionGovco.vue`, `MigaDePanGovco.vue`. |
| S3 Detalle, formulario, validaciones, CAPTCHA | **PARCIAL** | Detalle (`tramites/[slug].vue`) y formulario PQRSD (`realizar-una-peticion.vue`) con validaciones; no se localizó CAPTCHA (búsqueda de `captcha|honeypot` sin resultados). |
| S4 Panel de autogestión ciudadana | **NO EJECUTADO** | No hay autenticación ni panel de ciudadano. |
| S5 Pagos PSE y notificaciones certificadas | **NO EJECUTADO** | Sin integración PSE ni correo certificado. |
| S6 Transparencia, Participa, Noticias | **PARCIAL** | Rutas y páginas existen; las secciones de transparencia son plantillas y varias quedan vacías (hallazgo X-01 de `15_Diseno_Frontend`). |
| S7 Endurecimiento (cabeceras, CSP, rate limit, logs, copias) | **PARCIAL** | `CabecerasDeSeguridad.php` (CSP/HSTS/X-Frame-Options), `docs/copias-de-seguridad.md`; no se verificó rate limiting en esta pasada. |
| S8 Hardening de accesibilidad e i18n | **PARCIAL** | Correcciones de accesibilidad recientes; no hay i18n ni auditoría con lector de pantalla. |

### Fase 4 — Accesibilidad y seguridad integradas

| Paso | Estado | Evidencia verificada / brecha |
|---|---|---|
| 4.1 Auditoría WCAG 2.1 AA (axe + NVDA/VoiceOver) | **PARCIAL** | `axe-core` y `@axe-core/playwright` están instalados, pero no hay ejecución por página ni informe con lector de pantalla. La «Puerta visual» de CI es Playwright de regresión visual. |
| 4.2 Auditoría WCAG 2.2 | **NO EJECUTADO** | No hay informe de criterios nuevos. |
| 4.3 SAST + DAST | **PARCIAL** | CI ejecuta SCA (`composer audit`, auditoría npm) y PHPStan/Pint; **no** hay Semgrep/SonarQube ni OWASP ZAP. |
| 4.4 Pentesting externo | **NO EJECUTADO** | Sin informe ni evidencia. |
| 4.5 Verificación del pie institucional | **PARCIAL** | Componente implementado; no hay captura ni acta. |
| 4.6 Política de respuesta a incidentes | **NO EJECUTADO** | Solo se menciona en las secciones normativas; no hay plan con roles. |

### Fase 5 — Pruebas funcionales, accesibilidad y seguridad

| Paso | Estado | Evidencia verificada / brecha |
|---|---|---|
| 5.1 Regresión automatizada ≥ 70 % | **PARCIAL** | Panel y sitio tienen umbrales altos en `vitest.config.ts`; el backend corre con `coverage: none` en CI, así que no se mide el 70 %. |
| 5.2 Pruebas exploratorias | **NO EJECUTADO** | Sin reporte. |
| 5.3 Carga ≥ 500 concurrentes | **NO EJECUTADO** | Sin k6/Artillery/JMeter ni reporte. |
| 5.4 UAT firmada | **NO EJECUTADO** | Sin acta. |
| 5.5 Smoke en staging + checklist de go-live | **PARCIAL** | Hay despliegue y sonda (`deploy/`, `.github/workflows/sonda.yml`); no hay checklist de go-live firmado. |

### Fase 6 — Piloto, despliegue y transferencia

| Paso | Estado | Evidencia verificada / brecha |
|---|---|---|
| 6.1 Piloto cerrado 50-100 usuarios | **NO EJECUTADO** | Sin métricas ni reporte. |
| 6.2 Go-live canary | **NO EJECUTADO** | Producción aplazada (D-12); solo staging. |
| 6.3 Capacitación al equipo de operaciones | **NO EJECUTADO** | Sin material ni acta. |
| 6.4 Transferencia y matriz de escalamiento | **NO EJECUTADO** | Sin handover. |
| 6.5 Cierre y retrospectiva | **NO EJECUTADO** | Sin acta. |

### Resumen del marcado

| Estado | Pasos |
|---|---|
| **HECHO** | 6 |
| **PARCIAL** | 18 |
| **NO EJECUTADO** | 17 |
| **NO VERIFICABLE** | 2 |
| **Total** | 43 |

**Colisión de planes detectada (no corregida en este archivo):** estas fases F0-F6 son un plan
genérico de proyecto y **no** coinciden con las fases ejecutadas del ciclo SDD (`f1-entidad-dependencias`,
`f2-roles-permisos-menus`, `f3-usuarios-servidores`) ni con el plan rector v3.5 (F0-F8). El proyecto
real sigue el plan v3.5; este documento debe declarar esa correspondencia antes de usarse como
fuente de verdad de ejecución.
