# Estructura real de la Alcaldía de Santa Marta en la BD

Objetivo: sembrar dependencias, responsables, contactos y jerarquía reales desde santamarta.gov.co; el sitio las lee
de la API (sin datos en el código). Rama: `fix/directorios-referencia-monteria`. Entrega: sin commits hasta que el
usuario lo autorice. Pruebas: `php artisan test` (backend), `vitest` (sitio).

## Specs

- S1 — «extrae la informacion delas dependencias , sus responsables con toda su informacion , adcional esta la
  estructura del organigrama extrae la informacion y llena los seder para que se pueda estar alineados con la
  informacion real de la alcaldia de santa marta». Fuentes: https://www.santamarta.gov.co/gabinete,
  https://www.santamarta.gov.co/dependencias, https://www.santamarta.gov.co/organigrama.
- S2 — «es importante que la informacion que esta viene del backend y esta en la bd , paraq wue cada vez que se
  actualice la informacion este ay¿tualizada de una vez , no debe haver informacion en el codigo».
- S3 — Decisión del usuario (2026-12-02): INDETUR, INRED, DADSA, SETP, EDUS y ESSMAR se cargan como «Entidades
  adscritas» (`ent.entidad` con `entidad_padre_id` = Alcaldía), no como dependencias de la Alcaldía.
- S4 — Los trámites ya vinculados (91 de 123) no pierden su dependencia: se actualizan las filas existentes por id.
- Supuesto A1 — En conflictos entre fuentes, nombre y cargo salen de /gabinete; correo y teléfono de las tablas de
  /organigrama. Cada conflicto queda en el informe.
- Supuesto A2 — Contenido de relleno (lorem ipsum) de la fuente no se siembra.
- S5 — «cada secretaria, dependnecia, debe tener una vista individual para mistrar su informacion , y no mostrarlos todos los datos en la vista».
- S6 — «que se muestre de una manera profesional , estetico , ui/ux, responsividad en todas las pantallas».
- S7 — «trata de usar siempre gabinete para los datos en caso de no estar los datos profundidaza y revisa nuevamente».
- S8 — «cada secretaria y dependencias tengan niveles y pertenzcan a una entidad o secretaria y se muestre en el organigrama de esa forma para que se vea como en el organigrama real».
- S9 — «solo deben estar las dependencias reales que existen en el link que te comparti de la alacaldia de santa marta , revisa la estructura , oren jerarquico y niveles y que deendencia pertence a cual y esta en la estructura».
- S10 — «investiga el codigo completo en develop , adiconala a esto debes reutilizar codigo , asi que revisa todo y mira como se puede organizar el codigo para cumplir todo lo que se deb cumplir pero tambien codigo limpio, solid».
- S11 — Migración aprobada por el usuario (2026-12-02): «Agrega a ent.dependencia: tipo, mision, vision, secciones (json), responsable_perfil (json) y fuente_url; y cambia la unicidad del nombre a (entidad, padre, nombre) para usar los nombres oficiales sin sufijo. Verifico up→down→up y que los trámites no pierdan su dependencia. La dirección y el horario van como contactos tipados, sin columnas.»
- Supuesto A3 — Sectores del organigrama oficial (Nivel de Coordinación) se modelan como dependencias de tipo `sector`; Protocolo y Gerencia de Ciudad cuelgan del Despacho (no figuran en el SVG; ubicación inferida de las tablas de JEFATURAS y del gabinete, declarada en `procedencia`).
- Supuesto A4 — Inspecciones, comisarías, alcaldías de localidad y Casa de Justicia solo están en el directorio de contacto (no en las tres páginas indicadas): no se cargan; «Alcaldía Local 1-3» heredadas del SUIT se retiran (reversible desde el panel).
- Supuesto A5 — Sin fotos (CSP `img-src 'self' data:`): avatar de iniciales.


## Tasks

| ID | Specs | Ruta | Estado | Evidencia |
|---|---|---|---|---|
| T1 | S2, S3 | inline | hecho | scope `Entidad::raiz()` en repositorio y controlador; 2 pruebas (RED→GREEN) |
| T2 | S1, S3, S4 | inline | hecho | `EstructuraOrganizacionalSeeder` + `estructura_organizacional.json` (64 dependencias, 6 adscritas); 7 pruebas |
| T3 | S4 | inline | hecho | `DependenciaDeTramite::nombresPosibles()`; `TramiteSeeder` busca nombre corto u oficial |
| T4 | S2 | inline | hecho | Pie de página lee `/identidad/footer` (`utils/pie.ts`); texto desactualizado de la petición corregido |
| T5 | S11 | inline | pendiente | Migración reversible + enum `TipoDependencia` + modelo/resource/request |
| T6 | S5, S10 | inline | pendiente | `GET /dependencias/{uuid}` por Controller→Service→Repository + contrato + deriva |
| T7 | S7, S8, S9 | inline | pendiente | Datos v2 (solo reales, niveles, sectores) + sembrador refactorizado + retiro de no oficiales |
| T8 | S11 | inline | pendiente | Panel: tipo, misión, visión, fuente en el formulario de dependencias |
| T9 | S5, S6, S10 | inline | pendiente | Sitio: `/dependencias` (índice resumido) y `/dependencias/{uuid}` (ficha), componentes compartidos, miga |
| T10 | S8 | inline | pendiente | Organigrama por niveles y tipos como el oficial |
| T11 | S6 | inline | pendiente | QA: axe, capturas en móvil/tablet/escritorio, puerta visual, suites |

## Log

