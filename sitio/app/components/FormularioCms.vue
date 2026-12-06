<script setup lang="ts">
/**
 * Formulario de un bloque `formulario` del CMS (H-5).
 *
 * Recibe un formulario ya comprobado por `formularioSeguro` (acción propia, método POST, campos válidos). El CMS no
 * guarda envíos: con JavaScript se envía con `fetch` al mismo origen y se muestra el mensaje del editor; sin
 * JavaScript queda el envío nativo del navegador a la misma `accion`. No introduce estilos propios: usa Bootstrap.
 */
import { computed, nextTick, onMounted, reactive, ref } from 'vue'

import { CONTROL_POR_TIPO, envioAceptado, errorDeCampo, estaMarcadaPorDefecto, type CampoSeguro, type FormularioSeguro } from '~/utils/formulario-cms'

const props = defineProps<{ formulario: FormularioSeguro }>()

type Estado = 'editando' | 'enviando' | 'enviado' | 'fallido'

const estado = ref<Estado>('editando')
const hidratado = ref(false)
const resumen = ref<HTMLElement | null>(null)
const errores = reactive<Record<string, string>>({})
/** Texto de cada control, controlado por Vue para que un nuevo dibujo no borre lo que la persona escribió. */
const valores = reactive<Record<string, string>>(
  Object.fromEntries(props.formulario.campos.map((campo) => [campo.nombre, campo.valorDefecto ?? ''])),
)
const marcadas = reactive<Record<string, boolean>>(
  Object.fromEntries(props.formulario.campos.map((campo) => [campo.nombre, estaMarcadaPorDefecto(campo.valorDefecto)])),
)

onMounted(() => {
  hidratado.value = true
})

const identificador = (campo: CampoSeguro): string => `${props.formulario.clave}-${campo.nombre}`
/** Ids de la ayuda y del error del campo, para que el lector de pantalla los lea junto a él. */
function descritoPor(campo: CampoSeguro): string | undefined {
  const ids: string[] = []
  if (campo.ayuda !== null) ids.push(`${identificador(campo)}-ayuda`)
  if ((errores[campo.nombre] ?? '') !== '') ids.push(`${identificador(campo)}-error`)
  return ids.length > 0 ? ids.join(' ') : undefined
}
const erroresActivos = computed(() => props.formulario.campos.filter((campo) => (errores[campo.nombre] ?? '') !== ''))

function valorDe(datos: FormData, campo: CampoSeguro): string {
  const valor = datos.get(campo.nombre)
  if (valor instanceof File) return valor.size > 0 ? valor.name : ''
  return typeof valor === 'string' ? valor : ''
}

function validar(datos: FormData): boolean {
  for (const campo of props.formulario.campos) {
    errores[campo.nombre] = errorDeCampo(campo, valorDe(datos, campo))
  }
  return erroresActivos.value.length === 0
}

async function alEnviar(evento: Event): Promise<void> {
  const datos = new FormData(evento.currentTarget as HTMLFormElement)
  if (!validar(datos)) {
    await nextTick()
    resumen.value?.focus()
    return
  }
  estado.value = 'enviando'
  try {
    const respuesta = await fetch(props.formulario.accion, {
      method: 'POST',
      body: datos,
      credentials: 'same-origin',
      redirect: 'manual',
      headers: { Accept: 'application/json' },
    })
    estado.value = envioAceptado(respuesta) ? 'enviado' : 'fallido'
  } catch {
    estado.value = 'fallido'
  }
}
</script>

<template>
  <section :aria-labelledby="`${formulario.clave}-titulo`" class="mb-4">
    <h2 :id="`${formulario.clave}-titulo`" class="h4">{{ formulario.nombre }}</h2>

    <p v-if="estado === 'enviado'" role="status" class="alert alert-success">{{ formulario.mensajeExito }}</p>

    <form
      v-else
      :action="formulario.accion"
      method="post"
      enctype="multipart/form-data"
      :novalidate="hidratado"
      @submit.prevent="alEnviar"
    >
      <p v-if="estado === 'fallido'" role="alert" class="alert alert-danger">{{ formulario.mensajeError }}</p>

      <div v-if="erroresActivos.length > 0" ref="resumen" tabindex="-1" role="alert" class="alert alert-danger">
        <p class="mb-1">Revise los siguientes campos:</p>
        <ul class="mb-0">
          <li v-for="campo in erroresActivos" :key="campo.nombre">
            <a :href="`#${identificador(campo)}`">{{ campo.etiqueta }}: {{ errores[campo.nombre] }}</a>
          </li>
        </ul>
      </div>

      <div v-for="campo in formulario.campos" :key="campo.nombre" :class="campo.tipo === 'casilla' ? 'form-check mb-3' : 'mb-3'">
        <label :for="identificador(campo)" :class="campo.tipo === 'casilla' ? 'form-check-label' : 'form-label'">
          {{ campo.etiqueta }}<span v-if="campo.requerido"> (obligatorio)</span>
        </label>

        <textarea
          v-if="campo.tipo === 'texto_largo'"
          :id="identificador(campo)"
          :name="campo.nombre"
          class="form-control"
          rows="4"
          :required="campo.requerido"
          :aria-invalid="(errores[campo.nombre] ?? '') !== ''"
          :aria-describedby="descritoPor(campo)"
          v-model="valores[campo.nombre]"
        />
        <select
          v-else-if="campo.tipo === 'seleccion'"
          :id="identificador(campo)"
          :name="campo.nombre"
          class="form-select"
          :required="campo.requerido"
          :aria-invalid="(errores[campo.nombre] ?? '') !== ''"
          :aria-describedby="descritoPor(campo)"
          v-model="valores[campo.nombre]"
        >
          <option value="">Seleccione una opción</option>
          <option v-for="opcion in campo.opciones" :key="opcion.valor" :value="opcion.valor">
            {{ opcion.etiqueta }}
          </option>
        </select>
        <input
          v-else-if="campo.tipo === 'casilla'"
          :id="identificador(campo)"
          v-model="marcadas[campo.nombre]"
          :name="campo.nombre"
          type="checkbox"
          class="form-check-input"
          :required="campo.requerido"
          :aria-invalid="(errores[campo.nombre] ?? '') !== ''"
          :aria-describedby="descritoPor(campo)"
        >
        <input
          v-else-if="campo.tipo === 'archivo'"
          :id="identificador(campo)"
          :name="campo.nombre"
          type="file"
          class="form-control"
          :required="campo.requerido"
          :aria-invalid="(errores[campo.nombre] ?? '') !== ''"
          :aria-describedby="descritoPor(campo)"
        >
        <input
          v-else
          :id="identificador(campo)"
          v-model="valores[campo.nombre]"
          :name="campo.nombre"
          :type="CONTROL_POR_TIPO[campo.tipo]"
          class="form-control"
          :required="campo.requerido"
          :aria-invalid="(errores[campo.nombre] ?? '') !== ''"
          :aria-describedby="descritoPor(campo)"
        >

        <div v-if="campo.ayuda" :id="`${identificador(campo)}-ayuda`" class="form-text">{{ campo.ayuda }}</div>
        <div v-if="errores[campo.nombre]" :id="`${identificador(campo)}-error`" class="text-danger">{{ errores[campo.nombre] }}</div>
      </div>

      <button type="submit" class="btn btn-primary" :disabled="estado === 'enviando'">
        {{ estado === 'enviando' ? 'Enviando…' : 'Enviar' }}
      </button>
    </form>
  </section>
</template>
