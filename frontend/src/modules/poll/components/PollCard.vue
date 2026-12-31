<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useForm } from '@/composables/useForm'
import { formatPeriod } from '@/utils/dates'
import type { Poll } from '../api'

const props = defineProps<{
  poll: Poll
  timezone: string
  voters?: Record<string, string[]> | null
  cast: (optionIds: string[]) => Promise<void>
}>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()
const selected = ref<string[]>([])
const message = ref('')
const missing = ref(false)

// Chaque rechargement fait foi : un vote anonyme n'est jamais reaffiche.
watch(
  () => props.poll.my_option_ids,
  (ids) => (selected.value = [...ids]),
  { immediate: true },
)

const status = computed(() => {
  if (props.poll.is_closed) {
    return t('poll.closed')
  }
  return props.poll.closes_at
    ? t('poll.openUntil', { date: formatPeriod(props.poll.closes_at, null, props.timezone) })
    : ''
})
const hiddenResults = computed(() => {
  if (!props.poll.is_anonymous || props.poll.options.some((option) => option.votes_count !== null)) {
    return ''
  }
  return t(props.poll.is_closed ? 'poll.tooFew' : 'poll.anonymousResults')
})

/** Part des votants ayant retenu ce choix, en pourcentage. */
const share = (count: number): number => (props.poll.voters_count ? (100 * count) / props.poll.voters_count : 0)

/** Choisit une reponse, ou la retire si plusieurs sont permises. */
function choose(id: string): void {
  if (!props.poll.is_multiple) {
    selected.value = [id]
  } else if (selected.value.includes(id)) {
    selected.value = selected.value.filter((other) => other !== id)
  } else {
    selected.value = [...selected.value, id]
  }
}

/** Envoie le vote ; une liste vide le retire. */
async function send(optionIds: string[], done: string): Promise<void> {
  message.value = ''
  missing.value = false
  if (await submit(() => props.cast(optionIds))) {
    message.value = done
  }
}

/** Vote pour les reponses choisies. */
function vote(): void {
  if (selected.value.length) {
    void send(selected.value, t('poll.saved'))
  } else {
    message.value = ''
    missing.value = true
  }
}
</script>

<template>
  <article class="grid gap-3 rounded-3xl bg-white p-5 shadow-sm">
    <header class="grid gap-1">
      <h3 class="text-lg font-bold break-words">{{ poll.question }}</h3>
      <p class="text-sm text-slate-600">
        <span v-if="status" :class="{ 'font-semibold': poll.is_closed }">{{ status }} · </span>
        <span>{{ t('poll.voters', poll.voters_count) }}</span>
      </p>
    </header>
    <form class="grid gap-3" novalidate @submit.prevent="vote">
      <fieldset class="grid gap-2">
        <legend class="mb-2 text-sm text-slate-600" :class="{ 'sr-only': poll.is_closed }">
          {{ t(poll.is_multiple ? 'poll.pickMany' : 'poll.pickOne') }}
        </legend>
        <div v-for="option in poll.options" :key="option.id" class="grid gap-1 rounded-2xl bg-violet-50 p-3">
          <component :is="poll.is_closed ? 'div' : 'label'" class="flex min-h-8 items-center gap-3">
            <input
              v-if="!poll.is_closed"
              :type="poll.is_multiple ? 'checkbox' : 'radio'"
              :name="`poll-${poll.id}`"
              :checked="selected.includes(option.id)"
              class="size-5 shrink-0 accent-violet-800"
              @change="choose(option.id)"
            />
            <span class="min-w-0 grow font-semibold break-words">{{ option.label }}</span>
            <span v-if="option.votes_count !== null" class="shrink-0 text-sm">
              {{ t('poll.votes', { count: option.votes_count }) }}
            </span>
          </component>
          <div v-if="option.votes_count !== null" aria-hidden="true" class="h-2 rounded-full bg-violet-200">
            <div class="h-2 rounded-full bg-violet-700" :style="{ width: `${share(option.votes_count)}%` }" />
          </div>
          <p v-if="voters?.[option.id]?.length" class="text-sm break-words text-slate-600">
            {{ voters[option.id]!.join(', ') }}
          </p>
        </div>
      </fieldset>
      <p v-if="hiddenResults" class="text-sm text-slate-600">{{ hiddenResults }}</p>
      <template v-if="!poll.is_closed">
        <p v-if="poll.is_anonymous" class="text-sm text-slate-600">{{ t('poll.anonymousNote') }}</p>
        <p v-if="poll.is_anonymous && poll.has_voted" class="font-semibold">{{ t('poll.anonymousVoted') }}</p>
        <AppButton type="submit" :pending="pending">{{ t(poll.has_voted ? 'poll.change' : 'poll.vote') }}</AppButton>
        <AppButton v-if="poll.has_voted" variant="secondary" :pending="pending" @click="send([], t('poll.withdrawn'))">
          {{ t('poll.withdraw') }}
        </AppButton>
      </template>
      <FormMessage kind="error" :message="missing ? t('poll.none') : failure || errors.option_ids || ''" />
      <FormMessage kind="success" :message="message" />
    </form>
    <slot />
  </article>
</template>
