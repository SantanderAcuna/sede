/**
 * El pie de página se dibuja con los datos de la BD (`GET /identidad/footer`).
 *
 * Hasta ahora el pie solo tomaba de la API las redes y las políticas: dirección, horario,
 * teléfonos y correos salían del código, así que un cambio hecho en el panel no llegaba al
 * sitio. El respaldo escrito en el componente queda solo para cuando la API no responde
 * (excepción permanente D-0.4 de `datos-institucionales.test.ts`).
 */
import { describe, expect, it } from 'vitest'

import { sedeDesdeFooter, type FooterApi } from '../app/utils/pie'

const footer: FooterApi = {
  nombre_autoridad: 'Alcaldía Distrital de Santa Marta',
  direccion: 'Calle 14 No. 2-49, Palacio Municipal',
  codigo_postal: '470004',
  municipio: 'Santa Marta',
  departamento: 'Magdalena',
  horario: 'Lunes a viernes de 8:00 a 12:00 y de 14:00 a 18:00',
  commutador: '(+57) 605 420 9600',
  linea_gratuita: '018000 955 532',
  linea_anticorrupcion: '(+57) 605 4351719',
  correo_institucional: 'atencion@ejemplo.gov.co',
  correo_notificaciones: 'notificaciones@ejemplo.gov.co',
}

describe('sedeDesdeFooter', () => {
  it('arma la sede del pie con lo que trae la API', () => {
    const sede = sedeDesdeFooter(footer)

    expect(sede?.direccion).toBe('Calle 14 No. 2-49, Palacio Municipal. Santa Marta, Magdalena')
    expect(sede?.codigoPostal).toBe('470004')
    expect(sede?.horario).toEqual(['Lunes a viernes de 8:00 a 12:00 y de 14:00 a 18:00'])
    expect(sede?.telefonos.map((t) => [t.etiqueta, t.valor])).toEqual([
      ['Teléfono conmutador', '(+57) 605 420 9600'],
      ['Línea gratuita', '018000 955 532'],
      ['Línea anticorrupción', '(+57) 605 4351719'],
    ])
    expect(sede?.correos.map((c) => [c.etiqueta, c.correo])).toEqual([
      ['Correo institucional', 'atencion@ejemplo.gov.co'],
      ['Correo de notificaciones judiciales', 'notificaciones@ejemplo.gov.co'],
    ])
  })

  it('un canal que la Entidad no publicó no aparece', () => {
    const sede = sedeDesdeFooter({ ...footer, linea_gratuita: null, correo_notificaciones: '' })

    expect(sede?.telefonos.map((t) => t.etiqueta)).not.toContain('Línea gratuita')
    expect(sede?.correos.map((c) => c.etiqueta)).toEqual(['Correo institucional'])
  })

  it('sin dirección no hay sede que mostrar: el pie usa su respaldo', () => {
    expect(sedeDesdeFooter({ ...footer, direccion: null })).toBeNull()
    expect(sedeDesdeFooter(null)).toBeNull()
  })
})
