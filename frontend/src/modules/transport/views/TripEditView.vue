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
import { tripApi, type TripInput } from '../api'
import PassengerList from '../components/PassengerList.vue'
import TripForm from '../components/TripForm.vue'

const props = defineProps<{ eventId: string; id?: string }>()

const { t } = useI18n()
const router = useRouter()
const { pending, failure, submit } = useForm()

/** Charge l'evenement, les participants et le trajet a modifier. */
async function fetchTrip() {
  const [event, { trips, participants }] = await Promise.all([eventApi.get(props.eventId), tripApi.list(props.eventId)])
  const trip = trips.find(({ id }) => id === props.id)
  if (props.id && !trip) {
    throw new ApiError(404, '')
  }
  return { event, trip, participants }
}
const { data, state, load } = useAsync(fetchTrip)

const backToList = () => router.push({ name: 'trips', params: { eventId: props.eventId } })

/** Cree ou remplace le trajet, puis revient a la liste. */
async function save(input: TripInput): Promise<void> {
  await (props.id ? tripApi.update(props.eventId, props.id, input) : tripApi.create(props.eventId, input))
  await backToList()
}

/** Inscrit ou retire un passager, puis recharge : un participant a pu s'inscrire entre-temps. */
async function changePassenger(action: typeof tripApi.addPassenger, participantId: string): Promise<void> {
  try {
    await action(props.eventId, props.id ?? '', participantId)
  } finally {
    data.value = await fetchTrip().catch(() => data.value)
  }
}

/** Supprime le trajet. */
async function remove(id: string): Promise<void> {
  if (await submit(() => tripApi.remove(props.eventId, id))) {
    await backToList()
  }
}
</script>

<template>
  <AppLayout :title="t(id ? 'transport.edit' : 'transport.new')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <PassengerList
          v-if="data.trip"
          :trip="data.trip"
          :participants="data.participants"
          :add="(participantId) => changePassenger(tripApi.addPassenger, participantId)"
          :remove="(participantId) => changePassenger(tripApi.removePassenger, participantId)"
        />
        <TripForm
          :trip="data.trip"
          :participants="data.participants"
          :timezone="data.event.timezone"
          :save="save"
        />
        <ConfirmButton
          v-if="id"
          :start-label="t('transport.delete.start')"
          :confirm-label="t('transport.delete.confirm')"
          :pending="pending"
          @confirm="remove(id)"
        />
        <FormMessage kind="error" :message="failure" />
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'trips', params: { eventId } }" class="font-semibold text-violet-800 underline">
      {{ t('transport.back') }}
    </RouterLink>
  </AppLayout>
</template>
