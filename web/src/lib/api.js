import axios from 'axios'

export const TOKEN_KEY = 'antriku_token'

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  headers: { Accept: 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem(TOKEN_KEY)

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  return config
})

// Token tidak berlaku lagi (dicabut, logout di perangkat lain, atau DB di-reset).
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error?.response?.status === 401 && localStorage.getItem(TOKEN_KEY)) {
      localStorage.removeItem(TOKEN_KEY)
      window.dispatchEvent(new CustomEvent('antriku:unauthorized'))
    }

    return Promise.reject(error)
  },
)

/**
 * Ambil pesan error dari respons Laravel.
 * @param {unknown} error
 * @param {string} [fallback]
 * @returns {string}
 */
export function errorMessage(error, fallback = 'Terjadi kesalahan. Coba lagi.') {
  return error?.response?.data?.message ?? fallback
}

/**
 * Ambil pesan validasi per field (422) dalam bentuk { field: 'pesan pertama' }.
 * @param {unknown} error
 * @returns {Record<string, string>}
 */
export function fieldErrors(error) {
  const errors = error?.response?.data?.errors ?? {}

  return Object.fromEntries(
    Object.entries(errors).map(([field, messages]) => [field, messages[0]]),
  )
}