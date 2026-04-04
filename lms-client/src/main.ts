import { createApp } from 'vue'
import { createPinia } from 'pinia'
import './style.css'
import App from './App.vue'
import router from './router'
import { applyTheme, resolveInitialTheme } from './composables/useTheme'

const pinia = createPinia()

applyTheme(resolveInitialTheme())

createApp(App)
  .use(pinia)
  .use(router)
  .mount('#app')
