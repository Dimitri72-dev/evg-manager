<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import AsyncState from '@/components/AsyncState.vue'
import SourceLink from '@/components/SourceLink.vue'
import { useAsync } from '@/composables/useAsync'
import { privacyApi } from '../api'

const { t, tm } = useI18n()
const { data: settings, state, load } = useAsync(privacyApi.settings)

const sections = ['data', 'viewers', 'retention', 'thirdParties', 'cookies', 'rights'] as const
type Section = (typeof sections)[number]

/** Valeurs reprises dans les textes. */
const values = computed(() => ({
  event: settings.value?.event_retention_days ?? 0,
  notice: settings.value?.purge_notice_days ?? 0,
  audit: settings.value?.audit_retention_days ?? 0,
  link: settings.value?.access_link_days ?? 0,
}))

/** Points d'une partie ; la conservation depend des reglages de l'hebergeur. */
function items(section: Section): string[] {
  const list = (tm(`privacy.${section}.items`) as string[]).map((_, index) =>
    t(`privacy.${section}.items[${index}]`, values.value),
  )
  return section === 'retention'
    ? [t(values.value.event ? 'privacy.retention.purged' : 'privacy.retention.kept', values.value), ...list]
    : list
}
</script>

<template>
  <div class="min-h-dvh bg-violet-50 text-slate-900">
    <header class="bg-night px-4 py-3 text-center">
      <RouterLink to="/" class="text-xl font-extrabold text-party">{{ t('app.name') }}</RouterLink>
    </header>
    <main class="mx-auto grid max-w-2xl gap-5 px-4 py-6">
      <h1 class="text-3xl font-extrabold">{{ t('privacy.title') }}</h1>
      <AsyncState :state="state" @retry="load">
        <template v-if="settings">
          <section class="grid gap-2 rounded-3xl bg-white p-5 shadow-sm">
            <h2 class="text-xl font-bold">{{ t('privacy.controller.title') }}</h2>
            <p>{{ t('privacy.controller.intro') }}</p>
            <p v-if="settings.controller" class="font-semibold break-words">{{ settings.controller }}</p>
            <p v-if="settings.contact">
              <a :href="`mailto:${encodeURIComponent(settings.contact)}`" class="font-semibold break-all text-violet-800 underline">
                {{ settings.contact }}
              </a>
            </p>
            <p v-if="!settings.controller || !settings.contact">{{ t('privacy.controller.missing') }}</p>
          </section>
          <section v-for="section in sections" :key="section" class="grid gap-2 rounded-3xl bg-white p-5 shadow-sm">
            <h2 class="text-xl font-bold">{{ t(`privacy.${section}.title`) }}</h2>
            <ul class="grid list-disc gap-2 pl-5">
              <li v-for="item in items(section)" :key="item">{{ item }}</li>
            </ul>
          </section>
        </template>
      </AsyncState>
    </main>
    <SourceLink />
  </div>
</template>
