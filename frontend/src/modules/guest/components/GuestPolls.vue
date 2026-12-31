<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { guestPollApi } from '@/modules/poll/api'
import PollCard from '@/modules/poll/components/PollCard.vue'

defineProps<{ timezone: string }>()

const { t } = useI18n()
const { data: polls, state } = useAsync(guestPollApi.list)

/** Vote et affiche les resultats a jour. */
async function cast(id: string, optionIds: string[]): Promise<void> {
  polls.value = await guestPollApi.vote(id, optionIds)
}
</script>

<template>
  <FormMessage v-if="state === 'failed'" kind="error" :message="t('poll.failed')" />
  <section v-else-if="polls?.length" class="grid gap-3">
    <h2 class="text-xl font-bold">{{ t('poll.title') }}</h2>
    <PollCard
      v-for="poll in polls"
      :key="poll.id"
      :poll="poll"
      :timezone="timezone"
      :cast="(optionIds) => cast(poll.id, optionIds)"
    />
  </section>
</template>
