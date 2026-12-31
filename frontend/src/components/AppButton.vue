<script setup lang="ts">
import { useI18n } from 'vue-i18n'

const { variant = 'primary', type = 'button' } = defineProps<{
  variant?: 'primary' | 'secondary' | 'danger'
  type?: 'button' | 'submit'
  pending?: boolean
}>()

const { t } = useI18n()
const styles = {
  primary: 'bg-violet-800 text-white hover:bg-violet-900',
  secondary: 'bg-slate-100 text-slate-900 hover:bg-slate-200',
  danger: 'bg-rose-700 text-white hover:bg-rose-800',
}
</script>

<template>
  <button
    :type="type"
    :disabled="pending"
    class="min-h-12 rounded-full px-6 font-bold disabled:opacity-60"
    :class="styles[variant]"
  >
    <template v-if="pending">{{ t('common.pending') }}</template>
    <slot v-else />
  </button>
</template>
