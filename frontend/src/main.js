// Import Bootstrap CSS and JS
import 'bootstrap/dist/css/bootstrap.min.css'
import 'bootstrap/dist/js/bootstrap.bundle.min.js'

// Import AdminLTE CSS and JS
import 'admin-lte/dist/css/adminlte.min.css'
import 'admin-lte/dist/js/adminlte.min.js'

// Import Bootstrap Icons
import 'bootstrap-icons/font/bootstrap-icons.css'

// Import custom styles last to override
import './assets/main.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import { getStoredToken, setAuthToken } from './services/authService'

// Set auth token if exists
const token = getStoredToken()
if (token) {
  setAuthToken(token)
}

const app = createApp(App)

app.use(createPinia())
app.use(router)

app.mount('#app')
