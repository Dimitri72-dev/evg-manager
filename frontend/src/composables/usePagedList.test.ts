import { flushPromises, mount } from '@vue/test-utils'
import { expect, it, vi } from 'vitest'
import { i18n } from '@/i18n'
import { usePagedList, type Page } from './usePagedList'

it('complete la liste page par page, puis repart de la premiere', async () => {
  const fetchPage = vi.fn(
    (page: number): Promise<Page<string>> =>
      Promise.resolve({ data: [`page ${page}`], meta: { current_page: page, last_page: 2 } }),
  )
  let list!: ReturnType<typeof usePagedList<string>>
  mount({ setup: () => ((list = usePagedList(fetchPage)), () => null) }, { global: { plugins: [i18n] } })

  await flushPromises()
  expect([list.items.value, list.hasMore.value]).toEqual([['page 1'], true])
  await list.loadMore()
  expect([list.items.value, list.hasMore.value]).toEqual([['page 1', 'page 2'], false])
  await list.load()
  expect(list.items.value).toEqual(['page 1'])
})
