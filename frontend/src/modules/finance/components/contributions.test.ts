import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { i18n } from '@/i18n'
import { financeApi, type Contributor } from '../api'
import ContributorRow from './ContributorRow.vue'
import DuesForm from './DuesForm.vue'

const global = { plugins: [i18n] }
const person = (id: string, fields: Partial<Contributor> = {}): Contributor => ({
  id,
  display_name: id,
  status: 'confirmed',
  is_honoree: false,
  is_treasurer: false,
  due_cents: 0,
  paid_cents: 0,
  remaining_cents: 0,
  ...fields,
})

afterEach(() => void vi.restoreAllMocks())

describe('DuesForm', () => {
  it('applique le montant commun aux confirmes, hors futur marie', async () => {
    const save = vi.spyOn(financeApi, 'saveDues').mockResolvedValue(undefined)
    const people = [
      person('bob'),
      person('marie', { is_honoree: true }),
      person('dan', { status: 'pending', due_cents: 500 }),
      person('zoe', { status: 'declined' }),
    ]
    const wrapper = mount(DuesForm, { props: { eventId: 'e1', people }, global })

    await wrapper.get('input').setValue('80')
    await wrapper.get('button').trigger('click')
    await wrapper.get('form').trigger('submit')

    expect(save).toHaveBeenCalledWith('e1', [
      { participant_id: 'bob', amount_cents: 8000 },
      { participant_id: 'marie', amount_cents: 0 },
      { participant_id: 'dan', amount_cents: 500 },
    ])
  })
})

describe('ContributorRow', () => {
  it('propose le reste a verser et accepte un versement partiel', async () => {
    const record = vi.spyOn(financeApi, 'recordContribution').mockResolvedValue(undefined)
    const late = person('bob', { due_cents: 8000, paid_cents: 3000, remaining_cents: 5000 })
    const wrapper = mount(ContributorRow, {
      props: { eventId: 'e1', person: late, currency: 'EUR', editable: true },
      global,
    })

    expect(wrapper.text()).toMatch(/Reste 50,00/)
    await wrapper.get('button').trigger('click')
    expect((wrapper.get('input').element as HTMLInputElement).value).toBe('50')
    await wrapper.get('input').setValue('20,5')
    await wrapper.get('form').trigger('submit')
    await flushPromises()

    expect(record).toHaveBeenCalledWith('e1', { participant_id: 'bob', amount_cents: 2050 }, expect.any(String))
    expect(wrapper.emitted('recorded')).toHaveLength(1)
  })
})
