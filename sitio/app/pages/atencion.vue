<script setup lang="ts">
/**
 * Canales de atención y sedes.
 *
 * **De dónde salen estos datos.** No se estrenan aquí: son los mismos que el pie
 * de página del sitio ya publica, verificados contra el portal oficial de la
 * Entidad el 2026-09-30 y adoptados en el ADR-0006. La página existe porque quien
 * busca «cómo contactar a la Alcaldía» no tiene por qué adivinar que la respuesta
 * está al final de cada página.
 *
 * **Fuente única, hoy duplicada a propósito.** Los valores viven en los
 * predeterminados de `components/govco/PiePaginaGovco.vue`, que esta tarea no
 * toca. Si la Entidad cambia un canal hay que cambiarlo en los dos archivos: es
 * la contrapartida de no haber extraído todavía los datos de la Entidad a un
 * módulo compartido. Queda anotado para que no se pierda.
 *
 * **No se añade ningún canal que no esté ya publicado.** Un teléfono de relleno
 * en una página de atención al ciudadano no es un hueco: es una llamada perdida.
 *
 * Los trámites en línea —radicación, PQRSD y seguimiento— todavía no existen.
 * Se enlazan a sus páginas, que lo dicen con claridad, en lugar de callarlos: el
 * ciudadano tiene derecho a saber qué puede hacer hoy y qué no.
 */
interface Telefono {
  /** Etiqueta del canal, con el nombre que le da el pie. */
  etiqueta: string
  /** Número tal como lo publica la Entidad. */
  numero: string
}

interface Correo {
  etiqueta: string
  /** Dirección de correo; es también el texto visible del enlace. */
  direccion: string
}

interface ContactoApi {
  tipo?: { codigo?: string | null } | null
  valor: string
  canal?: string | null
}

const ETIQUETAS: Record<string, string> = {
  conmutador: 'Teléfono conmutador',
  linea_gratuita: 'Línea gratuita nacional',
  anticorrupcion: 'Línea anticorrupción',
  atencion: 'Correo de atención al ciudadano',
  notificaciones_judiciales: 'Correo de notificaciones judiciales',
}

const DIAS: Record<number, string> = {
  1: 'Lunes', 2: 'Martes', 3: 'Miércoles', 4: 'Jueves', 5: 'Viernes', 6: 'Sábado', 7: 'Domingo',
}

const api = useClienteApi()
const { data: entidadPublica } = await useAsyncData('entidad-atencion', () =>
  api.leer<{ data?: {
    sedes?: Array<{
      nombre?: string | null
      direccion: string
      codigo_postal?: string | null
      horarios?: Array<{ dia_semana: number; hora_inicio: string; hora_fin: string }>
    }>
    contactos?: ContactoApi[]
  } }>('/entidad'),
)

const sede = computed(() => {
  const principal = entidadPublica.value?.data?.sedes?.[0]
  const horarios = principal?.horarios ?? []

  return {
    nombre: principal?.nombre ?? 'Sede principal',
    direccion: principal?.direccion ?? '',
    codigoPostal: principal?.codigo_postal ?? '',
    horario: horarios
      .map((h) => `${DIAS[h.dia_semana] ?? h.dia_semana} ${h.hora_inicio}–${h.hora_fin}`)
      .join(' · '),
  }
})

const telefonos = computed<Telefono[]>(() =>
  (entidadPublica.value?.data?.contactos ?? [])
    .filter((c) => c.tipo?.codigo === 'telefono')
    .map((c) => ({ etiqueta: ETIQUETAS[c.canal ?? ''] ?? 'Teléfono', numero: c.valor })),
)

const correos = computed<Correo[]>(() =>
  (entidadPublica.value?.data?.contactos ?? [])
    .filter((c) => c.tipo?.codigo === 'correo')
    .map((c) => ({ etiqueta: ETIQUETAS[c.canal ?? ''] ?? 'Correo electrónico', direccion: c.valor })),
)

/** Los servicios en línea que la Sede ya anuncia, cada uno con su estado real. */
const serviciosEnLinea = [
  {
    titulo: 'Trámites y servicios',
    ruta: '/tramites',
    estado: 'El catálogo está en preparación: todavía no se puede consultar ni iniciar un trámite en línea.',
  },
  {
    titulo: 'PQRSD',
    ruta: '/pqrsd',
    estado: 'El formulario está en preparación: todavía no se puede radicar una PQRSD por este medio.',
  },
  {
    titulo: 'Seguimiento de una solicitud',
    ruta: '/seguimiento',
    estado: 'La consulta por número de radicado está en preparación.',
  },
]

useHead({ title: 'Canales de atención y sedes · Sede Electrónica' })
</script>

