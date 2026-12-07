/**
 * El sidebar sigue la matriz de trazabilidad en UN nivel (sección de la columna B → módulos) sin perder módulos.
 *
 * Lo que fija esta prueba, porque un refactor puede romperlo sin que falle nada más:
 *   · ningún módulo que ya existía desaparece al reorganizar (organizar no es borrar), y los que el Excel no
 *     nombra se reparten en la sección más afín;
 *   · las etiquetas no llevan la numeración de la matriz («1.», «1.1-1.3», «4.5-4.10»…);
 *   · ninguna ruta ni ninguna etiqueta se repite en el menú, y una sección no repite su nombre en su único módulo;
 *   · ninguna sección queda vacía, y la subsección de la matriz sin módulo sigue visible como «en construcción»;
 *   · cada módulo en construcción tiene ruta propia en el enrutador, con su título y permiso.
 * No sustituye la revisión visual.
 */
import { describe, expect, it } from 'vitest'

import { GRUPOS_NAVEGACION, MODULOS_EN_CONSTRUCCION, PREFIJO_EN_CONSTRUCCION } from '../src/config/navegacion'
import { permisoDeRuta } from '../src/config/permisos'
import enrutador from '../src/router/index'

/** Los módulos reales que había antes de reorganizar: todos deben seguir en el menú. */
const RUTAS_ESPERADAS = [
  '/entidad/datos', '/entidad/entes',
  '/entidad/dependencias', '/entidad/organigrama', '/entidad/contactos', '/entidad/sedes',
  '/entidad/servidores', '/entidad/servidores/alcaldes', '/entidad/servidores/secretarios', '/entidad/servidores/directivos', '/entidad/servidores/funcionarios', '/entidad/escalas', '/entidad/hojas-vida',
  '/contenido/politicas', '/transparencia/documentos', '/servicios/tramites', '/servicios/citas', '/servicios/notificaciones', '/servicios/pqrsd',
  '/contenido/noticias', '/', '/administracion/usuarios', '/administracion/roles', '/administracion/auditoria',
<<<<<<< HEAD
  '/contenido/paginas', '/contenido/medios', '/contenido/medios/imagenes', '/contenido/medios/documentos', '/contenido/menus', '/contenido/carrusel', '/transparencia',
=======
  '/contenido/paginas', '/contenido/medios', '/contenido/medios/imagenes', '/contenido/medios/videos', '/contenido/medios/documentos', '/contenido/menus', '/contenido/avisos', '/contenido/carrusel', '/transparencia',
>>>>>>> 6b0dcd0 (feat(panel): pantalla de avisos del sitio)
  '/reportes', '/asignacion', '/configuracion', '/carpeta', '/autenticacion',
  '/gestion-documental', '/sigmi', '/integraciones',
] as const

/** Las 16 secciones de la matriz (columna B), ya sin numeración, precedidas del Dashboard, que no es sección; «Mediateca» es el único grupo propio fuera de la matriz (sus tres vistas). */
const SECCIONES = [
  'Dashboard',
  'Accesibilidad web', 'Identidad visual y Portal Único del Estado', 'Mediateca', 'Información de la entidad',
  'Normativa', 'Contratación', 'Planeación, presupuesto e informes', 'Trámites', 'Participa',
  'Datos abiertos', 'Información para grupos de interés', 'Reporte de información específica',
  'Información tributaria', 'Atención y servicios a la ciudadanía', 'Sección de noticias',
  'Condiciones técnicas y de seguridad digital', 'Informes de solicitudes de acceso a información',
] as const

/** Dónde queda cada módulo que el Excel no nombra (la sección más afín; ajustable aquí y solo aquí). */
const UBICACION_FUERA_DEL_EXCEL: Record<string, string> = {
  '/configuracion': 'Información de la entidad',
  '/contenido/paginas': 'Identidad visual y Portal Único del Estado',
  '/contenido/menus': 'Identidad visual y Portal Único del Estado',
  '/contenido/avisos': 'Identidad visual y Portal Único del Estado',
  '/reportes': 'Planeación, presupuesto e informes',
  '/gestion-documental': 'Datos abiertos',
  '/sigmi': 'Reporte de información específica',
  '/integraciones': 'Reporte de información específica',
  '/asignacion': 'Atención y servicios a la ciudadanía',
  '/carpeta': 'Atención y servicios a la ciudadanía',
  '/administracion/usuarios': 'Condiciones técnicas y de seguridad digital',
  '/administracion/roles': 'Condiciones técnicas y de seguridad digital',
  '/administracion/auditoria': 'Condiciones técnicas y de seguridad digital',
  '/autenticacion': 'Condiciones técnicas y de seguridad digital',
  '/transparencia': 'Datos abiertos',
}

