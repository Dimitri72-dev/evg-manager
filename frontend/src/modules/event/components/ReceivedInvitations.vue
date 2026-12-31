<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import { memberApi } from '../api'

const { t } = useI18n()
const router = useRouter()
const { pending, failure, submit } = useForm()
// Un echec ne doit pas masquer les evenements : la carte reste alors absente.
const { data: invitations } = useAsync(memberApi.received)

/** Accepte, puis ouvre l'evenement. */
async function accept(id: string): Promise<void> {
  await submit(async () => {
    await router.push({ name: 'event', params: { id: await memberApi.accept(id) } })
  })
}

/** Refuse ; l'invitation disparait de la liste. */
async function decline(id: string): Promise<void> {
  if (await submit(() => memberApi.decline(id))) {
    invitations.value = invitations.value?.filter((invitation) => invitation.id !== id) ?? null
  }
}
</script>

<template>
  <section v-if="invitations?.length" class="grid gap-4 rounded-3xl bg-night p-5 text-white">
    <h2 class="text-xl font-bold text-party">{{ t('member.received.title') }}</h2>
    <FormMessage kind="error" :message="failure" />
    <div v-for="invitation in invitations" :key="invitation.id" class="grid gap-3">
      <p class="break-words">
        {{ t('member.received.line', { owner: invitation.owner_name, event: invitation.event_name }) }}
      </p>
      <div class="flex flex-wrap gap-3">
        <AppButton
          :pending="pending"
          :aria-label="t('member.received.acceptFor', { event: invitation.event_name })"
          @click="accept(invitation.id)"
        >
          {{ t('member.received.accept') }}
        </AppButton>
        <AppButton
          variant="secondary"
          :pending="pending"
          :aria-label="t('member.received.declineFor', { event: invitation.event_name })"
          @click="decline(invitation.id)"
        >
          {{ t('member.received.decline') }}
        </AppButton>
      </div>
    </div>
  </section>
</template>
