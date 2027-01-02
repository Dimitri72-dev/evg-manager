<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { guestAccommodations } from '@/modules/accommodation/api'
import { formatPeriod } from '@/utils/dates'
import GuestSection from './GuestSection.vue'

defineProps<{ timezone: string }>()

const { t } = useI18n()
const { data: accommodations, state } = useAsync(guestAccommodations)
</script>

<template>
  <FormMessage v-if="state === 'failed'" kind="error" :message="t('accommodation.guest.failed')" />
  <GuestSection v-else-if="accommodations?.length" :title="t('accommodation.guest.title')" :label="t('guest.nav.accommodation')">
    <article v-for="accommodation in accommodations" :key="accommodation.id" class="grid gap-1">
      <h3 class="font-bold break-words text-violet-900">{{ accommodation.name }}</h3>
      <p v-if="accommodation.address" class="break-words">{{ accommodation.address }}</p>
      <p v-if="accommodation.check_in_at">
        {{ formatPeriod(accommodation.check_in_at, accommodation.check_out_at, timezone) }}
      </p>
      <p v-if="accommodation.room" class="font-semibold break-words">
        {{ t('accommodation.guest.room', { name: accommodation.room }) }}
      </p>
      <p v-if="accommodation.description" class="break-words whitespace-pre-line text-slate-700">
        {{ accommodation.description }}
      </p>
      <div v-if="accommodation.access_info" class="mt-1 rounded-2xl bg-violet-50 p-3">
        <h4 class="font-semibold">{{ t('accommodation.access') }}</h4>
        <p class="break-words whitespace-pre-line">{{ accommodation.access_info }}</p>
      </div>
    </article>
  </GuestSection>
</template>
