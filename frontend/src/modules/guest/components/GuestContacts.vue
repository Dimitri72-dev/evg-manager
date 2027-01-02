<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { guestContacts } from '@/modules/contact/api'
import ContactCard from '@/modules/contact/components/ContactCard.vue'
import GuestSection from './GuestSection.vue'

const { t } = useI18n()
const { data: contacts, state } = useAsync(guestContacts)
</script>

<template>
  <FormMessage v-if="state === 'failed'" kind="error" :message="t('contact.failed')" />
  <GuestSection v-else-if="contacts?.length" :title="t('contact.title')" :label="t('guest.nav.contacts')">
    <ContactCard v-for="contact in contacts" :key="contact.id" :contact="contact" />
  </GuestSection>
</template>
