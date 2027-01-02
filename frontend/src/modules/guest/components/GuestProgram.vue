<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import ExportLinks from '@/modules/planning/components/ExportLinks.vue'
import StepTimes from '@/modules/planning/components/StepTimes.vue'
import { groupByDay } from '@/modules/planning/schedule'
import { guestApi } from '../api'

const props = defineProps<{ timezone: string }>()

const { t } = useI18n()
const { data: steps, state } = useAsync(guestApi.program)
const days = computed(() => groupByDay(steps.value ?? [], props.timezone))
</script>

<template>
  <FormMessage v-if="state === 'failed'" kind="error" :message="t('guest.program.failed')" />
  <!-- Un programme vide ne s'affiche pas : il ne doit pas laisser deviner une surprise. -->
  <section v-else-if="days.length" class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm">
    <h2 class="text-xl font-bold">{{ t('guest.program.title') }}</h2>
    <div v-for="day in days" :key="day.key" class="grid gap-3">
      <h3 class="font-bold text-violet-900 first-letter:uppercase">{{ day.title }}</h3>
      <ol class="grid gap-4 border-l-4 border-violet-200 pl-4">
        <li v-for="step in day.items" :key="step.id" class="grid gap-1">
          <StepTimes :step="step" :timezone="timezone" />
          <p class="font-semibold break-words">{{ step.label }}</p>
          <p v-if="step.place" class="break-words">{{ step.place }}</p>
          <p v-if="step.description" class="break-words whitespace-pre-line text-slate-700">{{ step.description }}</p>
          <p v-if="step.notes" class="break-words whitespace-pre-line text-slate-700">{{ step.notes }}</p>
          <a
            v-if="step.website"
            :href="step.website"
            target="_blank"
            rel="noopener noreferrer"
            class="font-semibold text-violet-800 underline"
          >
            {{ t('guest.program.website') }}
          </a>
        </li>
      </ol>
    </div>
    <ExportLinks :url-of="guestApi.programUrl" />
  </section>
</template>