- L1 (2026-12-02, usuario): «haz lo siguiente extrae la informacion delas dependencias , sus responsables con toda su
  informacion , adcional esta la estructura del organigrama extrae la informacion y llena los seder para que se pueda
  estar alineados con la informacion real de la alcaldia de santa marta , adiconal es importante que la informacion
  que esta viene del backend y esta en la bd , paraq wue cada vez que se actualice la informacion este ay¿tualizada de
  una vez , no debe haver informacion en el codigo»
- L2: fuentes leídas. /gabinete: 30 responsables. /dependencias: 27. /organigrama: 5 tablas (37 filas con correo y
  teléfono) y SVG oficial con 76 rótulos (jerarquía). Conflictos: Hacienda (gabinete «Gonzalo Martín Gutiérrez,
  Secretario de Hacienda» vs tabla «Gonzalo Gutierrez Diazgranados, Secretaria de Gobierno»); Comunicaciones (gabinete
  «Edgar José Salas Ballesteros» vs tabla «Karol Paola Dau Crespo»); Sierra sin nombre. Páginas de Hacienda y Sierra
  con lorem ipsum; página de dependencia de ESSMAR en 404.
- L3: riesgo detectado: `EntidadRepository::findFirst`, `findFirstConCatalogos`, `update` usan `Entidad::first()` sin
  orden; con entidades adscritas la API pública podría devolver otra entidad.
- L4: pie de página: dirección, horario, teléfonos y correos salían del código (respaldo D-0.4). Ahora vienen de la
  API; el respaldo queda solo si la API no responde. `FooterResource` expone `linea_gratuita`.
- L5: zoom del organigrama pasó de `transform: scale()` a `zoom`: con 67 nodos el primero dejaba un hueco enorme.
- L6: suite backend completa: ver informe; fallos de `LimitesPorRolTest` por la BD del entorno (`sede_f3_check` en vez
  de `sede_pruebas`), no relacionados con este cambio (por confirmar contra develop).
- L7 (2026-12-02, usuario): lanza askquestion; investiga el código completo en develop; reutilizar código, limpio y SOLID (ver S10, S11).
- L8: investigación del código: capas Controller→FormRequest→Service→Repository→Model con interfaces en `app/Contracts`; contrato `contract/openapi.yaml` es la fuente (prueba `DerivaDelContratoTest` exige ruta⇄operación); Enums en `app/Enums`; panel con formularios por configuración (`catalogos-logica.ts`); sitio: `fichaDeRuta`+middleware dan el título de la miga, `AcordeonGovco`, reglas de `sitio/AGENTS.md` (diseño lo aprueba José: autorizado en el chat para estas páginas; colores solo por token; un `<h1>`; sin `<main>`).
- L9 (2026-12-02, usuario): «Publiquemos el numero telefoo fijo de la alcaldia de santa marta, las depemdemcias que no
  tienen correos se llenan desde el apnel cuando se tegasn» → D8/D9: ningún móvil; fijo (605) 420 9600 como conmutador
  de la Alcaldía; correos faltantes desde el panel. «hasta confirmar» → D10: INRED, SETP e INDETUR sin dirección.
- L10 (2026-12-02, usuario, respuestas a las preguntas): PQRSD pasa a `dependencia_uuid` a la vez en API y sitio (D11);
  commits por unidad, sin push (D12); tipo = enum `TipoDependencia` + CHECK (D13); el `down` falla y lista los nombres
  repetidos sin tocar datos (D14). Detalle y evidencia: `docs/dependencias-alaldia.md` §14.7–§14.8 en `develop`.
- L11: correcciones antes de los commits: CHECK `ck_dependencia_tipo`; `down` con `exigirNombresUnicos()`; regla de
  unicidad por entidad y padre en `GuardarDependenciaRequest` (422 en vez de 500); `responsable_perfil` restringido a
  `formacion`, `experiencia` y `resumen`; campo `adscritas` de la ficha renombrado a `hijas`; `GET /dependencias/{uuid}`
  y esquemas de la ficha y del panel en el contrato (1.4.0); `v1.dependencias.show` en `LimiteLecturasPublicasTest`;
  PHPStan en 0. Pendiente: H16/H17/H28 (uuid en PQRSD y directorio), H18 (ContactoPublicable en el seeder), H19, H21,
  H22, H24, H26, datos v2, panel, ficha del sitio.
- L12 (2026-12-02, usuario): «se necesit aque el organigrama que se va a construir tenga esta estructura
  https://www.santamarta.gov.co/organigrama [...] las dependencias deben tener sus vistas independiendtes»; «en la
  alcaldia y su organigrama no aparece alaldias 1, 2 y 3 [...] todo debe ser igual»; hoja «DIRECTORIO ALCALDÍA 2026».
- L13: hecho: sectores y Consejo de Gobierno, nombres sin sufijo, PQRSD por `dependencia_uuid`, vistas
  `/dependencias/{uuid}`, `OrganigramaOficial`, retiro de Alcaldía Local 1-3 y Gerencia de Ciudad, correos,
  direcciones y horarios del directorio 2026. Pendiente: panel (tipo, misión, visión, fuente), misión/visión/secciones
  y perfiles en los datos, H24.
- L14 (2026-12-02, usuario, con captura del oficial): «debe quedar igual a este con las dependencias reales elimina del
  dataseeder que no existen y poner el organigrama con las filas y columnas que correponden de acuerdo al niver». →
  rejilla por niveles como el dibujo; se quita Oficina de Protocolo; sin fichas de persona ni ramas plegables en el
  dibujo (la persona queda en la vista propia); se conservan búsqueda y zoom.
