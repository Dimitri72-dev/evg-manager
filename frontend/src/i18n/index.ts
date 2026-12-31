import { createI18n } from 'vue-i18n'
import fr from './locales/fr.json'

/** Instance de traduction ; le francais est la seule langue du MVP. */
export const i18n = createI18n({
  legacy: false,
  locale: 'fr',
  fallbackLocale: 'fr',
  messages: { fr },
})
