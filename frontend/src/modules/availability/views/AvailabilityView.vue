<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import AsyncState from '@/components/AsyncState.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextField from '@/components/TextField.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '@/modules/event/api'
import { availabilityApi } from '../api'
import DateCard from '../components/DateCard.vue'

const props = defineProps<{ eventId: string }>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()
const startsOn = ref('')
const endsOn = ref('')
const { data, state, load } = useAsync(async () => {
  const [event, availability] = await Promise.all([eventApi.get(props.eventId), availabilityApi.get(props.eventId)])
  return { event, availability }
})

/** Execute une ecriture, puis recharge la synthese calculee par l'API. */
function change(action: () => Promise<void>): Promise<boolean> {
  return submit(async () => {
    await action()
    const availability = await availabilityApi.get(props.eventId)
    if (data.value) {
      data.value = { ...data.value, availability }
    }
  })
}

/** Propose une date. */
async function add(): Promise<void> {
  if (await change(() => availabilityApi.add(props.eventId, startsOn.value, endsOn.value || null))) {
    startsOn.value = ''
    endsOn.value = ''
  }
}
</script>

<template>
  <AppLayout :title="t('availability.title')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <p v-if="data.availability.is_date_set" class="rounded-2xl bg-amber-100 p-4 text-amber-950">
          {{ t('availability.dateSet') }}
        </p>
        <p v-if="!data.availability.options.length" class="text-slate-600">{{ t('availability.empty') }}</p>
        <FormMessage kind="error" :message="failure" />
        <DateCard
          v-for="option in data.availability.options"
          :key="option.id"
          :event-id="eventId"
          :option="option"
          :is-date-set="data.availability.is_date_set"
          :can-manage="data.event.can.update"
          :pending="pending"
          @answer="(answer) => change(() => availabilityApi.answer(eventId, option.id, answer))"
          @remove="change(() => availabilityApi.remove(eventId, option.id))"
        />
        <p
          v-if="data.availability.options.length && data.availability.awaiting.length"
          class="break-words text-slate-700"
        >
          {{ t('availability.awaiting', { names: data.availability.awaiting.join(', ') }) }}
        </p>
        <form
          v-if="data.event.can.update && !data.availability.is_date_set"
          class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm"
          novalidate
          @submit.prevent="add"
        >
          <h2 class="text-xl font-bold">{{ t('availability.add.title') }}</h2>
          <TextField
            v-model="startsOn"
            :label="t('availability.add.start')"
            type="date"
            required
            :error="errors.starts_on"
          />
          <TextField
            v-model="endsOn"
            :label="t('availability.add.end')"
            type="date"
            :hint="t('availability.add.endHint')"
            :error="errors.ends_on"
          />
          <AppButton type="submit" :pending="pending">{{ t('availability.add.submit') }}</AppButton>
        </form>
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'event', params: { id: eventId } }" class="font-semibold text-violet-800 underline">
      {{ t('participant.back') }}
    </RouterLink>
  </AppLayout>
</template>
