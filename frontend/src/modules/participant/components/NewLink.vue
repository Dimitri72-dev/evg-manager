<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'

const props = defineProps<{ url: string; eventName: string }>()

const { t } = useI18n()
const feedback = ref('')
const canShare = 'share' in navigator

/** Copie l'adresse ; le presse-papiers peut etre refuse par le navigateur. */
async function copy(): Promise<void> {
  try {
    await navigator.clipboard.writeText(props.url)
    feedback.value = t('participant.links.copied')
  } catch {
    feedback.value = t('participant.links.copyFailed')
  }
}

/** Ouvre le menu de partage du telephone ; l'annuler n'est pas une erreur. */
async function share(): Promise<void> {
  await navigator
    .share({ text: t('participant.links.shareText', { name: props.eventName }), url: props.url })
    .catch(() => undefined)
}
</script>

<template>
  <div class="grid gap-3 rounded-2xl bg-emerald-50 p-4">
    <h3 class="font-bold">{{ t('participant.links.createdTitle') }}</h3>
    <p>{{ t('participant.links.createdHint') }}</p>
    <input
      :value="url"
      readonly
      :aria-label="t('participant.links.url')"
      class="min-h-12 w-full rounded-xl border border-slate-400 bg-white px-4"
      @focus="($event.target as HTMLInputElement).select()"
    />
    <div class="flex flex-wrap gap-3">
      <AppButton @click="copy">{{ t('participant.links.copy') }}</AppButton>
      <AppButton v-if="canShare" variant="secondary" class="bg-white!" @click="share">
        {{ t('participant.links.share') }}
      </AppButton>
    </div>
    <p role="status">{{ feedback }}</p>
  </div>
</template>
