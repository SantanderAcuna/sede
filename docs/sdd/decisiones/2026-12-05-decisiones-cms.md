# Decisiones de José — CMS editorial (F7) y orden del dominio de transparencia

**Fecha:** 2026-12-05
**Cambio:** `f7-cms-editorial` (especificación en `docs/sdd/specs/f7-cms-editorial.md`)
**Base documental:** ADR-004 (CMS propio en el esquema `cms`), D-10, D-11, D-17, D-18, `14_CMS_Laravel/*`,
`04_BD_PostgreSQL18/*`, `docs/plan-modulos-transparencia.md`, memoria de José (`arquitectura-capas-service-repository`,
`planes-y-archivos-en-docs`, `verificar-todo-sin-inferir`, `responder-en-espanol`) y catálogo de preferencias P-013, P-096.

## Lo que pidió José (texto literal)

- «debemos contruir el modulo completo de cms y despues ita»
- «adiconal el panel debe estar con rutas coherentes y demas»
- «desde el cms se manejaroan las publicaiones, noticias normativam y demas que algunos ya estan construidos»
- «ojo es muy importante que revises la memoria» (de Claude)
- «el cms cmaneje todo el contenido que se publica completo sin exepciones , esto es un cms profesional ycompleto»
- Modelo de datos: «1 pero tambien debe hacerce en panel y sitio»
- Flujo editorial: «1 pero adiconal nuevamente organiza y escribe esta decion en el douemnto que corresponde para
  hacer y cumplir todo» y el estándar de revisión integral con rigor PhD, QA-UI, Clean Code, SOLID, Ley 1712 y
  `gentle-sdd-verify`.
- Antes: «este [/panel/mfa] lo dejamos de ultimo cuando ya este construido y yo decida» y «no puede faltar ningun
  modulo de transparencia».

## Decisiones

| ID | Pregunta | Decisión | Razón |
|---|---|---|---|
| **D-24** | ¿Qué modelo de datos usa el CMS? | **El esquema `cms` del paquete completo (57 tablas, 10 vistas), construido en las tres capas: base de datos, API, panel y sitio.** Se migran las tablas actuales de `public` (noticias, carrusel, políticas, menús, pie, entidad, `file_media`) y se retiran al terminar. | ADR-004 y D-10. El CMS no es solo el esquema: sin panel de edición y sin sitio que lo lea no administra nada. |
| **D-25** | ¿En qué orden se construye? | **CMS (F7) primero y después ITA; los módulos de transparencia (F9 a F13) vienen después de ambos.** `/panel/mfa` queda para el final, cuando todo esté construido y José decida. | Confirma D-11 («se prioriza núcleo + CMS; dominios ITA después») y el plan 16, donde F9 a F13 dependen de F7. Sustituye la decisión del 2026-12-05 de avanzar sin F7. |
| **D-26** | ¿Cómo se construye dentro de F7? | **Cimientos primero**, por fases con su PR y aprobación de José entre fase y fase: F7.1 esquema; F7.2 núcleo editorial; F7.3 mediateca; F7.4 lectura pública y sitio; F7.5 panel base; F7.6 panel de módulos; F7.7 migración de lo existente; F7.8 páginas fijas del sitio; F7.9 flujo editorial en los módulos propios; F7.10 verificación integral. | P-013 y P-096: la fase siguiente no inicia sin aprobación explícita. |
| **D-27** | ¿Cómo se ordenan las rutas del panel? | **Por dominio**: `/contenido` (CMS), `/transparencia`, `/entidad`, `/servicios` y `/administracion`. Las rutas actuales redirigen a las nuevas. El menú lateral se reorganiza por dominio y conserva la correspondencia con la matriz ITA. | Hoy las rutas mezclan `contenido/`, `contenidos/`, `configuracion/`, `transparencia/` y `tramites`; son incoherentes. |
| **D-28** | ¿Qué flujo editorial lleva el CMS? | **El completo de 7 estados** (borrador, en revisión, aprobado, programado, publicado, retirado, archivado), con los roles `editor`, `revisor`, `aprobador` y `administrador_contenido` (D-18), publicación programada, motivo obligatorio al retirar, versiones inmutables y permisos por sección. | Es el «CMS profesional y completo» que pide José; el diseño del paquete ya lo define con 12 transiciones. |
| **D-29** | ¿Qué contenido gestiona el CMS? | **Todo el contenido que se publica, sin excepciones**: páginas y bloques, menús, pie, avisos, redirecciones, noticias, carrusel, políticas, datos de la entidad, mediateca, formularios, apariencia, micrositios y las páginas que hoy están escritas en el código del sitio (normativa, atención, accesibilidad, participa, servicios, portales). Los documentos de transparencia y la normativa se publican desde él. | «sin exepciones». Un contenido que siga en el código obliga a un despliegue para cambiarlo. |
| **D-30** | ¿Con qué estándar se revisa cada entrega? | **El de `docs/sdd/criterios-de-revision-integral.md`** (revisión integral con QA-UI, accesibilidad, usabilidad, Clean Code, SOLID, Ley 1712, `gentle-sdd-verify` y trazabilidad), aplicado a cada fase de F7. | Pedido por José para «hacer y cumplir todo». |
| **D-31** | ¿Qué reglas de construcción aplican? | **Controller → FormRequest → Service → Repository → Model con contratos e implementaciones; seguimiento y planes en `docs/` y en español; todo verificado contra el código; conversación en español.** | Memoria de José. |

