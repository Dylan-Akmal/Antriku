<script setup>
import { reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import TextField from '@/components/ui/TextField.vue'
import { errorMessage, fieldErrors } from '@/lib/api'
import { homeFor } from '@/router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

const form = reactive({
  name: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
  role: 'customer',
})
const errors = ref({})
const message = ref('')
const loading = ref(false)

const roles = [
  { value: 'customer', title: 'Pelanggan', description: 'Ambil nomor antrean dan simpan riwayatnya.' },
  { value: 'owner', title: 'Pemilik tempat', description: 'Kelola tempat, layanan, loket, dan petugas.' },
]

async function submit() {
  loading.value = true
  errors.value = {}
  message.value = ''

  try {
    await auth.register(form)
    router.replace(homeFor(auth.role))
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
      <h1 class="text-2xl font-bold text-slate-900">Daftar</h1>
      <p class="mt-1 text-slate-500">Akun petugas dibuat oleh pemilik tempat, bukan lewat halaman ini.</p>
    </div>

    <form class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm" @submit.prevent="submit">
      <p v-if="message" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ message }}</p>

      <fieldset>
        <legend class="mb-2 text-sm font-medium text-slate-700">Daftar sebagai</legend>
        <div class="grid grid-cols-2 gap-3">
          <label
            v-for="option in roles"
            :key="option.value"
            class="cursor-pointer rounded-lg border p-3 transition"
            :class="form.role === option.value
              ? 'border-brand-500 bg-brand-50 ring-2 ring-brand-100'
              : 'border-slate-300 hover:border-slate-400'"
          >
            <input v-model="form.role" type="radio" :value="option.value" class="sr-only" />
            <span class="block font-semibold text-slate-800">{{ option.title }}</span>
            <span class="mt-1 block text-xs text-slate-500">{{ option.description }}</span>
          </label>
        </div>
        <p v-if="errors.role" class="mt-1 text-sm text-red-600">{{ errors.role }}</p>
      </fieldset>

      <TextField v-model="form.name" label="Nama" autocomplete="name" :error="errors.name" />
      <TextField v-model="form.email" label="Email" type="email" autocomplete="email" :error="errors.email" />
      <TextField
        v-model="form.phone"
        label="Nomor HP"
        type="tel"
        autocomplete="tel"
        placeholder="08xxxxxxxxxx"
        :error="errors.phone"
      />
      <TextField
        v-model="form.password"
        label="Password"
        type="password"
        autocomplete="new-password"
        :error="errors.password"
      />
      <TextField
        v-model="form.password_confirmation"
        label="Ulangi password"
        type="password"
        autocomplete="new-password"
        :error="errors.password_confirmation"
      />

      <button
        type="submit"
        :disabled="loading"
        class="rounded-lg bg-brand-600 py-2.5 font-semibold text-white transition hover:bg-brand-700 disabled:opacity-60"
      >
        {{ loading ? 'Memproses...' : 'Daftar' }}
      </button>

      <p class="text-center text-sm text-slate-500">
        Sudah punya akun?
        <RouterLink :to="{ name: 'login' }" class="font-medium text-brand-600 hover:underline">Masuk</RouterLink>
      </p>
    </form>
  </main>
</template>