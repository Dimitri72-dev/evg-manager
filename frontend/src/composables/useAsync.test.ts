import { flushPromises } from '@vue/test-utils'
import { expect, it, vi } from 'vitest'
import { ApiError } from '@/services/http'
import { useAsync } from './useAsync'

it('distingue absence et panne, puis permet de recharger', async () => {
  const loader = vi
    .fn<() => Promise<string>>()
    .mockRejectedValueOnce(new ApiError(404, ''))
    .mockRejectedValueOnce(new ApiError(500, ''))
    .mockResolvedValueOnce('ok')
  const { data, state, load } = useAsync(loader)

  expect(state.value).toBe('loading')
  await flushPromises()
  expect(state.value).toBe('missing')
  await load()
  expect(state.value).toBe('failed')
  await load()
  expect([state.value, data.value]).toEqual(['ready', 'ok'])
})
