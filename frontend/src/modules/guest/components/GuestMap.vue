<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { guestMap } from '@/modules/map/api'
import PlaceMap from '@/modules/map/components/PlaceMap.vue'
import GuestSection from './GuestSection.vue'

const { t } = useI18n()
const { data: points, state } = useAsync(guestMap)
</script>

<template>
  <FormMessage v-if="state === 'failed'" kind="error" :message="t('map.failed')" />
  <GuestSection v-else-if="points?.length" :title="t('map.title')" :label="t('guest.nav.map')">
    <PlaceMap :points="points" />
  </GuestSection>
</template>
