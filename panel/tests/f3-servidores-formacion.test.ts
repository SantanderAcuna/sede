/** F3: las listas de formación y experiencia no se pierden ni se envían vacías. */
import { describe, expect, it } from 'vitest'
import {
  experienciasDeFilas, filasDeExperiencias, filasDeFormaciones, formacionesDeFilas,
} from '../src/views/admin/servidores/servidores-logica'

describe('formación y experiencia del servidor', () => {
  it('convierte la respuesta del servidor en filas editables', () => {
    expect(filasDeFormaciones([{ nivel_educativo_id: 3, titulo: 'Ingeniería', institucion: 'U', anio: 2020 }]))
      .toEqual([{ nivel_educativo_id: '3', titulo: 'Ingeniería', institucion: 'U', anio: 2020 }])
    expect(filasDeExperiencias([{ entidad: 'Alcaldía', cargo: 'Analista', desde: '2020-01-01', hasta: null }]))
      .toEqual([{ entidad: 'Alcaldía', cargo: 'Analista', desde: '2020-01-01', hasta: '' }])
  })

  it('ignora filas vacías y conserva las completas', () => {
    expect(formacionesDeFilas([{ nivel_educativo_id: '', titulo: '', institucion: '', anio: '' }])).toEqual([])
    expect(experienciasDeFilas([{ entidad: '  ', cargo: '', desde: '', hasta: '' }])).toEqual([])
    expect(formacionesDeFilas([{ nivel_educativo_id: '2', titulo: ' Técnico ', institucion: '', anio: '2019' }]))
      .toEqual([{ nivel_educativo_id: 2, titulo: 'Técnico', institucion: null, anio: 2019 }])
  })
})
