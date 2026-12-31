import { http } from '@/services/http'

/** Avancements, dans l'ordre d'affichage. */
export const TASK_STATUSES = ['todo', 'in_progress', 'done'] as const
export type TaskStatus = (typeof TASK_STATUSES)[number]

/** Priorites, dans l'ordre d'affichage. */
export const TASK_PRIORITIES = ['high', 'normal', 'low'] as const
export type TaskPriority = (typeof TASK_PRIORITIES)[number]

/** Saisie d'une tache ; l'echeance est une date sans heure (AAAA-MM-JJ). */
export interface TaskInput {
  title: string
  description: string | null
  assignee_id: string | null
  due_on: string | null
  status: TaskStatus
  priority: TaskPriority
}

/** Tache ; l'urgence est calculee par l'API dans le calendrier du lieu. */
export interface Task extends TaskInput {
  id: string
  urgency: 'overdue' | 'soon' | null
}

/** Taches, deja triees, et responsables possibles. */
export interface TaskBoard {
  tasks: Task[]
  members: { id: string; name: string; is_me: boolean }[]
}

const path = (eventId: string, id = ''): string =>
  `/events/${encodeURIComponent(eventId)}/tasks${id && `/${encodeURIComponent(id)}`}`

/** Appels API des taches. */
export const taskApi = {
  list: (eventId: string) => http.get<{ data: TaskBoard }>(path(eventId)).then(({ data }) => data),
  create: (eventId: string, title: string) => http.post<void>(path(eventId), { title }),
  update: (eventId: string, id: string, input: TaskInput) => http.put<void>(path(eventId, id), input),
  setStatus: (eventId: string, id: string, status: TaskStatus) =>
    http.patch<void>(`${path(eventId, id)}/status`, { status }),
  remove: (eventId: string, id: string) => http.delete<void>(path(eventId, id)),
}
