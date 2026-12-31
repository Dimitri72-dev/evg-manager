<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import AsyncState from '@/components/AsyncState.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextField from '@/components/TextField.vue'
import { usePagedList } from '@/composables/usePagedList'
import AppLayout from '@/layouts/AppLayout.vue'
import { useSessionStore } from '@/stores/session'
import { adminApi, type Account } from '../api'
import AccountCard from '../components/AccountCard.vue'

const { t } = useI18n()
const session = useSessionStore()

const search = ref('')
// Recherche appliquee : "afficher la suite" ignore une saisie non validee.
const applied = ref('')
const {
  items: accounts,
  state,
  load,
  hasMore,
  loadMore,
  pending,
  failure,
} = usePagedList((page) => adminApi.list(applied.value, page))

/** Lance la recherche. */
async function submitSearch(): Promise<void> {
  applied.value = search.value
  await load()
}

/** Remplace dans la liste le compte modifie. */
function replace(changed: Account): void {
  accounts.value = accounts.value.map((account) => (account.id === changed.id ? changed : account))
}
</script>

<template>
  <AppLayout :title="t('admin.title')">
    <p>{{ t('admin.intro') }}</p>
    <form role="search" class="grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end" @submit.prevent="submitSearch">
      <TextField v-model="search" :label="t('admin.search')" autocomplete="off" maxlength="255" />
      <AppButton type="submit">{{ t('admin.submit') }}</AppButton>
    </form>
    <AsyncState :state="state" @retry="load">
      <p v-if="accounts.length === 0" role="status">{{ t('admin.empty') }}</p>
      <ul class="grid gap-4">
        <li v-for="account in accounts" :key="account.id">
          <AccountCard :account="account" :is-self="account.id === session.user?.id" @change="replace" />
        </li>
      </ul>
      <FormMessage kind="error" :message="failure" />
      <AppButton v-if="hasMore" variant="secondary" :pending="pending" @click="loadMore">
        {{ t('common.more') }}
      </AppButton>
    </AsyncState>
  </AppLayout>
</template>
