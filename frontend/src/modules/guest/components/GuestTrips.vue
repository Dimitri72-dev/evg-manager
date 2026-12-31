<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import { guestTripApi, type GuestTrip } from '@/modules/transport/api'
import TripPlaces from '@/modules/transport/components/TripPlaces.vue'

defineProps<{ timezone: string; isConfirmed: boolean }>()

const { t } = useI18n()
const { pending, failure, submit } = useForm()
const { data: trips, state } = useAsync(guestTripApi.list)
const changed = ref('')

/** Prend ou libere une place ; apres un refus, recharge les places restantes. */
async function change(trip: GuestTrip): Promise<void> {
  changed.value = trip.id
  const action = trip.is_passenger ? guestTripApi.leave : guestTripApi.join
  const ok = await submit(async () => {
    trips.value = await action(trip.id)
  })
  if (!ok) {
    trips.value = await guestTripApi.list().catch(() => trips.value)
  }
}
</script>

<template>
  <FormMessage v-if="state === 'failed'" kind="error" :message="t('transport.guest.failed')" />
  <section v-else-if="trips?.length" class="grid gap-5 rounded-3xl bg-white p-5 shadow-sm">
    <h2 class="text-xl font-bold">{{ t('transport.guest.title') }}</h2>
    <article v-for="trip in trips" :key="trip.id" class="grid gap-3 rounded-2xl bg-violet-50 p-4">
      <div class="grid gap-1">
        <h3 class="font-bold break-words text-violet-900">{{ trip.label }}</h3>
        <TripPlaces :trip="trip" :timezone="timezone" />
        <p class="break-words">{{ t('transport.drivenBy', { name: trip.driver ?? t('transport.noDriver') }) }}</p>
        <p class="font-semibold">
          {{ trip.is_departed ? t('transport.guest.departed') : t('transport.guest.seatsLeft', trip.seats_left) }}
        </p>
      </div>
      <template v-if="trip.is_driver">
        <p class="font-semibold">{{ t('transport.guest.driving') }}</p>
        <p class="break-words">
          {{
            trip.passengers?.length
              ? t('transport.guest.passengers', { names: trip.passengers.join(', ') })
              : t('transport.guest.noPassenger')
          }}
        </p>
      </template>
      <template v-else-if="trip.is_passenger">
        <p class="font-semibold text-emerald-800">{{ t('transport.guest.joined') }}</p>
        <AppButton v-if="!trip.is_departed" variant="secondary" :pending="pending" @click="change(trip)">
          {{ t('transport.guest.leave') }}
        </AppButton>
      </template>
      <template v-else-if="trip.seats_left > 0 && !trip.is_departed">
        <AppButton v-if="isConfirmed" :pending="pending" @click="change(trip)">
          {{ t('transport.guest.join') }}
        </AppButton>
        <p v-else class="text-sm text-slate-600">{{ t('transport.guest.confirmFirst') }}</p>
      </template>
      <FormMessage kind="error" :message="changed === trip.id ? failure : ''" />
    </article>
  </section>
</template>
