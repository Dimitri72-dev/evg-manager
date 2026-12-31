<script setup lang="ts">
import { useId } from 'vue'

defineProps<{ label: string; hint?: string; error?: string }>()
const model = defineModel<boolean>({ required: true })
const id = useId()
</script>

<template>
  <div class="grid gap-1 text-left">
    <label class="flex min-h-11 items-center gap-3 font-semibold">
      <input
        v-model="model"
        type="checkbox"
        class="size-5 shrink-0 accent-violet-800"
        :aria-invalid="error ? true : undefined"
        :aria-describedby="error || hint ? `${id}-help` : undefined"
      />
      {{ label }}
    </label>
    <p v-if="error || hint" :id="`${id}-help`" class="text-sm" :class="error ? 'text-rose-700' : 'text-slate-600'">
      {{ error || hint }}
    </p>
  </div>
</template>
