<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import CheckField from '@/components/CheckField.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextArea from '@/components/TextArea.vue'
import TextField from '@/components/TextField.vue'
import { useForm } from '@/composables/useForm'
import { PARTICIPANT_STATUSES, participantApi, type Participant } from '../api'

const props = defineProps<{ eventId: string; participant: Participant }>()
const emit = defineEmits<{ saved: [participant: Participant] }>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()
const success = ref('')
const fields = reactive({
  display_name: props.participant.display_name,
  email: props.participant.email ?? '',
  phone: props.participant.phone ?? '',
  status: props.participant.status,
  is_honoree: props.participant.is_honoree,
  internal_notes: props.participant.internal_notes ?? '',
})

/** Enregistre la fiche. */
async function save(): Promise<void> {
  success.value = ''
  const ok = await submit(async () => {
    const saved = await participantApi.update(props.eventId, props.participant.id, {
      ...fields,
      email: fields.email || null,
      phone: fields.phone || null,
      internal_notes: fields.internal_notes || null,
    })
    emit('saved', saved)
  })
  success.value = ok ? t('common.saved') : ''
}
</script>

<template>
  <form class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm" novalidate @submit.prevent="save">
    <TextField
      v-model="fields.display_name"
      :label="t('participant.name')"
      autocomplete="off"
      required
      :error="errors.display_name"
    />
    <label class="grid gap-1.5 font-semibold">
      {{ t('participant.status.label') }}
      <select v-model="fields.status" class="min-h-12 rounded-xl border border-slate-400 bg-white px-4 font-normal">
        <option v-for="status in PARTICIPANT_STATUSES" :key="status" :value="status">
          {{ t(`participant.status.${status}`) }}
        </option>
      </select>
    </label>
    <TextField
      v-model="fields.email"
      :label="t('participant.email')"
      type="email"
      autocomplete="off"
      :error="errors.email"
    />
    <TextField v-model="fields.phone" :label="t('participant.phone')" autocomplete="off" :error="errors.phone" />
    <CheckField
      v-if="!participant.is_organizer"
      v-model="fields.is_honoree"
      :label="t('participant.isHonoree')"
      :hint="t('participant.isHonoreeHint')"
      :error="errors.is_honoree"
    />
    <div v-if="participant.guest_notes">
      <h2 class="font-semibold">{{ t('participant.guestNotes') }}</h2>
      <p class="break-words whitespace-pre-line">{{ participant.guest_notes }}</p>
    </div>
    <TextArea
      v-model="fields.internal_notes"
      :label="t('participant.internalNotes')"
      :hint="t('participant.internalNotesHint')"
      :error="errors.internal_notes"
    />
    <FormMessage kind="error" :message="failure" />
    <AppButton type="submit" :pending="pending">{{ t('common.save') }}</AppButton>
    <FormMessage kind="success" :message="success" />
  </form>
</template>
