import { mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { i18n } from '@/i18n'
import type { AccountHolder, Accounts } from '../api'
import ExpenseForm from './ExpenseForm.vue'

const person = (id: string): AccountHolder => ({
  id,
  display_name: id,
  status: 'confirmed',
  is_honoree: false,
  paid_cents: 0,
  share_cents: 0,
  sent_cents: 0,
  received_cents: 0,
  balance_cents: 0,
})
const accounts: Accounts = {
  closed_at: null,
  treasurer_id: 'bob',
  spent_cents: 0,
  participants: [person('alice'), person('bob')],
  payments: [],
  is_optimal: true,
  transfers: [],
}

/** Formulaire vide, avec sa fonction d'enregistrement. */
function render() {
  const save = vi.fn().mockResolvedValue(undefined)
  const wrapper = mount(ExpenseForm, { props: { accounts, currency: 'EUR', save }, global: { plugins: [i18n] } })
  const [, amount] = wrapper.findAll('input')
  const [payer, , mode] = wrapper.findAll('select')
  return { wrapper, save, amount: amount!, payer: payer!, mode: mode! }
}

describe('ExpenseForm', () => {
  it('propose le tresorier comme payeur et envoie des centimes', async () => {
    const { wrapper, save, amount, payer } = render()

    expect((payer.element as HTMLSelectElement).value).toBe('bob')
    await amount.setValue('25,5')
    await wrapper.get('form').trigger('submit')
    expect(save).toHaveBeenCalledWith(expect.objectContaining({ amount_cents: 2550, split_mode: 'all' }), null)
  })

  it('refuse un montant illisible sans appeler l\'API', async () => {
    const { wrapper, save, amount } = render()

    await amount.setValue('beaucoup')
    await wrapper.get('form').trigger('submit')
    expect(save).not.toHaveBeenCalled()
    expect(wrapper.text()).toContain('Indiquez un montant')
  })

  it('aide a repartir un montant personnalise', async () => {
    const { wrapper, save, amount, mode } = render()

    await amount.setValue('10')
    await mode.setValue('custom')
    const alice = wrapper.get('[aria-label="Part de alice, en euros"]')
    await alice.setValue('6,70')
    expect(wrapper.get('[role=status]').text()).toMatch(/Reste à répartir : 3,30/)
    await alice.setValue('12')
    expect(wrapper.get('[role=status]').text()).toMatch(/Trop réparti : 2,00/)
    await alice.setValue('10')
    expect(wrapper.get('[role=status]').text()).toBe('Le compte est bon.')

    await wrapper.get('form').trigger('submit')
    expect(save).toHaveBeenCalledWith(
      expect.objectContaining({ shares: [{ participant_id: 'alice', amount_cents: 1000 }] }),
      null,
    )
  })

  it('joint un justificatif, sauf un PDF trop lourd', async () => {
    const { wrapper, save, amount } = render()
    const input = wrapper.get<HTMLInputElement>('input[type=file]')
    const choose = async (file: File): Promise<void> => {
      Object.defineProperty(input.element, 'files', { value: [file], configurable: true })
      await input.trigger('change')
    }
    const large = new File(['x'], 'gros.pdf', { type: 'application/pdf' })
    Object.defineProperty(large, 'size', { value: 11 * 1024 * 1024 })
    await amount.setValue('5')
    await choose(large)
    expect(wrapper.text()).toContain('dépasse 10 Mo')

    const receipt = new File(['x'], 'recu.pdf', { type: 'application/pdf' })
    await choose(receipt)
    expect(wrapper.text()).not.toContain('dépasse 10 Mo')
    await wrapper.get('form').trigger('submit')
    expect(save).toHaveBeenCalledWith(expect.anything(), receipt)
  })
})
