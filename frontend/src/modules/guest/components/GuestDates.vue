<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import { guestDateApi, type Answer } from '@/modules/availability/api'
import AnswerButtons from '@/modules/availability/components/AnswerButtons.vue'
import DateRange from '@/modules/availability/components/DateRange.vue'

const { t } = useI18n()
const { pending, failure, submit } = useForm()
const { data: options, state } = useAsync(guestDateApi.list)
const saved = ref(false)

/** Enregistre une disponibilite, modifiable jusqu'au choix de la date. */
async function answer(id: string, value: Answer): Promise<void> {
  saved.value = false
  saved.value = await submit(async () => {
    options.value = await guestDateApi.answer(id, value)
  })
}
</script>

<template>
  <FormMessage v-if="state === 'failed'" kind="error" :message="t('availability.guest.failed')" />
  <section v-else-if="options?.length" class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm">
    <header>
      <h2 class="text-xl font-bold">{{ t('availability.guest.title') }}</h2>
      <p class="text-slate-600">{{ t('availability.guest.intro') }}</p>
    </header>
    <div v-for="option in options" :key="option.id" class="grid gap-2">
      <h3 class="font-semibold first-letter:uppercase">
        <DateRange :starts-on="option.starts_on" :ends-on="option.ends_on" />
      </h3>
      <AnswerButtons :option="option" :pending="pending" @answer="(value) => answer(option.id, value)" />
    </div>
    <FormMessage kind="error" :message="failure" />
    <FormMessage kind="success" :message="saved ? t('availability.guest.saved') : ''" />
  </section>
</template>
