<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import AsyncState from '@/components/AsyncState.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import { formatDay } from '@/utils/dates'
import { joinApi } from '../joinApi'
import NewLink from './NewLink.vue'

const props = defineProps<{ eventId: string; eventName: string }>()

const { t } = useI18n()
const { pending, failure, submit } = useForm()
const { data: links, state, load } = useAsync(() => joinApi.links(props.eventId))
const created = ref<{ id: string; url: string } | null>(null)

/** Cree un lien et l'affiche, une seule fois. */
const create = () =>
  submit(async () => {
    const { data, url } = await joinApi.createLink(props.eventId)
    links.value = [data, ...(links.value ?? [])]
    created.value = { id: data.id, url }
  })

/** Revoque un lien ; les demandes deja recues restent. */
const revoke = (id: string) =>
  submit(async () => {
    await joinApi.revokeLink(props.eventId, id)
    links.value = (links.value ?? []).filter((link) => link.id !== id)
    if (created.value?.id === id) {
      created.value = null
    }
  })
</script>

<template>
  <section class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm">
    <h2 class="text-xl font-bold">{{ t('join.title') }}</h2>
    <p>{{ t('join.intro') }}</p>
    <p class="rounded-2xl bg-amber-100 p-4 text-amber-950">{{ t('join.warning') }}</p>
    <AppButton :pending="pending" @click="create">{{ t('join.create') }}</AppButton>
    <FormMessage kind="error" :message="failure" />
    <NewLink v-if="created" :key="created.id" :url="created.url" :event-name="eventName" />
    <AsyncState :state="state" @retry="load">
      <p v-if="!links?.length" class="text-slate-600">{{ t('join.none') }}</p>
      <ul v-else class="grid gap-3">
        <li
          v-for="link in links"
          :key="link.id"
          class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 p-4"
        >
          <p>
            {{ t('participant.links.createdOn', { date: formatDay(link.created_at) }) }}<br />
            {{ t('join.uses', link.uses_count) }}<br />
            <span class="text-slate-600">
              {{ t('participant.links.expires', { date: formatDay(link.expires_at) }) }}
            </span>
          </p>
          <AppButton variant="secondary" :pending="pending" @click="revoke(link.id)">
            {{ t('participant.links.revoke') }}
          </AppButton>
        </li>
      </ul>
    </AsyncState>
  </section>
</template>
