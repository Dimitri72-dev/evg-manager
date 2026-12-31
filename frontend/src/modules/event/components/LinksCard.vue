<script setup lang="ts">
defineProps<{ eventId: string; title: string; intro: string; links: { name: string; label: string }[] }>()
</script>

<template>
  <section class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm">
    <header>
      <h2 class="text-xl font-bold">{{ title }}</h2>
      <p class="text-slate-600">{{ intro }}</p>
    </header>
    <slot />
    <RouterLink
      v-for="link in links"
      :key="link.name"
      :to="{ name: link.name, params: { eventId } }"
      class="rounded-full bg-violet-800 px-6 py-3 text-center font-bold text-white hover:bg-violet-900"
    >
      {{ link.label }}
    </RouterLink>
  </section>
</template>
