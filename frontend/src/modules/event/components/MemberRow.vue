<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import ConfirmButton from '@/components/ConfirmButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useForm } from '@/composables/useForm'
import { memberApi, type Member, type Permission } from '../api'
import PermissionsField from './PermissionsField.vue'

const props = defineProps<{ eventId: string; member: Member }>()
const emit = defineEmits<{ changed: [] }>()

const { t } = useI18n()
const { pending, failure, submit } = useForm()
const isEditing = ref(false)
const permissions = ref<Permission[]>([])

const summary = computed(() => {
  if (props.member.role === 'owner') {
    return t('member.owner')
  }
  return props.member.permissions.map((key) => t(`member.permissions.${key}`)).join(' · ') || t('member.viewOnly')
})

/** Ouvre la modification a partir des droits actuels. */
function edit(): void {
  permissions.value = [...props.member.permissions]
  isEditing.value = true
}

/** Execute une ecriture, puis demande le rechargement de la liste. */
async function run(action: () => Promise<void>): Promise<void> {
  if (await submit(action)) {
    isEditing.value = false
    emit('changed')
  }
}
</script>

<template>
  <li class="grid gap-2 py-4">
    <p class="font-bold break-words">{{ member.name }}</p>
    <p class="break-all text-slate-600">{{ member.email }}</p>
    <p class="text-sm text-slate-700">{{ summary }}</p>
    <template v-if="member.role !== 'owner'">
      <form
        v-if="isEditing"
        class="grid gap-3 rounded-2xl bg-violet-50 p-4"
        @submit.prevent="run(() => memberApi.update(eventId, member.id, permissions))"
      >
        <PermissionsField v-model="permissions" />
        <AppButton type="submit" :pending="pending">{{ t('common.save') }}</AppButton>
        <AppButton variant="secondary" class="bg-white!" @click="isEditing = false">{{ t('common.cancel') }}</AppButton>
        <ConfirmButton
          :start-label="t('member.remove.start', { name: member.name })"
          :confirm-label="t('member.remove.confirm', { name: member.name })"
          :pending="pending"
          @confirm="run(() => memberApi.remove(eventId, member.id))"
        />
      </form>
      <AppButton
        v-else
        variant="secondary"
        class="justify-self-start"
        :aria-label="t('member.editFor', { name: member.name })"
        @click="edit"
      >
        {{ t('member.edit') }}
      </AppButton>
      <FormMessage kind="error" :message="failure" />
    </template>
  </li>
</template>
