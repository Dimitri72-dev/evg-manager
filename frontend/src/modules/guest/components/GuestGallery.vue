<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { guestGalleryApi } from '@/modules/gallery/api'
import PhotoGrid from '@/modules/gallery/components/PhotoGrid.vue'
import PhotoUploader from '@/modules/gallery/components/PhotoUploader.vue'
import GuestSection from './GuestSection.vue'

defineProps<{ isHonoree: boolean }>()

const { t } = useI18n()
const { data: gallery, state } = useAsync(guestGalleryApi.list)

/** Recharge les photos sans vider la page. */
async function refresh(): Promise<void> {
  gallery.value = await guestGalleryApi.list().catch(() => gallery.value)
}
</script>

<template>
  <FormMessage v-if="state === 'failed'" kind="error" :message="t('gallery.failed')" />
  <GuestSection
    v-else-if="gallery && (gallery.data.length || gallery.meta.can_upload)"
    :title="t('gallery.title')"
    :label="t('guest.nav.gallery')"
  >
    <PhotoUploader
      v-if="gallery.meta.can_upload"
      :asks-honoree="!isHonoree"
      :add="guestGalleryApi.add"
      @added="refresh"
    />
    <PhotoGrid
      v-if="gallery.data.length"
      :photos="gallery.data"
      :url="guestGalleryApi.url"
      :remove="guestGalleryApi.remove"
      @removed="refresh"
    />
  </GuestSection>
</template>
