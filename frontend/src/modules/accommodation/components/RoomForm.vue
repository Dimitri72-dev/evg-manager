<script setup lang="ts">
import { computed, reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextField from '@/components/TextField.vue'
import { useForm } from '@/composables/useForm'
import type { Accommodation, Room, RoomInput, Sleeper } from '../api'

const props = defineProps<{
  accommodation: Accommodation
  room?: Room
  participants: Sleeper[]
  save: (input: RoomInput) => Promise<void>
}>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()

const { room } = props
const fields = reactive({
  name: room?.name ?? '',
  beds: String(room?.beds ?? 2),
  participant_ids: [...(room?.participant_ids ?? [])],
})

/** Personnes proposables : toutes, sauf les absents qui n'occupent pas deja cette chambre. */
const choices = computed(() =>
  props.participants
    .filter(({ id, status }) => status !== 'declined' || room?.participant_ids.includes(id))
    .map((person) => {
      const other = props.accommodation.rooms.find(
        ({ id, participant_ids: ids }) => id !== room?.id && ids.includes(person.id),
      )
      const note = other
        ? t('accommodation.room.elsewhere', { room: other.name })
        : person.status === 'declined'
          ? t('accommodation.room.declined')
          : ''
      return { id: person.id, name: person.display_name, note, isElsewhere: other !== undefined }
    }),
)
</script>

<template>
  <form
    class="grid gap-5 rounded-3xl bg-white p-5 shadow-sm sm:p-8"
    novalidate
    @submit.prevent="submit(() => save({ ...fields }))"
  >
    <TextField
      v-model="fields.name"
      :label="t('accommodation.room.name')"
      required
      maxlength="80"
      :error="errors.name"
    />
    <TextField
      v-model="fields.beds"
      :label="t('accommodation.room.beds')"
      :hint="t('accommodation.room.bedsHint')"
      inputmode="numeric"
      :error="errors.beds"
    />
    <fieldset class="grid gap-1">
      <legend class="font-semibold">{{ t('accommodation.room.occupants') }}</legend>
      <p role="status" class="text-sm text-slate-600">
        {{ t('accommodation.room.taken', { count: fields.participant_ids.length, beds: fields.beds || 0 }) }}
      </p>
      <p v-if="!choices.length" class="text-slate-600">{{ t('accommodation.room.nobody') }}</p>
      <label v-for="choice in choices" :key="choice.id" class="flex min-h-11 items-center gap-3">
        <input
          v-model="fields.participant_ids"
          type="checkbox"
          :value="choice.id"
          :disabled="choice.isElsewhere"
          class="size-5 shrink-0 accent-violet-800"
        />
        <span class="min-w-0 break-words">
          {{ choice.name }}
          <span v-if="choice.note" class="text-sm text-slate-600">({{ choice.note }})</span>
        </span>
      </label>
    </fieldset>
    <FormMessage kind="error" :message="errors.participant_ids || failure" />
    <AppButton type="submit" :pending="pending">{{ t('common.save') }}</AppButton>
  </form>
</template>
