import { reactive } from 'vue'
import { api, setCsrfToken } from './api.js'

export const session = reactive({
  ready: false,
  teacher: null,
  allowRegistration: true,
  demoLogin: true,
})

export async function loadSession() {
  const data = await api.get('/api/auth/me')
  setCsrfToken(data.csrf)
  session.teacher = data.teacher
  session.allowRegistration = data.allowRegistration
  session.demoLogin = data.demoLogin
  session.ready = true
  return session
}

export async function signIn(email, password) {
  const data = await api.post('/api/auth/login', { email, password })
  session.teacher = data.teacher
}

export async function register(fields) {
  const data = await api.post('/api/auth/register', fields)
  session.teacher = data.teacher
}

export async function tryDemo() {
  const data = await api.post('/api/auth/demo')
  session.teacher = data.teacher
}

export async function signOut() {
  await api.post('/api/auth/logout')
  session.teacher = null
  await loadSession()
}
