import { createPinia } from 'pinia'
import { createApp } from 'vue'
import App from './App.vue'
import './assets/main.css'
import { i18n } from './i18n'
import { createAppRouter } from './router'

createApp(App).use(createPinia()).use(createAppRouter()).use(i18n).mount('#app')
