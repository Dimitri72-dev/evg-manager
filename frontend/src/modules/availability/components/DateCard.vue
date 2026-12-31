<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import ConfirmButton from '@/components/ConfirmButton.vue'
import { ANSWERS, type Answer, type DateSummary } from '../api'
import AnswerButtons from './AnswerButtons.vue'
import DateRange from './DateRange.vue'

const props = defineProps<{
  eventId: string
  option: DateSummary
  isDateSet: boolean
  canManage: boolean
  pending: boolean
}>()
defineEmits<{ answer: [answer: Answer]; remove: [] }>()

const { t } = useI18n()
const groups = computed(() =>
  ANSWERS.map((answer) => ({ answer, names: props.option.names[answer] })).filter(({ names }) => names.length),
)
</script>

<template>
  <article
    class="grid gap-3 rounded-3xl border-2 bg-white p-5 shadow-sm"
    :class="option.is_best ? 'border-emerald-700' : 'border-transparent'"
  >
    <header class="grid justify-items-start gap-1">
      <p v-if="option.is_best" class="rounded-full bg-emerald-700 px-3 py-1 text-sm font-bold text-white">
        {{ t('availability.best') }}
      </p>
      <h2 class="text-lg font-bold first-letter:uppercase">
        <DateRange :starts-on="option.starts_on" :ends-on="option.ends_on" />
      </h2>
      <p v-if="option.honoree_answer === 'no'" class="font-semibold text-rose-700">
        {{ t('availability.honoreeNo') }}
      </p>
    </header>
    <dl v-if="groups.length" class="grid gap-2">
      <div v-for="{ answer, names } in groups" :key="answer">
        <dt class="font-semibold">{{ t(`availability.names.${answer}`, { count: names.length }) }}</dt>
        <dd class="break-words text-slate-700">{{ names.join(', ') }}</dd>
      </div>
    </dl>
    <template v-if="!isDateSet">
      <p class="font-semibold">{{ t('availability.mine') }}</p>
      <AnswerButtons :option="option" :pending="pending" @answer="$emit('answer', $event)" />
    </template>
    <template v-if="canManage">
      <RouterLink
        v-if="!isDateSet"
        :to="{
          name: 'event-edit',
          params: { id: eventId },
          query: { debut: option.starts_on, fin: option.ends_on },
        }"
        class="font-semibold text-violet-800 underline"
      >
        {{ t('availability.choose') }}
      </RouterLink>
      <ConfirmButton
        :start-label="t('availability.delete.start')"
        :confirm-label="t('availability.delete.confirm')"
        :pending="pending"
        @confirm="$emit('remove')"
      />
    </template>
  </article>
</template>
