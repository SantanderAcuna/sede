<script setup lang="ts">
/**
 * Sedes físicas de la entidad, con su ubicación, horarios y canales de contacto.
 *
 * Publica lo que la Entidad administra en el panel: cada sede con su dirección,
 * su territorio (departamento y municipio), sus horarios y los contactos que
 * tiene asignados.
 */
interface HorarioApi {
  dia_semana: number
  hora_inicio: string
  hora_fin: string
}

interface SedeApi {
  id: number
  nombre?: string | null
  direccion: string
  departamento?: string | null
  municipio?: string | null
  telefono?: string | null
  correo?: string | null
  es_principal: boolean
  horarios?: HorarioApi[]
}

interface ContactoApi {
  id: number
  tipo?: { codigo?: string | null; nombre?: string | null } | null
  valor: string
  canal?: string | null
  sede_id?: number | null
}

const DIAS: Record<number, string> = {
  1: 'Lunes', 2: 'Martes', 3: 'Miércoles', 4: 'Jueves', 5: 'Viernes', 6: 'Sábado', 7: 'Domingo',
}

const api = useClienteApi()
const { data: sedesPublicas } = await useAsyncData('sedes-publicas', () =>
  api.leer<{ data?: SedeApi[] }>('/sedes'),
)
const { data: contactosPublicos } = await useAsyncData('contactos-publicos', () =>
  api.leer<{ data?: ContactoApi[] }>('/contactos'),
)

const sedes = computed<SedeApi[]>(() => sedesPublicas.value?.data ?? [])
const contactos = computed<ContactoApi[]>(() => contactosPublicos.value?.data ?? [])

function horario(sede: SedeApi): string {
  return (sede.horarios ?? [])
    .map((h) => `${DIAS[h.dia_semana] ?? h.dia_semana} ${h.hora_inicio}–${h.hora_fin}`)
    .join(' · ')
}

function contactosDe(sede: SedeApi): ContactoApi[] {
  return contactos.value.filter((c) => c.sede_id === sede.id && (c.canal === null || c.canal === 'sede'))
}

useHead({ title: 'Sedes de la entidad · Sede Electrónica' })
</script>

<template>
  <div class="container py-5">
    <h1>Sedes de la entidad</h1>
    <p class="lead">
      Direcciones, horarios y canales de atención de cada sede. La sede principal aparece primero.
    </p>

    <p v-if="sedes.length === 0" class="alert alert-info">
      La Entidad todavía no ha publicado sus sedes.
    </p>

    <div class="row g-4">
      <div v-for="sede in sedes" :key="sede.id" class="col-lg-6">
        <article class="card h-100">
          <div class="card-body">
            <h2 class="h5">
              {{ sede.nombre ?? 'Sede' }}
              <span v-if="sede.es_principal" class="badge bg-primary ms-2">Principal</span>
            </h2>
            <p class="mb-2">{{ sede.direccion }}</p>
            <p v-if="sede.municipio || sede.departamento" class="text-muted mb-2">
              {{ [sede.municipio, sede.departamento].filter(Boolean).join(', ') }}
            </p>
            <p v-if="horario(sede)" class="mb-2"><strong>Horario:</strong> {{ horario(sede) }}</p>
            <p v-if="sede.telefono" class="mb-1">
              <strong>Teléfono:</strong> <a :href="`tel:${sede.telefono}`">{{ sede.telefono }}</a>
            </p>
            <p v-if="sede.correo" class="mb-1">
              <strong>Correo:</strong> <a :href="`mailto:${sede.correo}`">{{ sede.correo }}</a>
            </p>
            <ul v-if="contactosDe(sede).length > 0" class="list-group list-group-flush mt-2">
              <li v-for="contacto in contactosDe(sede)" :key="contacto.id" class="list-group-item px-0">
                <span class="text-muted">{{ contacto.tipo?.nombre ?? contacto.tipo?.codigo ?? 'Contacto' }}:</span>
                {{ contacto.valor }}
              </li>
            </ul>
          </div>
        </article>
      </div>
    </div>
  </div>
</template>
