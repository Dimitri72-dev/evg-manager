import { flushPromises, mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { i18n } from '@/i18n'
import { ApiError } from '@/services/http'
import type { Photo } from '../api'
import PhotoGrid from './PhotoGrid.vue'
import PhotoUploader from './PhotoUploader.vue'

const global = { plugins: [i18n] }
const file = (name: string): File => new File(['x'], name, { type: 'image/jpeg' })

/** Choisit ces fichiers et attend la fin des envois. */
async function choose(add: (photo: Blob, showHonoree: boolean) => Promise<void>, files: File[]) {
  const wrapper = mount(PhotoUploader, { props: { add, asksHonoree: true }, global })
  const input = wrapper.find<HTMLInputElement>('input[type=file]')
  Object.defineProperty(input.element, 'files', { value: files })
  await input.trigger('change')
  await flushPromises()
  return wrapper
}

beforeEach(() => {
  // Navigateur incapable de lire l'image : le fichier d'origine est envoye.
  vi.stubGlobal('createImageBitmap', () => Promise.reject(new Error('illisible')))
})

describe('PhotoUploader', () => {
  it("continue apres une photo refusee et cache les photos au futur marie par defaut", async () => {
    const add = vi.fn().mockResolvedValue(undefined)
    add.mockRejectedValueOnce(new ApiError(422, '', { photo: ['Format refuse.'] }))
    const wrapper = await choose(add, [file('a.heic'), file('b.jpg'), file('c.jpg')])

    expect(add).toHaveBeenCalledTimes(3)
    expect(add).toHaveBeenLastCalledWith(expect.anything(), false)
    expect(wrapper.text()).toContain('a.heic : Format refuse.')
    expect(wrapper.text()).toContain('2 photos ajoutées.')
    expect(wrapper.emitted('added')).toHaveLength(1)
  })

  it("s'arrete quand la galerie est pleine", async () => {
    const add = vi.fn().mockRejectedValue(new ApiError(409, 'Galerie pleine.'))
    const wrapper = await choose(add, [file('a.jpg'), file('b.jpg')])

    expect(add).toHaveBeenCalledTimes(1)
    expect(wrapper.text()).toContain('Galerie pleine.')
    expect(wrapper.emitted('added')).toBeUndefined()
  })
})

describe('PhotoGrid', () => {
  it('ne propose de supprimer que ses propres photos', async () => {
    HTMLDialogElement.prototype.showModal = vi.fn()
    HTMLDialogElement.prototype.close = vi.fn()
    const photos: Photo[] = [
      { id: 'a', width: 4, height: 3, can_edit: false },
      { id: 'b', width: 4, height: 3, can_edit: true },
    ]
    const remove = vi.fn().mockResolvedValue(undefined)
    const url = (id: string, size: string): string => `/${id}/${size}`
    const wrapper = mount(PhotoGrid, { props: { photos, url, remove }, global })

    await wrapper.find('li button').trigger('click')
    expect(wrapper.find('dialog img').attributes('src')).toBe('/a/full')
    expect(wrapper.text()).not.toContain('Supprimer')

    await wrapper.find('dialog').trigger('keydown', { key: 'ArrowRight' })
    expect(wrapper.find('dialog img').attributes('src')).toBe('/b/full')
    const click = (text: string) =>
      wrapper.findAll('button').find((button) => button.text().startsWith(text))!.trigger('click')
    await click('Supprimer cette photo')
    await click('Supprimer définitivement')
    await flushPromises()
    expect(remove).toHaveBeenCalledWith('b')
    expect(wrapper.emitted('removed')).toHaveLength(1)
  })
})
