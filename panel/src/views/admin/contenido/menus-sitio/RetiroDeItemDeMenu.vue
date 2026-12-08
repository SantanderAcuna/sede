<script setup lang="ts">
/**
 * El diálogo para retirar un ítem de un menú: pide confirmar, porque deja de verse en el sitio.
 *
 * Lo publicado no se borra: el ítem se retira y queda su constancia. Si el servidor lo rechaza (por ejemplo porque tiene
 * hijos sin retirar), su mensaje sale dentro del diálogo.
 */
import BaseButton from '@/components/base/BaseButton.vue'
import BaseModal from '@/components/base/BaseModal.vue'
import type { ItemDeMenuAdmin } from '@/api/menus-sitio'

const abierto = defineModel<boolean>({ required: true })
defineProps<{ item: ItemDeMenuAdmin | null; retirando: boolean; error: string | null }>()
const emit = defineEmits<{ retirar: [] }>()
</script>

<template>
  <BaseModal v-model="abierto" title="¿Retirar este ítem del menú?" size="md">
    <div v-if="item" class="space-y-3">
      <p class="text-sm text-text">«{{ item.etiqueta }}» dejará de verse en el menú del sitio. Si tiene ítems dentro, muévalos o retírelos antes.</p>
      <p v-if="error" class="text-sm text-red-700" role="alert">{{ error }}</p>
      <div class="flex flex-wrap justify-end gap-2">
        <BaseButton variant="outline" :disabled="retirando" @click="abierto = false">Cancelar</BaseButton>
        <BaseButton :loading="retirando" :disabled="retirando" @click="emit('retirar')">Sí, retirar</BaseButton>
      </div>
    </div>
  </BaseModal>
</template>
