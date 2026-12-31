<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import AsyncState from '@/components/AsyncState.vue'
import ConfirmButton from '@/components/ConfirmButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '@/modules/event/api'
import { ApiError } from '@/services/http'
import { accommodationApi, type AccommodationInput } from '../api'
import AccommodationForm from '../components/AccommodationForm.vue'

const props = defineProps<{ eventId: string; id?: string }>()

const { t } = useI18n()
const router = useRouter()
const { pending, failure, submit } = useForm()
const { data, state, load } = useAsync(async () => {
  const [event, { accommodations }] = await Promise.all([
    eventApi.get(props.eventId),
    accommodationApi.list(props.eventId),
  ])
  const accommodation = accommodations.find(({ id }) => id === props.id)
  if (props.id && !accommodation) {
    throw new ApiError(404, '')
  }
  return { event, accommodation }
})

const backToList = () => router.push({ name: 'accommodations', params: { eventId: props.eventId } })

/** Cree ou remplace le logement, puis revient a la liste. */
async function save(input: AccommodationInput): Promise<void> {
  await (props.id
    ? accommodationApi.update(props.eventId, props.id, input)
    : accommodationApi.create(props.eventId, input))
  await backToList()
}

/** Supprime le logement et ses chambres. */
async function remove(id: string): Promise<void> {
  if (await submit(() => accommodationApi.remove(props.eventId, id))) {
    await backToList()
  }
}
</script>

<template>
  <AppLayout :title="t(id ? 'accommodation.edit' : 'accommodation.new')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <AccommodationForm :accommodation="data.accommodation" :timezone="data.event.timezone" :save="save" />
        <ConfirmButton
          v-if="id"
          :start-label="t('accommodation.delete.start')"
          :confirm-label="t('accommodation.delete.confirm')"
          :pending="pending"
          @confirm="remove(id)"
        />
        <FormMessage kind="error" :message="failure" />
      </template>
    </AsyncState>
    <RouterLink
      :to="{ name: 'accommodations', params: { eventId } }"
      class="font-semibold text-violet-800 underline"
    >
      {{ t('accommodation.back') }}
    </RouterLink>
  </AppLayout>
</template>
