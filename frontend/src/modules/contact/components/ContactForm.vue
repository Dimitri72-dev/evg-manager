<script setup lang="ts">
import { reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextField from '@/components/TextField.vue'
import VisibilityField from '@/components/VisibilityField.vue'
import { useForm } from '@/composables/useForm'
import type { Contact, ContactInput } from '../api'

const props = defineProps<{ contact?: Contact; save: (input: ContactInput) => Promise<void> }>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()
const fields = reactive({
  name: props.contact?.name ?? '',
  role: props.contact?.role ?? '',
  phone: props.contact?.phone ?? '',
  email: props.contact?.email ?? '',
  visibility: props.contact?.visibility ?? ('participants' as const),
})

/** Envoie la fiche ; un champ vide est transmis comme null. */
const send = () =>
  submit(() =>
    props.save({
      name: fields.name,
      role: fields.role || null,
      phone: fields.phone || null,
      email: fields.email || null,
      visibility: fields.visibility,
    }),
  )
</script>

<template>
  <form class="grid gap-5 rounded-3xl bg-white p-5 shadow-sm sm:p-8" novalidate @submit.prevent="send">
    <!-- autocomplete : ce sont les coordonnees d'une autre personne. -->
    <TextField
      v-model="fields.name"
      :label="t('contact.name')"
      autocomplete="off"
      required
      maxlength="120"
      :error="errors.name"
    />
    <TextField
      v-model="fields.role"
      :label="t('contact.role')"
      :hint="t('contact.roleHint')"
      maxlength="120"
      :error="errors.role"
    />
    <TextField
      v-model="fields.phone"
      :label="t('participant.phone')"
      autocomplete="off"
      inputmode="tel"
      maxlength="30"
      :error="errors.phone"
    />
    <TextField
      v-model="fields.email"
      :label="t('participant.email')"
      type="email"
      autocomplete="off"
      :error="errors.email"
    />
    <VisibilityField v-model="fields.visibility" :hint="t('contact.consent')" :error="errors.visibility" />
    <FormMessage kind="error" :message="failure" />
    <AppButton type="submit" :pending="pending">{{ t('common.save') }}</AppButton>
  </form>
</template>
