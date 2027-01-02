<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import CheckField from '@/components/CheckField.vue'
import FormMessage from '@/components/FormMessage.vue'
import { ApiError } from '@/services/http'
import { shrink } from '@/utils/shrink'

const props = defineProps<{
  /** Propose de montrer les photos au futur marie ; sans objet pour lui-meme. */
  asksHonoree?: boolean
  add: (photo: Blob, showHonoree: boolean) => Promise<void>
}>()
const emit = defineEmits<{ added: [] }>()

const { t } = useI18n()
const showHonoree = ref(false)
const progress = ref<{ current: number; total: number } | null>(null)
const success = ref('')
const failures = ref<string[]>([])

/** Explique le refus d'une photo. */
function explain(error: ApiError): string {
  if (error.status === 0) {
    return t('common.offline')
  }
  if (error.status === 413) {
    return t('gallery.tooHeavy')
  }
  return (
    error.errors.photo?.[0] ?? ([409, 429].includes(error.status) ? error.message : t('common.error'))
  )
}

/** Envoie les photos une par une ; un refus general arrete tout, une photo refusee n'arrete pas les autres. */
async function send(event: Event): Promise<void> {
  const input = event.target as HTMLInputElement
  const files = [...(input.files ?? [])]
  // Permet de choisir de nouveau les memes photos.
  input.value = ''
  success.value = ''
  failures.value = []
  let added = 0

  for (const [index, file] of files.entries()) {
    progress.value = { current: index + 1, total: files.length }
    try {
      await props.add(await shrink(file), showHonoree.value)
      added++
    } catch (error) {
      if (!(error instanceof ApiError)) {
        progress.value = null
        throw error
      }
      if (error.status !== 422 && error.status !== 413) {
        failures.value.push(explain(error))
        break
      }
      failures.value.push(t('gallery.refused', { name: file.name, reason: explain(error) }))
    }
  }
  progress.value = null
  if (added) {
    success.value = t('gallery.added', added)
    emit('added')
  }
}
</script>

<template>
  <div class="grid gap-3">
    <CheckField v-if="asksHonoree" v-model="showHonoree" :label="t('gallery.showHonoree')" />
    <label
      class="grid min-h-12 cursor-pointer place-items-center rounded-full bg-violet-800 px-6 py-3 text-center font-bold text-white focus-within:outline-3 focus-within:outline-offset-2 focus-within:outline-violet-800 hover:bg-violet-900 has-disabled:cursor-wait has-disabled:opacity-60"
    >
      {{ t('gallery.add') }}
      <!-- Sans HEIC dans la liste, l'iPhone convertit lui-meme ses photos en JPEG. -->
      <input
        type="file"
        accept="image/jpeg,image/png,image/webp"
        multiple
        class="sr-only"
        :disabled="progress !== null"
        @change="send"
      />
    </label>
    <p class="text-sm text-slate-600">{{ t('gallery.hint') }}</p>
    <p v-if="progress" role="status">{{ t('gallery.progress', progress) }}</p>
    <FormMessage kind="success" :message="success" />
    <FormMessage v-for="(failure, index) in failures" :key="index" kind="error" :message="failure" />
  </div>
</template>
