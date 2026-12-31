<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import AuthLayout from '@/layouts/AuthLayout.vue'

defineProps<{ email: string }>()

const { t } = useI18n()
</script>

<template>
  <AuthLayout :title="t('user.sent.title')">
    <p role="status" class="break-words">{{ t('user.sent.body', { email }) }}</p>
    <RouterLink to="/connexion" class="font-semibold text-violet-800 underline">
      {{ t('user.forgot.back') }}
    </RouterLink>
  </AuthLayout>
</template>
