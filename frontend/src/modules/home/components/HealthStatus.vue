<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { fetchHealth } from '../api'

const { t } = useI18n()
const state = ref<'loading' | 'up' | 'down'>('loading')

/** Actualise l'etat affiche. */
async function refresh(): Promise<void> {
  state.value = 'loading'
  try {
    await fetchHealth()
    state.value = 'up'
  } catch {
    state.value = 'down'
  }
}

onMounted(refresh)
</script>

<template>
  <div class="flex min-h-11 flex-wrap items-center justify-center gap-3">
    <p role="status" class="flex items-center gap-2">
      <span
        aria-hidden="true"
        class="size-2.5 rounded-full"
        :class="{
          'bg-white/50': state === 'loading',
          'bg-emerald-400': state === 'up',
          'bg-rose-400': state === 'down',
        }"
      />
      {{ t(`health.${state}`) }}
    </p>
    <button
      v-if="state === 'down'"
      type="button"
      class="min-h-11 rounded-full bg-white/10 px-5 font-semibold hover:bg-white/20"
      @click="refresh"
    >
      {{ t('health.retry') }}
    </button>
  </div>
</template>
