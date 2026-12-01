# Propuesta SDD — Fase 3: usuarios y servidores públicos

**Cambio:** `f3-usuarios-servidores`
**Fecha:** 2026-12-01
**Estado:** borrador · **pendiente de aprobación de José** antes de ejecutar
**Plan rector:** `claude/plan-correccion-bd-modulos-2026-11-13.md` §6 (Fase 3)
**Depende de:** F1 y F2 archivadas

## Por qué

F3 debe resolver tres necesidades distintas que hoy están mezcladas:

1. **Uso interno:** vincular `public.users` con la persona que presta el servicio, para responsables de dependencia, auditoría y permisos.
2. **Publicación 1.5:** directorio de servidores públicos, empleados y contratistas con los datos que exige la matriz ITA.
3. **Publicación 1.14:** hojas de vida de aspirantes, con su correo de comentarios.

El plan v3.5 también incluye `escalas_salariales`, pero su alcance no está decidido.

## Recomendación de José

Reutilizar el **SIGEP** de Función Pública como fuente oficial y colocar un enlace en el directorio, en lugar de duplicar el directorio completo en la sede.

## Hallazgo de la revisión del SIGEP (2026-12-01)

Se consultó la URL del buscador de hoja de vida del SIGEP para la Alcaldía Distrital de Santa Marta
(`entidadSeleccionado=0043`, `munSeleccionado=SANTA MARTA`). El servidor devolvió **HTTP 200** al
consultarlo con curl y agente de navegador; un navegador headless recibió **403** del WAF, lo que ya
indica una dependencia externa frágil.

La página devuelve **324 resultados** de la entidad y muestra, por persona:

- nombres y apellidos;
- tipo «Servidor Público»;
- entidad;
- correo institucional (en algunos registros);
- teléfono;
- ciudad y departamento.

**No muestra** en el listado: cargo, dependencia, tipo de vinculación detallado, escala salarial,
formación académica, experiencia laboral ni objeto/valor del contrato. Tampoco ofrece un enlace
individual visible a la hoja de vida por persona.

Conclusión: **el SIGEP no cumple por sí solo el ítem 1.5 del diseño** (`diseño-01` §5.5), que exige
cargo, dependencia, vinculación, correo, teléfono, escala salarial y, para contratistas, objeto y valor
del contrato. Puede usarse como **complemento oficial**, como ya recomendaba `diseño-01` M-10, pero
no como sustituto completo.

## Resultado esperado

Una ficha F3 que permita decidir, con evidencia:

- si el directorio 1.5 se construye con datos propios y enlace al SIGEP, o solo con enlace;
- si `escalas_salariales` entra en F3 o se difiere;
- qué modelo mínimo se implementa para usuarios internos y responsables.

## Fuera de alcance

- Construir el directorio completo de los 10 módulos de transparencia (F4–F7).
- Cargar datos personales reales de servidores sin revisión de privacidad.
- Duplicar la hoja de vida completa del SIGEP.
