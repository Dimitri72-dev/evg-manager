import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { i18n } from '@/i18n'
import { privacyApi, type PrivacySettings } from '../api'
import PrivacyView from './PrivacyView.vue'

/** Affiche la page avec ces reglages. */
async function render(fields: Partial<PrivacySettings>) {
  vi.spyOn(privacyApi, 'settings').mockResolvedValue({
    controller: 'Asso des copains',
    contact: 'contact@example.com',
    event_retention_days: 200,
    purge_notice_days: 30,
    audit_retention_days: 90,
    access_link_days: 60,
    ...fields,
  })
  const wrapper = mount(PrivacyView, { global: { plugins: [i18n], stubs: { RouterLink: RouterLinkStub } } })
  await flushPromises()
  return wrapper.text()
}

describe('PrivacyView', () => {
  it("affiche le contact et les durees de l'installation", async () => {
    const text = await render({})
    expect(text).toContain('Asso des copains')
    expect(text).toContain('contact@example.com')
    expect(text).toContain('supprimés 200 jours après sa fin')
    expect(text).toContain('effacé après 90 jours')
    expect(text).toContain('expire après 60 jours')
    expect(text).not.toMatch(/privacy\.|\{\w+\}/)
  })

  it("dit quand rien n'est purge et quand le contact manque", async () => {
    const text = await render({ event_retention_days: 0, contact: null })
    expect(text).toContain("jusqu'à ce que son organisateur le supprime")
    expect(text).toContain("n'a pas complété ses coordonnées")
  })
})
