<script setup lang="ts">
import { defineAsyncComponent, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { TILE_HOST, type Coordinates } from '@/utils/map'
import AppButton from './AppButton.vue'
import type { Pin } from './LeafletMap.vue'

// Rien n'est demande au serveur de cartes avant l'accord du visiteur.
const LeafletMap = defineAsyncComponent(() => import('./LeafletMap.vue'))

defineProps<{ pins: Pin[]; label: string; picking?: boolean }>()
defineEmits<{ pick: [place: Coordinates] }>()

const { t } = useI18n()
const shown = ref(false)
</script>

<template>
  <div class="grid gap-2">
    <LeafletMap v-if="shown" :pins="pins" :label="label" :picking="picking" @pick="$emit('pick', $event)" />
    <template v-else>
      <AppButton type="button" variant="secondary" @click="shown = true">
        {{ picking ? t('map.pick') : t('map.show') }}
      </AppButton>
      <p class="text-sm text-slate-600">{{ t('map.privacy', { host: TILE_HOST }) }}</p>
    </template>
  </div>
</template>
