<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextField from '@/components/TextField.vue'
import { useForm } from '@/composables/useForm'
import { eventApi, type EvgEvent } from '../api'

const props = defineProps<{ event: EvgEvent }>()

const { t } = useI18n()
const router = useRouter()
const { pending, errors, failure, submit } = useForm()

const confirming = ref(false)
const name = ref('')

/** Supprime l'evenement puis revient a la liste. */
async function remove(): Promise<void> {
  if (await submit(() => eventApi.remove(props.event.id, name.value))) {
    await router.push({ name: 'events' })
  }
}
</script>

<template>
  <section class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm sm:p-8">
    <h2 class="text-xl font-bold">{{ t('event.delete.title') }}</h2>
    <p>{{ t('event.delete.intro') }}</p>
    <AppButton v-if="!confirming" variant="secondary" @click="confirming = true">
      {{ t('event.delete.start') }}
    </AppButton>
    <form v-else class="grid gap-4" novalidate @submit.prevent="remove">
      <TextField
        v-model="name"
        :label="t('event.delete.label', { name: event.name })"
        autocomplete="off"
        required
        :error="errors.name"
      />
      <FormMessage kind="error" :message="failure" />
      <AppButton type="submit" variant="danger" :pending="pending">{{ t('event.delete.confirm') }}</AppButton>
      <AppButton variant="secondary" @click="confirming = false">{{ t('common.cancel') }}</AppButton>
    </form>
  </section>
</template>
