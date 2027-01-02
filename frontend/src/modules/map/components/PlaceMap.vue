<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import MapBox from '@/components/MapBox.vue'
import { osmLink } from '@/utils/map'
import type { MapPoint } from '../api'

defineProps<{ points: MapPoint[] }>()

const { t } = useI18n()
</script>

<template>
  <MapBox :pins="points" :label="t('map.title')" />
  <!-- La liste rend les memes services que la carte, sans rien charger. -->
  <ul class="grid gap-3">
    <li v-for="point in points" :key="point.id" class="grid gap-0.5">
      <p class="text-sm text-slate-600">{{ t(`map.kind.${point.kind}`) }}</p>
      <p class="font-bold break-words">{{ point.label }}</p>
      <p v-if="point.place" class="break-words">{{ point.place }}</p>
      <p v-if="point.visibility" class="text-sm text-slate-600">{{ t(`visibility.${point.visibility}`) }}</p>
      <a
        :href="osmLink(point)"
        target="_blank"
        rel="noopener noreferrer"
        class="font-semibold text-violet-800 underline"
        :aria-label="t('map.openNamed', { name: point.label })"
      >
        {{ t('map.open') }}
      </a>
    </li>
  </ul>
</template>
