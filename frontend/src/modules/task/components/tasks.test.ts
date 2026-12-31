import { mount, RouterLinkStub } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { i18n } from '@/i18n'
import type { Task } from '../api'
import TaskForm from './TaskForm.vue'
import TaskRow from './TaskRow.vue'

const global = { plugins: [i18n], stubs: { RouterLink: RouterLinkStub } }
const task = (fields: Partial<Task> = {}): Task => ({
  id: 't1',
  title: 'Louer un van',
  description: null,
  assignee_id: null,
  due_on: null,
  status: 'todo',
  priority: 'normal',
  urgency: null,
  ...fields,
})

describe('TaskRow', () => {
  const render = (fields: Partial<Task>) =>
    mount(TaskRow, { props: { eventId: 'e1', task: task(fields), pending: false }, global })

  it('annonce le retard en toutes lettres', () => {
    expect(render({ due_on: '2027-05-01', urgency: 'overdue' }).text()).toContain('En retard, prévue le 1 mai 2027')
  })

  it('masque echeance et priorite une fois la tache terminee', () => {
    const wrapper = render({ due_on: '2027-05-01', status: 'done', priority: 'high' })
    expect(wrapper.text()).toBe('Louer un van')
    expect(wrapper.get('input').attributes('aria-label')).toBe('Remettre à faire : Louer un van')
  })
})

describe('TaskForm', () => {
  it('designe soi-meme et envoie null pour les champs vides', async () => {
    const save = vi.fn().mockResolvedValue(undefined)
    const members = [{ id: 'm1', name: 'Alice', is_me: true }]
    const wrapper = mount(TaskForm, { props: { task: task(), members, save }, global })

    const assignee = wrapper.get('select')
    expect(assignee.text()).toContain('Alice (vous)')
    await assignee.setValue('m1')
    await wrapper.get('form').trigger('submit')

    expect(save).toHaveBeenCalledWith({
      title: 'Louer un van',
      description: null,
      assignee_id: 'm1',
      due_on: null,
      status: 'todo',
      priority: 'normal',
    })
  })
})
