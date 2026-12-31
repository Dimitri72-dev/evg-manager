<script setup lang="ts">
import { useId } from 'vue'

defineProps<{ label: string; options: { value: string; label: string }[]; hint?: string; error?: string }>()
const model = defineModel<string>({ required: true })
const id = useId()
</script>

<template>
  <div class="grid gap-1.5 text-left">
    <label :for="id" class="font-semibold">{{ label }}</label>
    <select
      :id="id"
      v-model="model"
      :aria-invalid="error ? true : undefined"
      :aria-describedby="error || hint ? `${id}-help` : undefined"
      class="min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 aria-invalid:border-rose-600"
    >
      <option v-for="option in options" :key="option.value" :value="option.value">{{ option.label }}</option>
    </select>
    <p v-if="error || hint" :id="`${id}-help`" class="text-sm" :class="error ? 'text-rose-700' : 'text-slate-600'">
      {{ error || hint }}
    </p>
  </div>
</template>
