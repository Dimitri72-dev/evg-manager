<script setup lang="ts">
import { ref, shallowRef } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import AsyncState from '@/components/AsyncState.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import { useSecretFragment } from '@/composables/useSecretFragment'
import GuestLayout from '@/layouts/GuestLayout.vue'
import { ApiError } from '@/services/http'
import { formatPeriod } from '@/utils/dates'
import { guestApi, type GuestSpace } from '../api'
import GuestAccommodations from '../components/GuestAccommodations.vue'
import GuestContacts from '../components/GuestContacts.vue'
import GuestDates from '../components/GuestDates.vue'
import GuestFinances from '../components/GuestFinances.vue'
import GuestGallery from '../components/GuestGallery.vue'
import GuestMap from '../components/GuestMap.vue'
import GuestNav from '../components/GuestNav.vue'
import GuestPolls from '../components/GuestPolls.vue'
import GuestProfileForm from '../components/GuestProfileForm.vue'
import GuestProgram from '../components/GuestProgram.vue'
import GuestSection from '../components/GuestSection.vue'
import GuestTrips from '../components/GuestTrips.vue'
import RsvpForm from '../components/RsvpForm.vue'
import { provideSections } from '../sections'

const { t } = useI18n()
const { pending, failure, submit } = useForm()

const token = useSecretFragment()
const sections = provideSections()

const space = shallowRef<GuestSpace | null>(null)
const invalid = ref(false)

const { state, load } = useAsync(async () => {
  try {
    space.value = token ? await guestApi.open(token) : await guestApi.get()
  } catch (error) {
    if (!(error instanceof ApiError) || error.status !== 401) {
      throw error
    }
    invalid.value = true
  }
})

/** Oublie le participant sur cet appareil. */
async function leave(): Promise<void> {
  if (await submit(() => guestApi.leave())) {
    space.value = null
    invalid.value = true
  }
}
</script>

<template>
  <GuestLayout>
    <AsyncState :state="state" @retry="load">
      <section v-if="invalid" class="grid gap-3 rounded-3xl bg-white p-6 shadow-sm">
        <h1 class="text-2xl font-extrabold">{{ t('guest.invalid.title') }}</h1>
        <p>{{ t('guest.invalid.body') }}</p>
      </section>
      <template v-else-if="space">
        <header class="grid gap-1 text-center">
          <p class="text-lg">{{ t('guest.hello', { name: space.participant.display_name }) }}</p>
          <h1 class="text-3xl font-extrabold text-balance break-words text-violet-900">{{ space.event.name }}</h1>
          <p>
            {{
              space.event.starts_at
                ? formatPeriod(space.event.starts_at, space.event.ends_at, space.event.timezone)
                : t('event.noDate')
            }}
          </p>
          <p v-if="space.event.location" class="font-semibold break-words">{{ space.event.location }}</p>
        </header>
        <RsvpForm :status="space.participant.status" @change="space = $event" />
        <GuestDates v-if="space.participant.status !== 'declined'" />
        <GuestPolls :timezone="space.event.timezone" />
        <!-- Seul le futur marie n'a pas de reglage des rappels. -->
        <GuestGallery
          :key="`photos-${space.participant.status}`"
          :is-honoree="space.participant.accepts_reminders === undefined"
        />
        <GuestProgram :timezone="space.event.timezone" />
        <!-- Recharge quand la reponse change : l'acces est reserve a ceux qui viennent. -->
        <GuestAccommodations :key="space.participant.status" :timezone="space.event.timezone" />
        <GuestTrips :timezone="space.event.timezone" :is-confirmed="space.participant.status === 'confirmed'" />
        <GuestMap />
        <GuestContacts />
        <GuestSection v-if="space.event.description" :title="t('guest.description')" :label="t('guest.nav.description')">
          <p class="break-words whitespace-pre-line">{{ space.event.description }}</p>
        </GuestSection>
        <GuestSection v-if="space.event.practical_info" :title="t('guest.practicalInfo')" :label="t('guest.nav.practicalInfo')">
          <p class="break-words whitespace-pre-line">{{ space.event.practical_info }}</p>
        </GuestSection>
        <GuestFinances />
        <GuestProfileForm :participant="space.participant" />
        <footer class="grid gap-2 text-center">
          <AppButton variant="secondary" :pending="pending" @click="leave">{{ t('guest.leave') }}</AppButton>
          <p class="text-sm text-slate-600">{{ t('guest.leaveHint') }}</p>
          <FormMessage kind="error" :message="failure" />
        </footer>
      </template>
    </AsyncState>
    <template #nav><GuestNav :sections="sections" /></template>
  </GuestLayout>
</template>
