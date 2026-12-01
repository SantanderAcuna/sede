/**
 * El sidebar sigue la matriz de trazabilidad (B → C → módulo) sin perder módulos.
 *
 * La prueba lee el árbol declarado en AdminLayout.vue. No sustituye la revisión
 * visual: fija dos invariantes que un refactor puede romper sin que falle nada
 * más — que las secciones B de la matriz estén presentes y que ningún módulo
 * anterior haya desaparecido al reorganizar.
 */
import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { describe, expect, it } from 'vitest'

const ARCHIVO = resolve(__dirname, '../src/layouts/AdminLayout.vue')
const TEXTO = readFileSync(ARCHIVO, 'utf8')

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

const SECCIONES_B = [
  '1. Información de la entidad', '2. Normativa', '3. Contratación',
  '4. Planeación, presupuesto e informes', '5. Trámites', '6. Participa',
  '7. Datos abiertos', '8. Grupos de interés', '9. Reporte de información',
  '10. Información tributaria', 'Anexo 3. Condiciones técnicas y de seguridad digital',
  'Informes de solicitudes de acceso a información', 'Atención y Servicios a la Ciudadanía',
  'Noticias', 'Sistema y administración',
] as const

describe('sidebar alineado con la matriz', () => {
  it('conserva todos los módulos existentes y no borra navegación al reorganizar', () => {
    const rutas = [...TEXTO.matchAll(/\bmodulo\(\s*'[^']+',\s*'([^']+)'/g)].map((m) => m[1] ?? '')
    expect([...rutas].sort()).toEqual([...RUTAS_ESPERADAS].sort())
  })

  it('muestra las secciones B de la matriz y las pendientes', () => {
    for (const seccion of SECCIONES_B) expect(TEXTO).toContain(seccion)
    expect((TEXTO.match(/pendiente:\s*true/g) ?? []).length).toBeGreaterThan(10)
    expect(TEXTO).toContain('Pendiente')
  })
})
