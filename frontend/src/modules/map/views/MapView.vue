<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import AsyncState from '@/components/AsyncState.vue'
import { useAsync } from '@/composables/useAsync'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventMap } from '../api'
import PlaceMap from '../components/PlaceMap.vue'

const props = defineProps<{ eventId: string }>()

const { t } = useI18n()
const { data: points, state, load } = useAsync(() => eventMap(props.eventId))
</script>

<template>
  <AppLayout :title="t('map.title')">
    <AsyncState :state="state" @retry="load">
      <p v-if="!points?.length" class="text-slate-600">{{ t('map.empty') }}</p>
      <section v-else class="grid gap-5 rounded-3xl bg-white p-5 shadow-sm">
        <PlaceMap :points="points" />
      </section>
    </AsyncState>
    <nav class="flex flex-wrap gap-x-6 gap-y-3 font-semibold text-violet-800 underline">
      <RouterLink :to="{ name: 'planning', params: { eventId } }">{{ t('program.planning') }}</RouterLink>
      <RouterLink :to="{ name: 'event', params: { id: eventId } }">{{ t('participant.back') }}</RouterLink>
    </nav>
  </AppLayout>
</template>