## Decisiones tomadas al cerrar F7.1 (2026-12-05)

Respuestas de José a las tres preguntas sobre cómo queda el CMS.

| ID | Pregunta | Decisión | Razón y efecto |
|---|---|---|---|
| **D-32** | ¿Cómo se relacionan con el CMS los datos estructurados (trámites, servidores, dependencias, documentos, normativa)? | **Módulos propios con el mismo flujo.** Siguen en `/entidad`, `/servicios` y `/transparencia` con sus tablas y validaciones, se publican con el flujo de 7 estados, los roles editoriales y la auditoría del CMS, y el CMS los coloca en páginas con bloques de lista, documento o formulario. Un solo mapa del sitio, menús y redirecciones. | No se migran esos datos. Obliga a una fase de integración del flujo editorial en cada módulo propio (F7.9). Respeta «sin excepciones» en la publicación, no en el almacenamiento. |
| **D-33** | ¿Cómo se revisa un borrador? | **Vista previa dentro del panel.** | Se dibuja una simulación en el panel, no un enlace al sitio. Riesgo declarado: puede diferir de lo que muestra el sitio y hay dos renderizados que mantener; se mitiga reutilizando la misma estructura de bloques y comparando contra staging en la verificación integral (F7.10). |
| **D-34** | ¿Qué idiomas se activan? | **Solo `es-CO`, con la estructura lista.** | Las versiones por idioma ya existen en el modelo (`cms.idioma` trae `es-CO`, `es`, `en-US` y `pt-BR`); activar otro idioma después no exige migrar nada. El panel y el sitio no llevan selector de idioma en F7. |

## Decisión al abrir F7.2 (2026-12-05)

| ID | Pregunta | Decisión | Razón y efecto |
|---|---|---|---|
| **D-35** | ¿Cómo se asignan los roles editoriales? | **Spatie para abrir la pantalla y rol editorial por sección.** Los permisos de Spatie (módulo × acción) abren las pantallas del CMS; el rol editorial (`editor`, `revisor`, `aprobador`, `administrador_contenido`) se asigna por usuario y por página raíz en `cms.permiso_seccion`. El rol `admin` de Spatie actúa como administrador de contenido en todo el sitio. | Cumple RF-CMS-10 (permisos por sección) y D-18. La aplicación comprueba el rol mínimo de cada transición (`cms.transicion_estado.rol_editorial_id`), que la base no comprueba, buscando el rol del usuario en la sección de la página y en sus ancestros. |

## Relación con decisiones anteriores

- **D-17** (menú en `public.menus` hasta F7 y `cms.menu` en F7): se activa; F7.7 hace la conversión.
- **D-18** (roles editoriales en F7): se activa en F7.2.
- **D-20** (fuente de los datos migrados: la base real de staging y no el `cms.menu` de prueba del paquete): se mantiene.
- **Decisión del 2026-12-05 en `docs/plan-modulos-transparencia.md`** («avanzar sin F7»): queda sin efecto por D-25.
