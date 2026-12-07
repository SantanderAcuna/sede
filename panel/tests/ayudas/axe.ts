/**
 * axe para las pruebas de componentes (jest-axe).
 *
 * jsdom no calcula colores ni medidas, así que la regla de contraste se apaga aquí: el contraste se comprueba con axe en el
 * navegador (Playwright) y con los tokens. Todo lo demás —nombres, roles, etiquetas, ARIA— sí lo evalúa jsdom.
 */
import { axe as axeDeJest } from 'jest-axe'

/** Reglas de WCAG 2.2 AA que axe puede juzgar sin pintar la página. */
const ETIQUETAS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']

/**
 * Las violaciones de axe sobre un elemento montado; vacío si cumple.
 *
 * @param elemento El elemento raíz de lo que se quiere revisar (debe estar en el documento).
 * @returns Una línea por violación: regla, impacto y cuántos nodos afecta.
 */
export async function violacionesDeAxe(elemento: Element): Promise<string[]> {
  const resultado = await axeDeJest(elemento, { runOnly: { type: 'tag', values: ETIQUETAS }, rules: { 'color-contrast': { enabled: false } } })
  return resultado.violations.map((violacion) => `${violacion.id} [${violacion.impact ?? '?'}] x${violacion.nodes.length}: ${violacion.help}`)
}
