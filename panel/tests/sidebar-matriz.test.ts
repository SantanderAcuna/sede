/**
 * El sidebar sigue la matriz de trazabilidad (sección → subsección → módulo) sin perder módulos.
 *
 * Lo que fija esta prueba, porque un refactor puede romperlo sin que falle nada más:
 *   · ningún módulo que ya existía desaparece al reorganizar (organizar no es borrar);
 *   · las etiquetas no llevan la numeración de la matriz («1.», «1.1-1.3», «4.5-4.10»…);
 *   · ninguna ruta se repite en el menú;
 *   · ninguna subsección queda vacía: la que no tiene módulo recibe uno «en construcción»;
 *   · cada módulo en construcción tiene ruta propia en el enrutador, con su título y permiso.
 * No sustituye la revisión visual.
 */
import { describe, expect, it } from 'vitest'

import { GRUPOS_NAVEGACION, MODULOS_EN_CONSTRUCCION, PREFIJO_EN_CONSTRUCCION } from '../src/config/navegacion'
import { permisoDeRuta } from '../src/config/permisos'
import enrutador from '../src/router/index'

/** Los módulos reales que había antes de reorganizar: todos deben seguir en el menú. */
const RUTAS_ESPERADAS = [
  '/configuracion/entidad', '/configuracion/entidad/entes',
  '/configuracion/catalogos/dependencias', '/configuracion/catalogos/contactos', '/configuracion/catalogos/sedes',
  '/configuracion/servidores', '/configuracion/escalas', '/configuracion/hojas-vida',
  '/configuracion/politicas', '/tramites', '/citas', '/notificaciones', '/pqrsd',
  '/contenidos/noticias', '/', '/usuarios', '/usuarios/roles', '/auditoria',
  '/cms', '/contenido/menus', '/contenidos/carrusel', '/portal', '/transparencia',
  '/reportes', '/asignacion', '/configuracion', '/sede', '/carpeta', '/autenticacion',
  '/gestion-documental', '/sigmi', '/integraciones',
] as const

/** Las secciones de la matriz (columna A), ya sin numeración. */
const SECCIONES = [
  'Accesibilidad web', 'Identidad visual y Portal Único del Estado', 'Información de la entidad',
  'Normativa', 'Contratación', 'Planeación, presupuesto e informes', 'Trámites', 'Participa',
  'Datos abiertos', 'Información para grupos de interés', 'Reporte de información específica',
  'Información tributaria', 'Atención y servicios a la ciudadanía', 'Noticias',
  'Condiciones técnicas y de seguridad digital', 'Informes de solicitudes de acceso a información',
  'Sistema y administración',
] as const

const subgrupos = GRUPOS_NAVEGACION.flatMap((grupo) => grupo.subgrupos)
const items = subgrupos.flatMap((subgrupo) => subgrupo.items)
const etiquetas = [
  ...GRUPOS_NAVEGACION.map((grupo) => grupo.label),
  ...subgrupos.map((subgrupo) => subgrupo.label),
  ...items.map((item) => item.label),
]

describe('sidebar alineado con la matriz', () => {
  it('conserva todos los módulos que ya existían', () => {
    const reales = items.filter((item) => item.enConstruccion !== true).map((item) => item.ruta)
    expect([...reales].sort()).toEqual([...RUTAS_ESPERADAS].sort())
  })

  it('agrupa por las secciones de la matriz, en su orden', () => {
    expect(GRUPOS_NAVEGACION.map((grupo) => grupo.label)).toEqual([...SECCIONES])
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

  it('ninguna subsección queda vacía', () => {
    expect(subgrupos.filter((subgrupo) => subgrupo.items.length === 0).map((s) => s.id)).toEqual([])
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
