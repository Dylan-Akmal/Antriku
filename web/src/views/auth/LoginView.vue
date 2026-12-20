<script setup>
import { reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import TextField from '@/components/ui/TextField.vue'
import { errorMessage, fieldErrors } from '@/lib/api'
import { homeFor } from '@/router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const form = reactive({ email: '', password: '' })
const errors = ref({})
const message = ref('')
const loading = ref(false)

const demoAccounts = [
  { label: 'Pemilik', email: 'owner@antriku.test', password: 'rahasia456' },
  { label: 'Petugas klinik', email: 'bima@antriku.test', password: 'rahasia123' },
  { label: 'Pelanggan', email: 'leeah@antriku.test', password: 'rahasia123' },
]

function useDemo(account) {
  form.email = account.email
  form.password = account.password
}

function safeRedirect() {
  const target = route.query.redirect

  return typeof target === 'string' && target.startsWith('/') && !target.startsWith('//')
    ? target
    : null
}

async function submit() {
  loading.value = true
  errors.value = {}
  message.value = ''

  try {
    await auth.login(form)
    router.replace(safeRedirect() ?? homeFor(auth.role))
  } catch (e) {
    errors.value = fieldErrors(e)
    message.value = Object.keys(errors.value).length ? '' : errorMessage(e)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <main class="mx-auto flex max-w-md flex-col gap-6 px-4 py-12">
    <div>
      <h1 class="text-2xl font-bold text-slate-900">Masuk</h1>
      <p class="mt-1 text-slate-500">Masuk sebagai pemilik, petugas, atau pelanggan.</p>
    </div>

    <p
      v-if="route.query.expired"
      class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
    >
      Sesi kamu sudah berakhir. Silakan masuk lagi.
    </p>

    <form class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm" @submit.prevent="submit">
      <p v-if="message" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ message }}</p>

      <TextField v-model="form.email" label="Email" type="email" autocomplete="email" :error="errors.email" />
      <TextField
        v-model="form.password"
        label="Password"
        type="password"
        autocomplete="current-password"
        :error="errors.password"
      />

      <button
        type="submit"
        :disabled="loading"
        class="rounded-lg bg-brand-600 py-2.5 font-semibold text-white transition hover:bg-brand-700 disabled:opacity-60"
      >
        {{ loading ? 'Memproses...' : 'Masuk' }}
      </button>

      <p class="text-center text-sm text-slate-500">
        Belum punya akun?
        <RouterLink :to="{ name: 'register' }" class="font-medium text-brand-600 hover:underline">Daftar</RouterLink>
      </p>
    </form>

    <div class="rounded-xl border border-dashed border-slate-300 p-4">
      <p class="text-sm font-medium text-slate-600">Akun demo</p>
      <div class="mt-3 flex flex-wrap gap-2">
        <button
          v-for="account in demoAccounts"
          :key="account.email"
          type="button"
          class="rounded-full bg-slate-100 px-3 py-1 text-sm text-slate-700 hover:bg-brand-50 hover:text-brand-700"
          @click="useDemo(account)"
        >
          {{ account.label }}
        </button>
      </div>
    </div>
  </main>
</template>