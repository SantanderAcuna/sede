/**
 * Formato de fechas y nombres propios para las páginas públicas de F3 (diseño 15 §5.5 y §5.14).
 *
 * Una fecha sin hora (`2026-12-02`) se lee en UTC: interpretada en la zona del navegador
 * podría mostrarse un día antes. Una con hora se muestra en la hora de Colombia.
 */

const SOLO_FECHA = /^\d{4}-\d{2}-\d{2}$/

export function fechaEsCo(valor: string | null | undefined): string | null {
  if (valor === null || valor === undefined || valor.trim() === '') return null
  const fecha = new Date(valor)
  if (Number.isNaN(fecha.getTime())) return valor
  const zona = SOLO_FECHA.test(valor) ? 'UTC' : 'America/Bogota'
  return new Intl.DateTimeFormat('es-CO', { day: 'numeric', month: 'long', year: 'numeric', timeZone: zona }).format(fecha)
}

const MINUSCULAS = new Set(['de', 'del', 'la', 'las', 'los', 'el', 'y', 'e'])

/** «SANTA MARTA» → «Santa Marta»; las partículas («de», «del»…) quedan en minúscula salvo al inicio. */
export function nombrePropio(valor: string | null | undefined): string | null {
  if (valor === null || valor === undefined || valor.trim() === '') return null
  return valor
    .toLowerCase()
    .split(/(\s+)/)
    .map((parte, i) => (/^\s+$/.test(parte) || (i > 0 && MINUSCULAS.has(parte)) ? parte : parte.charAt(0).toUpperCase() + parte.slice(1)))
    .join('')
}
