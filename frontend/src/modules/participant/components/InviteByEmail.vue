<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useForm } from '@/composables/useForm'
import { formatDay } from '@/utils/dates'
import { participantApi, type Participant } from '../api'

const props = defineProps<{ eventId: string; participants: Participant[] }>()
const emit = defineEmits<{ refresh: [] }>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()
const success = ref('')

const invitable = computed(() => props.participants.filter((participant) => participant.can_be_invited))

// Coches par defaut : ceux qui n'ont ni repondu ni recu d'invitation. Un choix manuel est conserve.
const choices = ref<Record<string, boolean>>({})
const isChecked = (participant: Participant): boolean =>
  participant.invitation_status !== 'sending' &&
  (choices.value[participant.id] ??
    (participant.status === 'invited' && participant.invitation_status !== 'sent'))
const selected = computed(() => invitable.value.filter(isChecked))

/** Resume de la derniere invitation. */
function describe({ invitation_status: status, invitation_sent_at: sentAt }: Participant): string {
  return status === 'sent' && sentAt
    ? t('participant.invite.sent', { date: formatDay(sentAt) })
    : t(`participant.invite.${status ?? 'none'}`)
}

/** Demande l'envoi aux participants coches. */
async function send(): Promise<void> {
  success.value = ''
  const ok = await submit(() =>
    participantApi.invite(
      props.eventId,
      selected.value.map(({ id }) => id),
    ),
  )
  if (ok) {
    choices.value = {}
    checksLeft = MAX_CHECKS
    success.value = t('participant.invite.requested')
    emit('refresh')
  }
}

// Suit les envois en cours, le temps des nouveaux essais du serveur, sans interroger l'API indefiniment.
const CHECK_DELAY = 3000
const MAX_CHECKS = 40
let checksLeft = MAX_CHECKS
let timer: ReturnType<typeof setTimeout> | undefined

watch(
  () => props.participants,
  (participants) => {
    clearTimeout(timer)
    if (checksLeft > 0 && participants.some((participant) => participant.invitation_status === 'sending')) {
      checksLeft--
      timer = setTimeout(() => emit('refresh'), CHECK_DELAY)
    }
  },
  { immediate: true },
)
onUnmounted(() => clearTimeout(timer))
</script>

<template>
  <form class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm" @submit.prevent="send">
    <h2 class="text-xl font-bold">{{ t('participant.invite.title') }}</h2>
    <p>{{ t('participant.invite.intro') }}</p>
    <p v-if="!invitable.length" class="text-slate-600">{{ t('participant.invite.empty') }}</p>
    <template v-else>
      <ul class="grid gap-2">
        <li v-for="participant in invitable" :key="participant.id">
          <label class="flex min-h-11 items-center gap-3">
            <input
              type="checkbox"
              class="size-5 shrink-0 accent-violet-800"
              :checked="isChecked(participant)"
              :disabled="participant.invitation_status === 'sending'"
              @change="choices[participant.id] = ($event.target as HTMLInputElement).checked"
            />
            <span class="min-w-0 break-words">
              <span class="font-semibold">{{ participant.display_name }}</span>
              <span class="block text-sm text-slate-600">{{ participant.email }}</span>
              <span
                class="block text-sm"
                :class="participant.invitation_status === 'failed' ? 'font-semibold text-rose-700' : 'text-slate-600'"
              >
                {{ describe(participant) }}
              </span>
            </span>
          </label>
        </li>
      </ul>
      <FormMessage kind="error" :message="errors.participant_ids || failure" />
      <AppButton type="submit" :pending="pending" :disabled="!selected.length">
        {{ t('participant.invite.submit', selected.length) }}
      </AppButton>
      <FormMessage kind="success" :message="success" />
    </template>
  </form>
</template>
