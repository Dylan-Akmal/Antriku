import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { api, TOKEN_KEY } from '@/lib/api'

/**
 * @typedef {Object} User
 * @property {number} id
 * @property {string} name
 * @property {string} email
 * @property {string|null} phone
 * @property {'owner'|'staff'|'customer'} role
 */

/**
 * Ambil objek pengguna dari berbagai bentuk respons:
 * { ...user }, { data: { ...user } }, { user: { ...user } }, atau { data: { user: { ...user } } }.
 */
function extractUser(payload) {
  const value = payload?.data ?? payload

  return value?.user ?? value
}

export const useAuthStore = defineStore('auth', () => {
  /** @type {import('vue').Ref<User|null>} */
  const user = ref(null)
  const token = ref(localStorage.getItem(TOKEN_KEY))
  let initPromise = null

  const isLoggedIn = computed(() => Boolean(user.value))
  const role = computed(() => user.value?.role ?? null)

  function setToken(value) {
    token.value = value

    if (value) {
      localStorage.setItem(TOKEN_KEY, value)
    } else {
      localStorage.removeItem(TOKEN_KEY)
    }
  }

  function clear() {
    setToken(null)
    user.value = null
  }

  async function fetchMe() {
    const { data } = await api.get('/me')
    user.value = extractUser(data)
  }

  /** Dipanggil router sebelum navigasi pertama; hanya berjalan sekali. */
  function init() {
    initPromise ??= (async () => {
      if (!token.value) {
        return
      }

      try {
        await fetchMe()
      } catch {
        clear()
      }
    })()

    return initPromise
  }

  /** Simpan token dari respons login/register, lalu lengkapi data pengguna. */
  async function applySession(data) {
    const payload = data?.data?.token ? data.data : data

    setToken(payload.token)

    if (payload.user) {
      user.value = extractUser(payload.user)
    } else {
      await fetchMe()
    }
  }

  /** @param {{ email: string, password: string }} credentials */
  async function login(credentials) {
    const { data } = await api.post('/auth/login', credentials)
    await applySession(data)
  }

  /** @param {Record<string, string>} form */
  async function register(form) {
    const { data } = await api.post('/auth/register', form)

    if (data?.token || data?.data?.token) {
      await applySession(data)
    } else {
      await login({ email: form.email, password: form.password })
    }
  }

  async function logout() {
    try {
      await api.post('/auth/logout')
    } catch {
      // Token mungkin sudah tidak berlaku; sesi lokal tetap dihapus.
    } finally {
      clear()
    }
  }

  return { user, token, isLoggedIn, role, init, login, register, logout, clear }
})