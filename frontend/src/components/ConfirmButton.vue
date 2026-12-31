<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from './AppButton.vue'

defineProps<{ startLabel: string; confirmLabel: string; pending?: boolean }>()
defineEmits<{ confirm: [] }>()

const { t } = useI18n()
const confirming = ref(false)
</script>

<template>
  <div class="grid gap-3">
    <AppButton v-if="!confirming" variant="secondary" @click="confirming = true">{{ startLabel }}</AppButton>
    <template v-else>
      <AppButton variant="danger" :pending="pending" @click="$emit('confirm')">{{ confirmLabel }}</AppButton>
      <AppButton variant="secondary" @click="confirming = false">{{ t('common.cancel') }}</AppButton>
    </template>
  </div>
</template>
