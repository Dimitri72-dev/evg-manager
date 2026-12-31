<script setup lang="ts">
defineProps<{ kind: 'error' | 'success'; message: string }>()
</script>

<template>
  <!-- L'element reste present : les lecteurs d'ecran annoncent ses changements. -->
  <div :role="kind === 'error' ? 'alert' : 'status'">
    <p
      v-if="message"
      class="rounded-xl px-4 py-3 text-left"
      :class="kind === 'error' ? 'bg-rose-100 text-rose-900' : 'bg-emerald-100 text-emerald-900'"
    >
      {{ message }}
    </p>
  </div>
</template>
