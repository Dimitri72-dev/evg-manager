<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { PERMISSIONS, type Permission } from '../api'

const model = defineModel<Permission[]>({ required: true })

const { t } = useI18n()
</script>

<template>
  <fieldset class="grid gap-1">
    <legend class="font-semibold">{{ t('member.permissions.legend') }}</legend>
    <label v-for="permission in PERMISSIONS" :key="permission" class="flex min-h-11 items-center gap-3">
      <input v-model="model" type="checkbox" :value="permission" class="size-5 shrink-0 accent-violet-800" />
      {{ t(`member.permissions.${permission}`) }}
    </label>
    <p class="text-sm text-slate-600">{{ t('member.permissions.hint') }}</p>
  </fieldset>
</template>
