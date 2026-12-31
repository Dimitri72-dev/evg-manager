<script setup lang="ts">
import { computed, ref, useId } from 'vue'
import { useI18n } from 'vue-i18n'

defineOptions({ inheritAttrs: false })

const props = defineProps<{
  label: string
  type?: 'text' | 'email' | 'password' | 'date' | 'datetime-local'
  hint?: string
  error?: string
}>()
const model = defineModel<string>({ required: true })

const { t } = useI18n()
const id = useId()
const revealed = ref(false)
const inputType = computed(() => (props.type === 'password' && revealed.value ? 'text' : (props.type ?? 'text')))
</script>

<template>
  <div class="grid gap-1.5 text-left">
    <label :for="id" class="font-semibold">{{ label }}</label>
    <div class="relative">
      <input
        v-bind="$attrs"
        :id="id"
        v-model="model"
        :type="inputType"
        :aria-invalid="error ? true : undefined"
        :aria-describedby="error || hint ? `${id}-help` : undefined"
        class="min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 text-slate-900 aria-invalid:border-rose-600"
        :class="{ 'pr-14': type === 'password' }"
      />
      <button
        v-if="type === 'password'"
        type="button"
        class="absolute inset-y-0 right-0 grid w-12 place-items-center rounded-r-xl text-slate-600"
        :aria-label="revealed ? t('common.hidePassword') : t('common.showPassword')"
        @click="revealed = !revealed"
      >
        <svg
          aria-hidden="true"
          viewBox="0 0 24 24"
          class="size-5"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
        >
          <path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z" />
          <circle cx="12" cy="12" r="3" />
          <path v-if="revealed" d="M4 4l16 16" />
        </svg>
      </button>
    </div>
    <p v-if="error || hint" :id="`${id}-help`" class="text-sm" :class="error ? 'text-rose-700' : 'text-slate-600'">
      {{ error || hint }}
    </p>
  </div>
</template>
