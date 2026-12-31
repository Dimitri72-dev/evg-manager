<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import AppButton from './AppButton.vue'

defineProps<{ state: 'loading' | 'ready' | 'missing' | 'failed' }>()
defineEmits<{ retry: [] }>()

const { t } = useI18n()
</script>

<template>
  <slot v-if="state === 'ready'" />
  <p v-else-if="state === 'loading'" role="status">{{ t('common.pending') }}</p>
  <p v-else-if="state === 'missing'" role="alert">{{ t('common.missing') }}</p>
  <div v-else role="alert" class="grid justify-items-start gap-3">
    <p>{{ t('common.error') }}</p>
    <AppButton variant="secondary" @click="$emit('retry')">{{ t('common.retry') }}</AppButton>
  </div>
</template>
