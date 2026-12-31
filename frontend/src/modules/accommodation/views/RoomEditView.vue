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
import { accommodationApi, type RoomInput } from '../api'
import RoomForm from '../components/RoomForm.vue'

const props = defineProps<{ eventId: string; accommodationId: string; id?: string }>()

const { t } = useI18n()
const router = useRouter()
const { pending, failure, submit } = useForm()
const { data, state, load } = useAsync(async () => {
  const { accommodations, participants } = await accommodationApi.list(props.eventId)
  const accommodation = accommodations.find(({ id }) => id === props.accommodationId)
  const room = accommodation?.rooms.find(({ id }) => id === props.id)
  if (!accommodation || (props.id && !room)) {
    throw new ApiError(404, '')
  }
  return { accommodation, room, participants }
})

const backToList = () => router.push({ name: 'accommodations', params: { eventId: props.eventId } })

/** Ajoute ou remplace la chambre, puis revient a la liste. */
async function save(input: RoomInput): Promise<void> {
  const { eventId, accommodationId, id } = props
  await (id
    ? accommodationApi.updateRoom(eventId, accommodationId, id, input)
    : accommodationApi.addRoom(eventId, accommodationId, input))
  await backToList()
}

/** Supprime la chambre. */
async function remove(id: string): Promise<void> {
  if (await submit(() => accommodationApi.removeRoom(props.eventId, props.accommodationId, id))) {
    await backToList()
  }
}
</script>

<template>
  <AppLayout :title="t(id ? 'accommodation.room.edit' : 'accommodation.room.new')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <p class="text-lg break-words">{{ data.accommodation.name }}</p>
        <RoomForm
          :accommodation="data.accommodation"
          :room="data.room"
          :participants="data.participants"
          :save="save"
        />
        <ConfirmButton
          v-if="id"
          :start-label="t('accommodation.room.delete.start')"
          :confirm-label="t('accommodation.room.delete.confirm')"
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