const items = GRUPOS_NAVEGACION.flatMap((grupo) => grupo.items)
const etiquetas = [...GRUPOS_NAVEGACION.map((grupo) => grupo.label), ...items.map((item) => item.label)]

describe('sidebar alineado con la matriz (un nivel)', () => {
  it('conserva todos los módulos que ya existían', () => {
    const reales = items.filter((item) => item.enConstruccion !== true).map((item) => item.ruta)
    expect([...reales].sort()).toEqual([...RUTAS_ESPERADAS].sort())
  })

  it('agrupa por las secciones de la matriz, en su orden', () => {
    expect(GRUPOS_NAVEGACION.map((grupo) => grupo.label)).toEqual([...SECCIONES])
  })

  it('ubica cada módulo que el Excel no nombra en su sección más afín, sin sección «Sistema»', () => {
    for (const [ruta, seccion] of Object.entries(UBICACION_FUERA_DEL_EXCEL)) {
      const grupo = GRUPOS_NAVEGACION.find((g) => g.items.some((item) => item.ruta === ruta))
      expect(grupo?.label, `${ruta} debe estar en «${seccion}»`).toBe(seccion)
    }
    expect(GRUPOS_NAVEGACION.map((grupo) => grupo.label)).not.toContain('Sistema y administración')
  })

  it('no muestra la numeración de la matriz en ninguna etiqueta', () => {
    // «1. Información…», «1.1-1.3 …», «4.5-4.10 …», «Anexo 3. …»: cualquier número seguido de punto.
    const numeradas = etiquetas.filter((etiqueta) => /\d+\s*\./.test(etiqueta) || /^\d/.test(etiqueta))
    expect(numeradas).toEqual([])
  })

  it('no repite rutas en el menú', () => {
    const rutas = items.map((item) => item.ruta)
    const repetidas = rutas.filter((ruta, indice) => rutas.indexOf(ruta) !== indice)
    expect(repetidas).toEqual([])
  })

  it('no repite etiquetas visibles: una sección con un solo módulo es el enlace, sin cabecera con su mismo nombre', () => {
    // Con un solo módulo el menú dibuja el enlace directo (sin collapse); con varios, la cabecera y sus módulos.
    const visibles = GRUPOS_NAVEGACION.flatMap((grupo) =>
      grupo.items.length === 1 ? [grupo.items[0].label] : [grupo.label, ...grupo.items.map((item) => item.label)],
    )
    const repetidas = visibles.filter((etiqueta, indice) => visibles.indexOf(etiqueta) !== indice)
    expect(repetidas).toEqual([])
  })

  it('ninguna sección queda vacía', () => {
    expect(GRUPOS_NAVEGACION.filter((grupo) => grupo.items.length === 0).map((g) => g.id)).toEqual([])
  })

  it('cada módulo en construcción abre su propia pantalla con su título y el permiso de transparencia', () => {
    expect(MODULOS_EN_CONSTRUCCION.length).toBeGreaterThan(30)
    for (const modulo of MODULOS_EN_CONSTRUCCION) {
      expect(modulo.ruta.startsWith(PREFIJO_EN_CONSTRUCCION)).toBe(true)
      const destino = enrutador.resolve(modulo.ruta)
      expect(destino.matched.length, `${modulo.ruta} debe existir en el enrutador`).toBeGreaterThan(1)
      expect(destino.meta.titulo).toBe(modulo.titulo)
      expect(destino.meta.subtitulo).toBe(modulo.seccion)
      expect(destino.meta.permiso).toBe('transparencia.ver')
      // El menú filtra con el mismo permiso que la ruta: si no, ofrecería un enlace que lleva a «sin permiso».
      expect(permisoDeRuta(modulo.ruta)).toBe('transparencia.ver')
    }
  })
})
