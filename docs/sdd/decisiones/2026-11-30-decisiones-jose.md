# Decisiones de José — 2026-11-30

Fuente: respuestas al formulario de decisiones de la Fase 1 (turno 2026-11-30).

| # | Decisión | Respuesta | Consecuencia |
|---|---|---|---|
| D-10 | Arquitectura de BD | **Opción 2: adoptar los 24 esquemas** y aplicarla **en las migraciones de Laravel 13** | Las tablas nuevas van a `ent`, `ref`, `cms`, etc.; `public.users` se conserva. Las migraciones crean esquemas, mueven/renombran tablas y mantienen la compatibilidad. |
| D-11 | Alcance inmediato | F0-F8 (implícito en la construcción de F1) | Se prioriza núcleo + CMS; dominios ITA después. |
| D-12 | Entornos | **Solo staging por ahora; producción aplazada** | No se aprovisiona droplet nuevo todavía. |
| D-14 | Contenido oficial | **Lo hace el Lead**: el contenido oficial está en `https://www.santamarta.gov.co/` | Se extrae, normaliza y carga desde el sitio oficial; nada de contenido inventado. |
| DIVIPOLA | Fuente del catálogo DANE | **Archivo del equipo**: `/home/sacunapolo/Descargas/DIVIPOLA_CentrosPoblados.xlsx` (octubre 2026) | T9 valida 33 departamentos y 1.122 municipios antes de cargar. |
| Ficha F1 | Aprobación de fase | **Aprobado el alcance verificado**; el Lead redacta la ficha | Merge condicionado a suite completa y staging. |

Agentes: solo **Claude** (cuando su cuota se restablezca). Kimi, Qwen y OpenCode quedan excluidos por decisión del 2026-11-30.
