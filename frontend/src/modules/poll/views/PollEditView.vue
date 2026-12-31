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
import { pollApi, type PollInput } from '../api'
import DeadlineForm from '../components/DeadlineForm.vue'
import PollForm from '../components/PollForm.vue'

const props = defineProps<{ eventId: string; id?: string }>()

const { t } = useI18n()
const router = useRouter()
const { pending, failure, submit } = useForm()
const { data, state, load } = useAsync(async () => {
  const [event, polls] = await Promise.all([
    eventApi.get(props.eventId),
    props.id ? pollApi.list(props.eventId) : Promise.resolve([]),
  ])
  const poll = polls.find(({ id }) => id === props.id)
  if (props.id && !poll) {
    throw new ApiError(404, '')
  }
  return { event, poll }
})

const backToList = () => router.push({ name: 'polls', params: { eventId: props.eventId } })

/** Cree ou remplace le sondage, puis revient a la liste. */
async function save(input: PollInput): Promise<void> {
  await (props.id ? pollApi.update(props.eventId, props.id, input) : pollApi.create(props.eventId, input))
  await backToList()
}

/** Execute une action sur le sondage existant, puis revient a la liste. */
async function run(action: (eventId: string, id: string) => Promise<void>): Promise<void> {
  if (await submit(() => action(props.eventId, props.id ?? ''))) {
    await backToList()
  }
}

/** Change la date limite ; les erreurs s'affichent dans le formulaire. */
async function saveDeadline(closesAt: string | null): Promise<void> {
  await pollApi.setDeadline(props.eventId, props.id ?? '', closesAt)
  await backToList()
}
</script>

<template>
  <AppLayout :title="t(id ? 'poll.edit' : 'poll.new')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <PollForm
          v-if="!data.poll || data.poll.is_editable"
          :poll="data.poll"
          :timezone="data.event.timezone"
          :save="save"
        />
        <template v-else>
          <p class="text-lg font-bold break-words">{{ data.poll.question }}</p>
          <p class="text-slate-600">{{ t('poll.frozen') }}</p>
          <DeadlineForm
            v-if="!data.poll.is_closed || !data.poll.is_anonymous"
            :poll="data.poll"
            :timezone="data.event.timezone"
            :save="saveDeadline"
          />
        </template>
        <template v-if="data.poll">
          <template v-if="!data.poll.is_closed">
            <p v-if="data.poll.is_anonymous" class="text-slate-600">{{ t('poll.close.anonymous') }}</p>
            <ConfirmButton
              :start-label="t('poll.close.start')"
              :confirm-label="t('poll.close.confirm')"
              :pending="pending"
              @confirm="run(pollApi.close)"
            />
          </template>
          <ConfirmButton
            :start-label="t('poll.delete.start')"
            :confirm-label="t('poll.delete.confirm')"
            :pending="pending"
            @confirm="run(pollApi.remove)"
          />
          <FormMessage kind="error" :message="failure" />
        </template>
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'polls', params: { eventId } }" class="font-semibold text-violet-800 underline">
      {{ t('poll.back') }}
    </RouterLink>
  </AppLayout>
</template>
