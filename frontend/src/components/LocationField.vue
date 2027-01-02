<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { parseCoordinates, toCoordinatesInput } from '@/utils/map'
import MapBox from './MapBox.vue'
import TextField from './TextField.vue'

const props = defineProps<{ label?: string; hint?: string; error?: string }>()
/** Coordonnees telles que saisies : le champ reste utilisable sans carte ni souris. */
const model = defineModel<string>({ required: true })

const { t } = useI18n()
const name = computed(() => props.label ?? t('map.pin'))
const pins = computed(() => {
  const place = parseCoordinates(model.value)
  return place ? [{ ...place, label: name.value }] : []
})
</script>

<template>
  <div class="grid gap-3">
    <TextField
      v-model="model"
      :label="name"
      :hint="hint ?? t('map.pinHint')"
      autocomplete="off"
      placeholder="45.8992, 6.1294"
      :error="error"
    />
    <MapBox :pins="pins" :label="name" picking @pick="model = toCoordinatesInput($event)" />
  </div>
</template>
