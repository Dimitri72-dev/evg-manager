<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import type { Section } from '../sections'

defineProps<{ sections: Section[] }>()

const { t } = useI18n()

/** Va a une partie. Pas d'ancre dans l'adresse : apres le #, la page lit un jeton. */
function go({ element }: Section): void {
  element.scrollIntoView({ block: 'start' })
  element.querySelector('h2')?.focus({ preventScroll: true })
}
</script>

<template>
  <nav
    v-if="sections.length > 2"
    :aria-label="t('guest.nav.label')"
    class="sticky bottom-0 z-10 border-t border-violet-200 bg-white"
  >
    <ul class="mx-auto flex max-w-lg gap-2 overflow-x-auto p-2">
      <li v-for="section in sections" :key="section.label">
        <button
          type="button"
          class="min-h-11 rounded-full bg-violet-100 px-4 font-semibold whitespace-nowrap text-violet-900"
          @click="go(section)"
        >
          {{ section.label }}
        </button>
      </li>
    </ul>
  </nav>
</template>
