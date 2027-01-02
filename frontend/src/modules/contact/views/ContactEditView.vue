<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import AsyncState from '@/components/AsyncState.vue'
import ConfirmButton from '@/components/ConfirmButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import AppLayout from '@/layouts/AppLayout.vue'
import { ApiError } from '@/services/http'
import { contactApi, type ContactInput } from '../api'
import ContactForm from '../components/ContactForm.vue'

const props = defineProps<{ eventId: string; id?: string }>()

const { t } = useI18n()
const router = useRouter()
const { pending, failure, submit } = useForm()
const {
  data: contact,
  state,
  load,
} = useAsync(async () => {
  if (!props.id) {
    return null
  }
  const found = (await contactApi.list(props.eventId)).find(({ id }) => id === props.id)
  if (!found) {
    throw new ApiError(404, '')
  }
  return found
})

const backToList = () => router.push({ name: 'contacts', params: { eventId: props.eventId } })

/** Cree ou remplace le contact, puis revient a la liste. */
async function save(input: ContactInput): Promise<void> {
  await (props.id ? contactApi.update(props.eventId, props.id, input) : contactApi.create(props.eventId, input))
  await backToList()
}

/** Supprime le contact. */
async function remove(id: string): Promise<void> {
  if (await submit(() => contactApi.remove(props.eventId, id))) {
    await backToList()
  }
}
</script>

<template>
  <AppLayout :title="id ? t('contact.edit') : t('contact.new')">
    <AsyncState :state="state" @retry="load">
      <ContactForm :contact="contact ?? undefined" :save="save" />
      <template v-if="contact">
        <ConfirmButton
          :start-label="t('contact.delete.start')"
          :confirm-label="t('contact.delete.confirm')"
          :pending="pending"
          @confirm="remove(contact.id)"
        />
        <FormMessage kind="error" :message="failure" />
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'contacts', params: { eventId } }" class="font-semibold text-violet-800 underline">
      {{ t('contact.back') }}
    </RouterLink>
  </AppLayout>
</template>
