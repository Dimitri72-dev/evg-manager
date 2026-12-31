<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import AsyncState from '@/components/AsyncState.vue'
import CheckField from '@/components/CheckField.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import { formatDay } from '@/utils/dates'
import { participantApi, type AccessLink, type Participant } from '../api'
import NewLink from './NewLink.vue'

const props = defineProps<{ eventId: string; eventName: string; participant: Participant }>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()
const { data: links, state, load } = useAsync(() => participantApi.links(props.eventId, props.participant.id))

const confirmHonoree = ref(false)
const created = ref<{ id: string; url: string } | null>(null)

/** Cree un lien et l'affiche, une seule fois. */
async function create(): Promise<void> {
  await submit(async () => {
    const { data, url } = await participantApi.createLink(props.eventId, props.participant.id, confirmHonoree.value)
    links.value = [data, ...(links.value ?? [])]
    created.value = { id: data.id, url }
    confirmHonoree.value = false
  })
}

/** Revoque un lien. */
async function revoke(link: AccessLink): Promise<void> {
  await submit(async () => {
    await participantApi.revokeLink(props.eventId, props.participant.id, link.id)
    links.value = (links.value ?? []).filter(({ id }) => id !== link.id)
    if (created.value?.id === link.id) {
      created.value = null
    }
  })
}
</script>

<template>
  <section class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm">
    <h2 class="text-xl font-bold">{{ t('participant.links.title') }}</h2>
    <p>{{ t('participant.links.intro') }}</p>
    <div v-if="participant.is_honoree" class="grid gap-2 rounded-2xl bg-amber-100 p-4 text-amber-950">
      <p>{{ t('participant.links.honoreeWarning') }}</p>
      <CheckField
        v-model="confirmHonoree"
        :label="t('participant.links.honoreeConfirm')"
        :error="errors.confirm_honoree"
      />
    </div>
    <AppButton :pending="pending" @click="create">{{ t('participant.links.create') }}</AppButton>
    <FormMessage kind="error" :message="failure" />
    <NewLink v-if="created" :key="created.id" :url="created.url" :event-name="eventName" />
    <AsyncState :state="state" @retry="load">
      <p v-if="!links?.length" class="text-slate-600">{{ t('participant.links.none') }}</p>
      <ul v-else class="grid gap-3">
        <li
          v-for="link in links"
          :key="link.id"
          class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 p-4"
        >
          <p>
            {{ t('participant.links.createdOn', { date: formatDay(link.created_at) }) }}<br />
            {{
              link.last_used_at
                ? t('participant.links.used', { date: formatDay(link.last_used_at) })
                : t('participant.links.unused')
            }}<br />
            <span class="text-slate-600">
              {{ t('participant.links.expires', { date: formatDay(link.expires_at) }) }}
            </span>
          </p>
          <AppButton variant="secondary" :pending="pending" @click="revoke(link)">
            {{ t('participant.links.revoke') }}
          </AppButton>
        </li>
      </ul>
    </AsyncState>
  </section>
</template>
