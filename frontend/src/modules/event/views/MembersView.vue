<script setup lang="ts">
import { onScopeDispose, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import AsyncState from '@/components/AsyncState.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import AppLayout from '@/layouts/AppLayout.vue'
import { memberApi } from '../api'
import InviteMemberForm from '../components/InviteMemberForm.vue'
import MemberRow from '../components/MemberRow.vue'

const REFRESH_DELAY = 3000

const props = defineProps<{ id: string }>()

const { t } = useI18n()
const { pending, failure, submit } = useForm()
const { data, state, load } = useAsync(() => memberApi.list(props.id))

/** Recharge sans masquer la page ; un echec laisse l'ancienne liste affichee. */
async function refresh(): Promise<void> {
  data.value = await memberApi.list(props.id).catch(() => data.value)
}

/** Annule une invitation en attente. */
async function cancel(invitationId: string): Promise<void> {
  await submit(() => memberApi.cancel(props.id, invitationId))
  await refresh()
}

// L'email part en arriere-plan : suit son envoi tant qu'il est en cours.
let timer: ReturnType<typeof setTimeout> | undefined
watch(data, (organizers) => {
  clearTimeout(timer)
  if (organizers?.invitations.some(({ status }) => status === 'sending')) {
    timer = setTimeout(() => void refresh(), REFRESH_DELAY)
  }
})
onScopeDispose(() => clearTimeout(timer))
</script>

<template>
  <AppLayout :title="t('member.title')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <section class="rounded-3xl bg-white px-5 py-2 shadow-sm">
          <ul class="grid divide-y divide-slate-200">
            <MemberRow
              v-for="member in data.members"
              :key="member.id"
              :event-id="id"
              :member="member"
              @changed="refresh"
            />
          </ul>
        </section>
        <section v-if="data.invitations.length" class="grid gap-2 rounded-3xl bg-white p-5 shadow-sm">
          <h2 class="text-xl font-bold">{{ t('member.pending.title') }}</h2>
          <FormMessage kind="error" :message="failure" />
          <ul class="grid divide-y divide-slate-200">
            <li v-for="invitation in data.invitations" :key="invitation.id" class="grid gap-2 py-3">
              <p class="font-semibold break-all">{{ invitation.email }}</p>
              <p class="text-sm" :class="invitation.status === 'failed' ? 'text-rose-700' : 'text-slate-600'">
                {{ t(`member.pending.${invitation.status}`) }},
                {{
                  t('member.pending.expires', { date: new Date(invitation.expires_at).toLocaleDateString('fr-FR') })
                }}
              </p>
              <AppButton
                variant="secondary"
                class="justify-self-start"
                :pending="pending"
                :aria-label="t('member.pending.cancelFor', { email: invitation.email })"
                @click="cancel(invitation.id)"
              >
                {{ t('member.pending.cancel') }}
              </AppButton>
            </li>
          </ul>
        </section>
        <InviteMemberForm :event-id="id" @invited="refresh" />
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'event', params: { id } }" class="font-semibold text-violet-800 underline">
      {{ t('member.back') }}
    </RouterLink>
  </AppLayout>
</template>
