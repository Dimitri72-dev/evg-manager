<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import type { ExportFormat } from '../api'

defineProps<{ urlOf: (format: ExportFormat) => string }>()

const { t } = useI18n()
const formats = ['ics', 'pdf'] as const
</script>

<template>
  <!-- De simples liens : le telephone propose lui-meme d'ouvrir le fichier dans son agenda. -->
  <div class="grid gap-3 sm:grid-cols-2">
    <a
      v-for="format in formats"
      :key="format"
      :href="urlOf(format)"
      download
      class="rounded-full bg-slate-100 px-6 py-3 text-center font-bold text-slate-900 hover:bg-slate-200"
    >
      {{ t(`planning.export.${format}`) }}
    </a>
  </div>
</template>
