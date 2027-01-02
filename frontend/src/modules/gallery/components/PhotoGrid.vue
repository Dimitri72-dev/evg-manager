<script setup lang="ts" generic="T extends Photo">
import { computed, nextTick, ref, useTemplateRef } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import ConfirmButton from '@/components/ConfirmButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useForm } from '@/composables/useForm'
import type { Photo, PhotoSize } from '../api'

const props = defineProps<{
  photos: T[]
  url: (id: string, size: PhotoSize) => string
  remove: (id: string) => Promise<void>
}>()
const emit = defineEmits<{ removed: [] }>()
defineSlots<{ details?: (props: { photo: T }) => unknown }>()

const { t } = useI18n()
const { pending, failure, submit } = useForm()
const dialog = useTemplateRef('dialog')
const openId = ref<string | null>(null)
const index = computed(() => props.photos.findIndex(({ id }) => id === openId.value))
const photo = computed(() => props.photos[index.value])
const label = (position: number): string => t('gallery.photo', { number: position + 1, total: props.photos.length })

/** Ouvre une photo en grand. */
async function open(id: string): Promise<void> {
  failure.value = ''
  openId.value = id
  await nextTick()
  if (!dialog.value?.open) {
    dialog.value?.showModal()
  }
}

/** Passe a une photo voisine. */
function move(step: number): void {
  const next = props.photos[index.value + step]
  if (next) {
    void open(next.id)
  }
}

/** Supprime la photo ouverte. */
async function removeOpen(id: string): Promise<void> {
  if (await submit(() => props.remove(id))) {
    dialog.value?.close()
    emit('removed')
  }
}
</script>

<template>
  <div>
    <ul class="grid grid-cols-3 gap-2">
      <li v-for="(item, position) in photos" :key="item.id">
        <button type="button" class="block aspect-square w-full overflow-hidden rounded-xl bg-violet-100" @click="open(item.id)">
          <img
            :src="url(item.id, 'thumb')"
            :width="item.width"
            :height="item.height"
            :alt="label(position)"
            loading="lazy"
            class="size-full object-cover"
          />
        </button>
      </li>
    </ul>
    <dialog
      ref="dialog"
      :aria-label="photo ? label(index) : undefined"
      class="m-auto max-h-dvh w-full max-w-3xl overflow-y-auto rounded-3xl bg-white p-4 backdrop:bg-black/80"
      @close="openId = null"
      @keydown.left="move(-1)"
      @keydown.right="move(1)"
    >
      <div v-if="photo" class="grid gap-3">
        <img
          :key="photo.id"
          :src="url(photo.id, 'full')"
          :width="photo.width"
          :height="photo.height"
          :alt="label(index)"
          class="mx-auto h-auto max-h-[65dvh] w-auto max-w-full rounded-xl bg-violet-100 object-contain"
        />
        <div class="grid grid-cols-2 gap-2">
          <AppButton variant="secondary" :disabled="index === 0" @click="move(-1)">{{ t('gallery.previous') }}</AppButton>
          <AppButton variant="secondary" :disabled="index === photos.length - 1" @click="move(1)">
            {{ t('gallery.next') }}
          </AppButton>
        </div>
        <slot name="details" :photo="photo" />
        <a
          :href="url(photo.id, 'full')"
          :download="`photo-${photo.id}.jpg`"
          class="inline-flex min-h-11 items-center justify-center font-semibold text-violet-800 underline"
        >
          {{ t('gallery.download') }}
        </a>
        <ConfirmButton
          v-if="photo.can_edit"
          :key="photo.id"
          :start-label="t('gallery.delete.start')"
          :confirm-label="t('gallery.delete.confirm')"
          :pending="pending"
          @confirm="removeOpen(photo.id)"
        />
        <FormMessage kind="error" :message="failure" />
        <AppButton @click="dialog?.close()">{{ t('gallery.close') }}</AppButton>
      </div>
    </dialog>
  </div>
</template>
