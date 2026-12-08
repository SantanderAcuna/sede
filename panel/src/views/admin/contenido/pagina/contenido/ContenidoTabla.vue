<script setup lang="ts">
/**
 * El contenido de un bloque de tabla: leyenda, columnas y filas, ambas con la lista editable del panel.
 *
 * El servidor señala los errores por posición (`filas.1.0`); aquí se traducen al identificador de la columna para que salgan
 * junto a su campo.
 */
import { computed, reactive, watch } from 'vue'
import FormField from '@/components/base/FormField.vue'
import ListaEditable, { type CampoLista } from '@/components/base/ListaEditable.vue'
import { COLUMNAS_DE_TABLA_MAXIMAS, FILAS_DE_TABLA_MAXIMAS, type ColumnaDeTabla, type ContenidoDeTabla } from '../bloques-logica'

const props = defineProps<{ modelValue: ContenidoDeTabla; errores: Record<string, string> }>()
const emit = defineEmits<{ 'update:modelValue': [valor: ContenidoDeTabla] }>()

const copia = (tabla: ContenidoDeTabla): ContenidoDeTabla => ({
  ...tabla,
  columnas: tabla.columnas.map((columna) => ({ ...columna })),
  filas: tabla.filas.map((fila) => ({ ...fila })),
})

const valor = reactive<ContenidoDeTabla>(copia(props.modelValue))
watch(valor, () => emit('update:modelValue', copia(valor)), { deep: true })

const CAMPOS_DE_COLUMNA: CampoLista[] = [{ clave: 'titulo', etiqueta: 'Título de la columna', tipo: 'texto', requerido: true }]

const camposDeFila = computed<CampoLista[]>(() =>
  valor.columnas.map((columna, i) => ({
    clave: columna.id,
    etiqueta: columna.titulo.trim() === '' ? `Columna ${i + 1}` : columna.titulo,
    tipo: 'texto',
    requerido: i === 0 && valor.encabezado_de_fila,
  })),
)

const erroresPorCampo = computed<Record<string, string>>(() =>
  Object.fromEntries(
    Object.entries(props.errores).map(([ruta, mensaje]) => {
      const columna = /^columnas\.(\d+)$/.exec(ruta)
      if (columna !== null) return [`columnas.${columna[1]}.titulo`, mensaje]
      const celda = /^filas\.(\d+)\.(\d+)$/.exec(ruta)
      const id = celda === null ? undefined : valor.columnas[Number(celda[2])]?.id
      return [celda !== null && id !== undefined ? `filas.${celda[1]}.${id}` : ruta, mensaje]
    }),
  ),
)

function columnaNueva(): Record<string, unknown> {
  const usados = new Set(valor.columnas.map((columna) => columna.id))
  let numero = 0
  while (usados.has(`c${numero}`)) numero += 1
  return { id: `c${numero}`, titulo: '' }
}

function cambiarColumnas(columnas: Array<Record<string, unknown>>): void {
  valor.columnas = columnas as unknown as ColumnaDeTabla[] // la lista solo devuelve las filas que recibió o `columnaNueva`
}

const CLASE_CASILLA = 'h-4 w-4 rounded border-slate-300 text-gov-blue focus:ring-gov-blue'
</script>

<template>
  <div class="space-y-4">
    <FormField v-model="valor.leyenda" label="Leyenda (dice qué contiene la tabla)" required :error="errores.leyenda" />
    <label class="flex items-center gap-2 text-sm text-slate-800">
      <input v-model="valor.encabezado_de_fila" type="checkbox" :class="CLASE_CASILLA" />
      La primera columna encabeza cada fila
    </label>
    <label class="flex items-center gap-2 text-sm text-slate-800">
      <input v-model="valor.ordenable" type="checkbox" :class="CLASE_CASILLA" />
      El visitante puede ordenar por columna
    </label>

    <fieldset class="space-y-2">
      <legend class="text-sm font-medium text-slate-800">Columnas (de 2 a 8)</legend>
      <p v-if="errores.columnas" class="text-sm text-red-700" role="alert">{{ errores.columnas }}</p>
      <ListaEditable
        :model-value="valor.columnas.map((columna) => ({ ...columna }))"
        :campos="CAMPOS_DE_COLUMNA"
        etiqueta-item="Columna"
        plural="columnas"
        prefijo-error="columnas"
        :errores="erroresPorCampo"
        :nuevo="columnaNueva"
        :max="COLUMNAS_DE_TABLA_MAXIMAS"
        @update:model-value="cambiarColumnas"
      />
    </fieldset>

    <fieldset class="space-y-2">
      <legend class="text-sm font-medium text-slate-800">Filas</legend>
      <p v-if="errores.filas" class="text-sm text-red-700" role="alert">{{ errores.filas }}</p>
      <ListaEditable
        :model-value="valor.filas"
        :campos="camposDeFila"
        etiqueta-item="Fila"
        plural="filas"
        prefijo-error="filas"
        :errores="erroresPorCampo"
        :max="FILAS_DE_TABLA_MAXIMAS"
        @update:model-value="(filas) => (valor.filas = filas as Array<Record<string, string>>)"
      />
    </fieldset>
  </div>
</template>
