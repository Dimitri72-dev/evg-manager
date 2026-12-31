<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { formatCalendarWeekday } from '@/utils/dates'
import { ANSWERS, type Answer, type DateOption } from '../api'

defineProps<{ option: DateOption; pending: boolean }>()
defineEmits<{ answer: [answer: Answer] }>()

const { t } = useI18n()
</script>

<template>
  <div
    role="group"
    class="grid grid-cols-[1fr_1.4fr_1fr] gap-2"
    :aria-label="t('availability.answerFor', { date: formatCalendarWeekday(option.starts_on) })"
  >
    <button
      v-for="answer in ANSWERS"
      :key="answer"
      type="button"
      :aria-pressed="option.my_answer === answer"
      :disabled="pending"
      class="min-h-12 rounded-full border-2 border-violet-800 px-1 font-bold whitespace-nowrap text-violet-900 aria-pressed:bg-violet-800 aria-pressed:text-white"
      @click="$emit('answer', answer)"
    >
      {{ t(`availability.answer.${answer}`) }}
    </button>
  </div>
</template>
