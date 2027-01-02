<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import AsyncState from '@/components/AsyncState.vue'
import AppButton from '@/components/AppButton.vue'
import ConfirmButton from '@/components/ConfirmButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '@/modules/event/api'
import { galleryApi, type EventPhoto } from '../api'
import PhotoGrid from '../components/PhotoGrid.vue'
import PhotoUploader from '../components/PhotoUploader.vue'

const props = defineProps<{ eventId: string }>()

const { t } = useI18n()
const { pending, failure, submit } = useForm()
const { data, state, load } = useAsync(async () => {
  const [event, photos] = await Promise.all([eventApi.get(props.eventId), galleryApi.list(props.eventId)])
  return { canModerate: event.can.update, photos }
})
const hasHidden = computed(() => data.value?.photos.some((photo) => !photo.show_honoree) ?? false)

/** Recharge les photos sans vider la page. */
async function refresh(): Promise<void> {
  const photos = await galleryApi.list(props.eventId).catch(() => null)
  if (data.value && photos) {
    data.value = { ...data.value, photos }
  }
}

/** Montre ou cache une photo au futur marie. */
async function toggle(photo: EventPhoto): Promise<void> {
  await submit(() => galleryApi.show(props.eventId, photo.id, !photo.show_honoree))
  await refresh()
}

/** Montre toutes les photos au futur marie. */
async function showAll(): Promise<void> {
  await submit(() => galleryApi.showAll(props.eventId))
  await refresh()
}
</script>

<template>
  <AppLayout :title="t('gallery.title')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <section class="rounded-3xl bg-white p-5 shadow-sm">
          <PhotoUploader
            asks-honoree
            :add="(photo, showHonoree) => galleryApi.add(eventId, photo, showHonoree)"
            @added="refresh"
          />
        </section>
        <p v-if="!data.photos.length" class="text-slate-600">{{ t('gallery.empty') }}</p>
        <PhotoGrid
          v-else
          :photos="data.photos"
          :url="(id, size) => galleryApi.url(eventId, id, size)"
          :remove="(id) => galleryApi.remove(eventId, id)"
          @removed="refresh"
        >
          <template #details="{ photo }">
            <p class="text-center break-words">
              {{ photo.author ? t('gallery.by', { name: photo.author }) : t('gallery.unknownAuthor') }}<br />
              {{ t(photo.show_honoree ? 'gallery.shown' : 'gallery.hidden') }}
            </p>
            <AppButton v-if="photo.can_edit" variant="secondary" :pending="pending" @click="toggle(photo)">
              {{ t(photo.show_honoree ? 'gallery.hide' : 'gallery.show') }}
            </AppButton>
          </template>
        </PhotoGrid>
        <FormMessage kind="error" :message="failure" />
        <ConfirmButton
          v-if="data.canModerate && hasHidden"
          :start-label="t('gallery.showAll.start')"
          :confirm-label="t('gallery.showAll.confirm')"
          :pending="pending"
          @confirm="showAll"
        />
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'event', params: { id: eventId } }" class="font-semibold text-violet-800 underline">
      {{ t('participant.back') }}
    </RouterLink>
  </AppLayout>
</template>
