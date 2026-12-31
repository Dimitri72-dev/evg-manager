<script setup lang="ts">
import { useId } from 'vue'

defineProps<{ label: string; hint?: string; error?: string }>()
const model = defineModel<string>({ required: true })
const id = useId()
</script>

<template>
  <div class="grid gap-1.5 text-left">
    <label :for="id" class="font-semibold">{{ label }}</label>
    <textarea
      :id="id"
      v-model="model"
      rows="4"
      :aria-invalid="error ? true : undefined"
      :aria-describedby="error || hint ? `${id}-help` : undefined"
      class="w-full rounded-xl border border-slate-400 bg-white px-4 py-3 text-slate-900 aria-invalid:border-rose-600"
    />
    <p v-if="error || hint" :id="`${id}-help`" class="text-sm" :class="error ? 'text-rose-700' : 'text-slate-600'">
      {{ error || hint }}
    </p>
  </div>
</template>
