<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import SelectField from '@/components/SelectField.vue'
import { useForm } from '@/composables/useForm'
import type { Traveller, Trip } from '../api'

const props = defineProps<{
  trip: Trip
  participants: Traveller[]
  add: (participantId: string) => Promise<void>
  remove: (participantId: string) => Promise<void>
}>()

const { t } = useI18n()
const { pending, failure, submit } = useForm()
const chosen = ref('')

const passengers = computed(() => props.participants.filter(({ id }) => props.trip.passenger_ids.includes(id)))
const choices = computed(() => [
  { value: '', label: t('transport.passengers.choose') },
  ...props.participants
    .filter(
      ({ id, status }) => status !== 'declined' && id !== props.trip.driver_id && !props.trip.passenger_ids.includes(id),
    )
    .map((person) => ({ value: person.id, label: person.display_name })),
])

/** Inscrit la personne choisie ; l'API refuse si le vehicule est plein. */
async function addChosen(): Promise<void> {
  if (chosen.value && (await submit(() => props.add(chosen.value)))) {
    chosen.value = ''
  }
}
</script>

<template>
  <section class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm">
    <header class="flex justify-between gap-3">
      <h2 class="text-xl font-bold">{{ t('transport.passengers.title') }}</h2>
      <p role="status">{{ t('transport.taken', { count: trip.passenger_ids.length, seats: trip.seats }) }}</p>
    </header>
    <p v-if="!passengers.length" class="text-slate-600">{{ t('transport.passengers.none') }}</p>
    <ul v-else class="grid gap-2">
      <li v-for="person in passengers" :key="person.id" class="flex items-center justify-between gap-3">
        <span class="min-w-0 break-words">
          {{ person.display_name }}
          <span v-if="person.status === 'declined'" class="text-sm text-slate-600">
            ({{ t('transport.declined') }})
          </span>
        </span>
        <button
          type="button"
          class="min-h-11 shrink-0 font-semibold text-violet-800 underline disabled:opacity-50"
          :disabled="pending"
          @click="submit(() => remove(person.id))"
        >
          {{ t('transport.passengers.remove', { name: person.display_name }) }}
        </button>
      </li>
    </ul>
    <form
      v-if="choices.length > 1 && trip.passenger_ids.length < trip.seats"
      class="grid gap-3"
      novalidate
      @submit.prevent="addChosen"
    >
      <SelectField v-model="chosen" :label="t('transport.passengers.add')" :options="choices" />
      <AppButton type="submit" variant="secondary" :pending="pending">
        {{ t('transport.passengers.submit') }}
      </AppButton>
    </form>
    <FormMessage kind="error" :message="failure" />
  </section>
</template>