<template>
  <div class="container py-5">
    <h1>Canales de atención y sedes</h1>

    <div class="row">
      <div class="col-lg-8">
        <p class="lead">
          Estos son los canales por los que la Alcaldía Distrital de Santa Marta
          atiende a la ciudadanía. Son los mismos datos que publica el pie de página
          de este sitio.
        </p>
      </div>
    </div>

    <p>
      Consulte también el <NuxtLink to="/dependencias">directorio de dependencias</NuxtLink>
      y la <NuxtLink to="/sedes">lista completa de sedes</NuxtLink>.
    </p>

    <h2 class="h3 mt-5">Sede principal</h2>

    <dl class="row datos-contacto">
      <dt class="col-sm-4">Dirección</dt>
      <dd class="col-sm-8">{{ sede.direccion }}</dd>

      <dt class="col-sm-4">Código postal</dt>
      <dd class="col-sm-8">{{ sede.codigoPostal }}</dd>

      <dt class="col-sm-4">Horario de atención</dt>
      <dd class="col-sm-8">{{ sede.horario }}</dd>
    </dl>

    <h2 class="h3 mt-5">Canales telefónicos</h2>

    <dl class="row datos-contacto">
      <template v-for="telefono in telefonos" :key="telefono.etiqueta">
        <dt class="col-sm-4">{{ telefono.etiqueta }}</dt>
        <dd class="col-sm-8">{{ telefono.numero }}</dd>
      </template>
    </dl>

    <h2 class="h3 mt-5">Canales electrónicos</h2>

    <dl class="row datos-contacto">
      <template v-for="correo in correos" :key="correo.direccion">
        <dt class="col-sm-4">{{ correo.etiqueta }}</dt>
        <dd class="col-sm-8">
          <!--
            El nombre accesible empieza por el texto visible de la dirección, como
            exige WCAG 2.5.3: quien use control por voz tiene que poder decir lo
            que lee.
          -->
          <a
            class="correo"
            :href="`mailto:${correo.direccion}`"
            :aria-label="`${correo.direccion} (abre el programa de correo)`"
          >{{ correo.direccion }}</a>
        </dd>
      </template>
    </dl>

    <div class="row">
      <div class="col-lg-8">
        <h2 class="h3 mt-5">Servicios en línea</h2>

        <p>
          La Sede Electrónica está en construcción. Estos son los servicios que
          publicará y el estado en que se encuentran hoy:
        </p>

        <dl class="row datos-contacto">
          <template v-for="servicio in serviciosEnLinea" :key="servicio.ruta">
            <dt class="col-sm-4">
              <NuxtLink :to="servicio.ruta">{{ servicio.titulo }}</NuxtLink>
            </dt>
            <dd class="col-sm-8">{{ servicio.estado }}</dd>
          </template>
        </dl>

        <p>
          Mientras estos servicios no estén disponibles, la atención se presta por
          los canales telefónicos y electrónicos de arriba.
        </p>

        <h2 class="h3 mt-5">Barreras de accesibilidad</h2>

        <p>
          Si encuentra una barrera que le impida usar este sitio, puede reportarla
          por los canales de atención de arriba. El compromiso y el procedimiento
          están en la
          <NuxtLink to="/accesibilidad">declaración de accesibilidad</NuxtLink>.
        </p>

        <p class="mt-4 mb-0">
          <NuxtLink class="btn btn-outline-primary" to="/">Volver a la portada</NuxtLink>
        </p>
      </div>
    </div>
  </div>
</template>

<style scoped>
/*
  Desborde en pantalla estrecha, medido y no supuesto. Una dirección de correo es
  una cadena larga sin ningún espacio donde partirse. La de notificaciones
  judiciales —uno de los datos de contacto que la Entidad está obligada a
  publicar— mide unos 380 px a 15 px de cuerpo: a 320 px de pantalla se sale de la
  columna y arrastra toda la página a desplazamiento horizontal, que es lo que
  prohíbe WCAG 1.4.10.

  Hacen falta las dos reglas, no una:

    · `min-width: 0` en las celdas de la lista, porque el padre es una fila de la
      rejilla (`display: flex`) y un elemento flex no baja de su `min-width: auto`,
      que es justo el ancho de la palabra más larga. Sin esto la columna se ensancha
      en vez de encogerse.
    · `overflow-wrap: anywhere` en el enlace, porque es el texto y no la caja quien
      no cabe. Se parte la dirección —que es lo único que puede partirse ahí— en
      lugar de recortarla, que ocultaría parte de un dato de contacto.

  El pie del sitio resuelve el mismo caso exactamente igual; cuando los datos de la
  Entidad se extraigan a un módulo compartido, esto se corrige en un solo sitio.
*/
.datos-contacto dt,
.datos-contacto dd {
  min-width: 0;
}

.correo {
  overflow-wrap: anywhere;
}
</style>
