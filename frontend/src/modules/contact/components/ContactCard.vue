<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import type { GuestContact } from '../api'

defineProps<{ contact: GuestContact }>()

const { t } = useI18n()
const link = 'inline-flex min-h-11 items-center font-semibold break-all text-violet-800 underline'
</script>

<template>
  <div class="min-w-0">
    <p class="font-bold break-words">{{ contact.name }}</p>
    <p v-if="contact.role" class="break-words text-slate-700">{{ contact.role }}</p>
    <p v-if="contact.phone">
      <a
        :href="`tel:${contact.phone.replace(/[^+\d]/g, '')}`"
        :class="link"
        :aria-label="t('contact.call', { name: contact.name, phone: contact.phone })"
      >
        {{ contact.phone }}
      </a>
    </p>
    <p v-if="contact.email">
      <a
        :href="`mailto:${encodeURIComponent(contact.email)}`"
        :class="link"
        :aria-label="t('contact.write', { name: contact.name, email: contact.email })"
      >
        {{ contact.email }}
      </a>
    </p>
  </div>
</template>
