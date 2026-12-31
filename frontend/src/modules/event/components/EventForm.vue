<script setup lang="ts">
import { computed, reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextArea from '@/components/TextArea.vue'
import TextField from '@/components/TextField.vue'
import { useForm } from '@/composables/useForm'
import { toLocalInput } from '@/utils/dates'
import type { EventInput, EvgEvent } from '../api'

const props = defineProps<{
  event?: EvgEvent
  /** Jours a proposer a la place des dates enregistrees (AAAA-MM-JJ). */
  days?: { start: string; end: string }
  submitLabel: string
  save: (input: EventInput) => Promise<void>
}>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()

const timezone = props.event?.timezone ?? Intl.DateTimeFormat().resolvedOptions().timeZone
const timezones = computed(() => [...new Set([timezone, ...Intl.supportedValuesOf('timeZone')])].sort())

const fields = reactive({
  name: props.event?.name ?? '',
  location: props.event?.location ?? '',
  starts_at: props.days ? `${props.days.start}T09:00` : toLocalInput(props.event?.starts_at ?? null, timezone),
  ends_at: props.days ? `${props.days.end}T18:00` : toLocalInput(props.event?.ends_at ?? null, timezone),
  timezone,
  description: props.event?.description ?? '',
  practical_info: props.event?.practical_info ?? '',
})

/** Envoie le formulaire ; un champ vide est transmis comme null. */
async function send(): Promise<void> {
  await submit(() =>
    props.save({
      name: fields.name,
      timezone: fields.timezone,
      location: fields.location || null,
      starts_at: fields.starts_at || null,
      ends_at: fields.ends_at || null,
      description: fields.description || null,
      practical_info: fields.practical_info || null,
    }),
  )
}
</script>

<template>
  <form class="grid gap-5 rounded-3xl bg-white p-5 shadow-sm sm:p-8" novalidate @submit.prevent="send">
    <TextField v-model="fields.name" :label="t('event.name')" required maxlength="120" :error="errors.name" />
    <TextField
      v-model="fields.location"
      :label="t('event.location')"
      :hint="t('event.locationHint')"
      :error="errors.location"
    />
    <fieldset class="grid gap-4 sm:grid-cols-2">
      <legend class="mb-2 text-slate-600">{{ t('event.datesHint') }}</legend>
      <TextField v-model="fields.starts_at" :label="t('event.start')" type="datetime-local" :error="errors.starts_at" />
      <TextField v-model="fields.ends_at" :label="t('event.end')" type="datetime-local" :error="errors.ends_at" />
      <label class="grid gap-1.5 font-semibold sm:col-span-2">
        {{ t('event.timezone') }}
        <select
          v-model="fields.timezone"
          class="min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4 font-normal"
        >
          <option v-for="zone in timezones" :key="zone">{{ zone }}</option>
        </select>
      </label>
    </fieldset>
    <TextArea
      v-model="fields.description"
      :label="t('event.description')"
      :hint="t('event.descriptionHint')"
      :error="errors.description"
    />
    <TextArea
      v-model="fields.practical_info"
      :label="t('event.practicalInfo')"
      :hint="t('event.practicalInfoHint')"
      :error="errors.practical_info"
    />
    <FormMessage kind="error" :message="failure || (errors.timezone ?? '')" />
    <AppButton type="submit" :pending="pending">{{ submitLabel }}</AppButton>
  </form>
</template>
