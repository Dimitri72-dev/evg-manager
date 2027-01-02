import { inject, onBeforeUnmount, onMounted, provide, shallowRef, type InjectionKey, type Ref, type ShallowRef } from 'vue'

/** Partie affichee de l'espace participant. */
export interface Section {
  label: string
  element: HTMLElement
}

const KEY: InjectionKey<ShallowRef<Section[]>> = Symbol('guest-sections')

/** Prepare le sommaire de la page, et le renvoie dans l'ordre d'affichage. */
export function provideSections(): ShallowRef<Section[]> {
  const sections = shallowRef<Section[]>([])
  provide(KEY, sections)

  return sections
}

/** Inscrit une partie au sommaire tant qu'elle est affichee : une partie vide n'y figure pas. */
export function useSection(label: string, element: Ref<HTMLElement | null>): void {
  const sections = inject(KEY, null)

  onMounted(() => {
    if (sections && element.value) {
      sections.value = [...sections.value, { label, element: element.value }].sort((a, b) =>
        a.element.compareDocumentPosition(b.element) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1,
      )
    }
  })
  onBeforeUnmount(() => {
    if (sections) {
      sections.value = sections.value.filter((section) => section.element !== element.value)
    }
  })
}
