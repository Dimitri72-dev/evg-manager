<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { guestMap } from '@/modules/map/api'
import PlaceMap from '@/modules/map/components/PlaceMap.vue'

const { t } = useI18n()
const { data: points, state } = useAsync(guestMap)
</script>

<template>
  <FormMessage v-if="state === 'failed'" kind="error" :message="t('map.failed')" />
  <section v-else-if="points?.length" class="grid gap-5 rounded-3xl bg-white p-5 shadow-sm">
    <h2 class="text-xl font-bold">{{ t('map.title') }}</h2>
    <PlaceMap :points="points" />
  </section>
</template>
