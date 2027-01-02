<script setup lang="ts">
import { ref, useId } from 'vue'
import { useI18n } from 'vue-i18n'

/** Limite du serveur ; une photo est reduite avant l'envoi et ne l'atteint pas. */
const MAX_BYTES = 10 * 1024 * 1024

defineProps<{ error?: string }>()
const file = defineModel<File | null>({ required: true })

const { t } = useI18n()
const hintId = useId()
const errorId = useId()
const tooHeavy = ref(false)

/** Retient le fichier choisi, sauf un PDF que le serveur refuserait. */
function choose(event: Event): void {
  const input = event.target as HTMLInputElement
  const chosen = input.files?.[0] ?? null
  tooHeavy.value = chosen?.type === 'application/pdf' && chosen.size > MAX_BYTES
  if (tooHeavy.value) {
    input.value = ''
  }
  file.value = tooHeavy.value ? null : chosen
}
</script>

<template>
  <div class="grid gap-1">
    <label class="grid gap-1">
      <span class="font-semibold">{{ t('receipt.label') }}</span>
      <!-- Sans HEIC dans la liste, l'iPhone convertit lui-meme ses photos en JPEG. -->
      <input
        type="file"
        accept="image/jpeg,image/png,image/webp,application/pdf"
        class="w-full min-w-0 text-sm file:mr-3 file:min-h-11 file:cursor-pointer file:rounded-full file:border-0 file:bg-violet-100 file:px-5 file:font-bold file:text-violet-900"
        :aria-describedby="`${hintId} ${errorId}`"
        :aria-invalid="Boolean(tooHeavy || error)"
        @change="choose"
      />
    </label>
    <p :id="hintId" class="text-sm text-slate-600">{{ t('receipt.hint') }}</p>
    <p :id="errorId" role="alert" class="text-sm font-semibold text-rose-700">
      {{ tooHeavy ? t('receipt.tooHeavy') : error }}
    </p>
  </div>
</template>
