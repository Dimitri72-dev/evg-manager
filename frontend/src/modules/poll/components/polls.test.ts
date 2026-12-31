import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { i18n } from '@/i18n'
import { ApiError } from '@/services/http'
import type { Poll } from '../api'
import PollCard from './PollCard.vue'
import PollForm from './PollForm.vue'

const global = { plugins: [i18n] }
const poll = (fields: Partial<Poll> = {}): Poll => ({
  id: 'p1',
  question: 'Quel restaurant ?',
  is_multiple: false,
  is_anonymous: false,
  closes_at: null,
  is_closed: false,
  voters_count: 0,
  options: [
    { id: 'a', label: 'Pizza', votes_count: null },
    { id: 'b', label: 'Sushi', votes_count: null },
  ],
  has_voted: false,
  my_option_ids: [],
  ...fields,
})

describe('PollCard', () => {
  const render = (fields: Partial<Poll>, cast = vi.fn().mockResolvedValue(undefined)) => ({
    cast,
    wrapper: mount(PollCard, { props: { poll: poll(fields), timezone: 'Europe/Paris', cast }, global }),
  })

  it('demande une reponse avant de voter', async () => {
    const { wrapper, cast } = render({})
    await wrapper.get('form').trigger('submit')
    expect(cast).not.toHaveBeenCalled()
    expect(wrapper.text()).toContain('Aucune réponse choisie.')
  })

  it('cumule les reponses si plusieurs sont permises', async () => {
    const { wrapper, cast } = render({ is_multiple: true, has_voted: true, my_option_ids: ['a'] })
    await wrapper.findAll('input')[1]!.trigger('change')
    await wrapper.get('form').trigger('submit')
    expect(cast).toHaveBeenCalledWith(['a', 'b'])
  })

  it('remplace la reponse unique, et retire le vote sur demande', async () => {
    const { wrapper, cast } = render({ has_voted: true, my_option_ids: ['a'] })
    await wrapper.findAll('input')[1]!.trigger('change')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(cast).toHaveBeenLastCalledWith(['b'])
    await wrapper.findAll('button')[1]!.trigger('click')
    expect(cast).toHaveBeenLastCalledWith([])
  })

  it('explique pourquoi un depouillement anonyme reste cache', () => {
    const text = render({ is_anonymous: true, is_closed: true, voters_count: 2 }).wrapper.text()
    expect(text).toContain('Moins de 3 votants')
    expect(text).not.toContain('voix')
  })
})

describe('PollForm', () => {
  it('envoie une reponse par ligne et situe une erreur de reponse', async () => {
    const save = vi.fn().mockRejectedValue(new ApiError(422, '', { 'options.1': ['Réponse en double.'] }))
    const wrapper = mount(PollForm, { props: { timezone: 'Europe/Paris', save }, global })
    await wrapper.get('textarea').setValue(' Pizza \n\nSushi')
    await wrapper.get('form').trigger('submit')
    await flushPromises()

    expect(save).toHaveBeenCalledWith({
      question: '',
      options: ['Pizza', 'Sushi'],
      is_multiple: false,
      is_anonymous: false,
      visibility: 'participants',
      closes_at: null,
    })
    expect(wrapper.text()).toContain('Réponse en double.')
  })
})
