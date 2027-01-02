<script setup lang="ts">
import { useTemplateRef } from 'vue'
import { useSection } from '../sections'

const props = defineProps<{
  title: string
  /** Nom court, dans le sommaire. */
  label: string
  intro?: string
  /** Sans fond, quand le contenu a deja ses propres cartes. */
  plain?: boolean
}>()

const section = useTemplateRef('section')
useSection(props.label, section)
</script>

<template>
  <section ref="section" class="grid scroll-mt-4 gap-4" :class="{ 'rounded-3xl bg-white p-5 shadow-sm': !plain }">
    <header>
      <!-- tabindex : le sommaire y place le focus, pour le clavier et les lecteurs d'ecran. -->
      <h2 tabindex="-1" class="text-xl font-bold outline-none">{{ title }}</h2>
      <p v-if="intro" class="text-slate-600">{{ intro }}</p>
    </header>
    <slot />
  </section>
</template>
