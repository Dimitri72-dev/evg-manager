<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import { formatDay } from '@/utils/dates'
import { joinApi, type JoinRequest } from '../joinApi'

const props = defineProps<{ eventId: string }>()
const emit = defineEmits<{ approved: [] }>()

const { t } = useI18n()
const { pending, failure, submit } = useForm()
const { data: requests } = useAsync(() => joinApi.requests(props.eventId))
const success = ref('')

/** Traite une demande, puis la retire de la liste. */
async function settle(request: JoinRequest, action: typeof joinApi.approve): Promise<boolean> {
  success.value = ''
  const ok = await submit(() => action(props.eventId, request.id))
  if (ok) {
    requests.value = (requests.value ?? []).filter(({ id }) => id !== request.id)
  }
  return ok
}

/** Accepte une demande : l'API envoie le lien prive. */
async function approve(request: JoinRequest): Promise<void> {
  if (await settle(request, joinApi.approve)) {
    success.value = t('join.requests.approved', { name: request.existing_name ?? request.display_name })
    emit('approved')
  }
}
</script>

<template>
  <section v-if="requests?.length || success" class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm">
    <h2 class="text-xl font-bold">{{ t('join.requests.title') }}</h2>
    <ul class="grid gap-3">
      <li v-for="request in requests" :key="request.id" class="grid gap-3 rounded-2xl bg-violet-50 p-4">
        <div class="min-w-0">
          <p class="font-bold break-words">{{ request.display_name }}</p>
          <p class="break-words text-slate-700">{{ request.email }}</p>
          <p class="text-sm text-slate-600">
            {{ t('join.requests.askedOn', { date: formatDay(request.created_at) }) }}
          </p>
          <p v-if="request.existing_name" class="text-sm break-words text-amber-900">
            {{ t('join.requests.existing', { name: request.existing_name }) }}
          </p>
        </div>
        <AppButton :pending="pending" @click="approve(request)">
          {{ t('join.requests.approve', { name: request.display_name }) }}
        </AppButton>
        <AppButton variant="secondary" class="bg-white!" :pending="pending" @click="settle(request, joinApi.reject)">
          {{ t('join.requests.reject', { name: request.display_name }) }}
        </AppButton>
      </li>
    </ul>
    <FormMessage kind="error" :message="failure" />
    <FormMessage kind="success" :message="success" />
  </section>
</template>
