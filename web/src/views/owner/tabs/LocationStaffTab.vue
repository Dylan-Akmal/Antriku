<script setup>
import { inject, onMounted, reactive, ref } from 'vue'
import TextField from '@/components/ui/TextField.vue'
import { api, errorMessage, fieldErrors } from '@/lib/api'

const { location } = inject('ownerLocation')

const staff = ref([])
const loading = ref(true)
const error = ref('')
const notice = ref('')

const form = reactive({ email: '', name: '', phone: '', password: '' })
const formErrors = ref({})
const formMessage = ref('')
const submitting = ref(false)

const confirmRemoveId = ref(null)
const busyId = ref(null)

function formatDate(value) {
  return value
    ? new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
    : '-'
}

function generatePassword() {
  const chars = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'
  const values = globalThis.crypto?.getRandomValues
    ? Array.from(globalThis.crypto.getRandomValues(new Uint32Array(10)))
    : Array.from({ length: 10 }, () => Math.floor(Math.random() * 2 ** 32))

  form.password = values.map((value) => chars[value % chars.length]).join('')
}

async function load() {
  loading.value = true
  error.value = ''

  try {
    const { data } = await api.get(`/owner/locations/${location.value.id}/staff`)
    staff.value = data.data
  } catch (e) {
    error.value = errorMessage(e, 'Daftar petugas gagal dimuat.')
  } finally {
    loading.value = false
  }
}

async function add() {
  submitting.value = true
  formErrors.value = {}
  formMessage.value = ''
  notice.value = ''

  const payload = {
    email: form.email,
    name: form.name.trim() || undefined,
    phone: form.phone.trim() || undefined,
    password: form.password || undefined,
  }

  try {
    const { data } = await api.post(`/owner/locations/${location.value.id}/staff`, payload)
    const added = data.data

    notice.value = form.password
      ? `${added.name} ditambahkan. Berikan email ${added.email} dan kata sandi "${form.password}" kepadanya.`
      : `${added.name} ditugaskan ke tempat ini.`

    Object.assign(form, { email: '', name: '', phone: '', password: '' })
    await load()
  } catch (e) {
    formErrors.value = fieldErrors(e)
    formMessage.value = Object.keys(formErrors.value).length ? '' : errorMessage(e)
  } finally {
    submitting.value = false
  }
}

async function remove(member) {
  busyId.value = member.id
  notice.value = ''

  try {
    const { data } = await api.delete(`/owner/locations/${location.value.id}/staff/${member.id}`)
    confirmRemoveId.value = null
    notice.value = data.message ?? 'Penugasan petugas dicabut.'
    await load()
  } catch (e) {
    confirmRemoveId.value = null
    notice.value = errorMessage(e)
  } finally {
    busyId.value = null
  }
}

onMounted(load)
</script>

<template>
  <div class="grid gap-6 lg:grid-cols-[1fr_380px]">
    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <h2 class="text-lg font-semibold text-slate-900">Petugas</h2>

      <p v-if="notice" class="mt-4 rounded-lg bg-slate-100 px-4 py-3 text-sm text-slate-700">{{ notice }}</p>
      <p v-if="error" class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>

      <div v-if="loading" class="mt-4 h-32 animate-pulse rounded-lg bg-slate-100" />

      <p v-else-if="staff.length === 0" class="mt-4 rounded-lg border border-dashed border-slate-300 p-6 text-center text-slate-500">
        Belum ada petugas. Tambahkan petugas supaya ada yang bisa membuka {{ location.unit_label.toLowerCase() }}.
      </p>

      <ul v-else class="mt-4 divide-y divide-slate-100">
        <li v-for="member in staff" :key="member.id" class="flex flex-wrap items-center gap-4 py-3">
          <span class="grid h-10 w-10 place-items-center rounded-full bg-brand-100 font-bold text-brand-700">
            {{ member.name.charAt(0).toUpperCase() }}
          </span>

          <div class="min-w-0 flex-1">
            <p class="font-medium text-slate-900">
              {{ member.name }}
              <span
                v-if="member.current_counter"
                class="ml-2 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700"
              >
                Di {{ member.current_counter.name }}
              </span>
            </p>
            <p class="text-sm text-slate-500">{{ member.email }} · {{ member.phone ?? '-' }}</p>
            <p class="text-xs text-slate-400">Ditugaskan {{ formatDate(member.assigned_at) }}</p>
          </div>

          <div v-if="confirmRemoveId === member.id" class="flex items-center gap-2 text-sm">
            <span class="text-slate-600">Lepas dari tempat ini?</span>
            <button
              type="button"
              :disabled="busyId === member.id"
              class="rounded-md bg-red-600 px-2 py-1 font-semibold text-white disabled:opacity-60"
              @click="remove(member)"
            >
              Ya
            </button>
            <button type="button" class="text-slate-500 hover:underline" @click="confirmRemoveId = null">Tidak</button>
          </div>
          <button
            v-else
            type="button"
            class="text-sm font-medium text-red-600 hover:underline"
            @click="confirmRemoveId = member.id"
          >
            Lepas
          </button>
        </li>
      </ul>

      <p class="mt-4 text-xs text-slate-400">
        Melepas petugas hanya mencabut penugasannya di tempat ini. Akunnya tetap ada, dan
        {{ location.unit_label.toLowerCase() }} yang sedang ia pakai di sini akan ditutup.
      </p>
    </section>

    <aside class="h-fit rounded-xl border border-slate-200 bg-white p-6 shadow-sm lg:sticky lg:top-6">
      <form class="flex flex-col gap-4" @submit.prevent="add">
        <h2 class="text-lg font-semibold text-slate-900">Tambah petugas</h2>
        <p class="text-sm text-slate-500">
          Untuk petugasmu dari tempat lain, cukup isi email. Untuk petugas baru, lengkapi semua kolom.
        </p>

        <p v-if="formMessage" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ formMessage }}</p>

        <TextField v-model="form.email" label="Email" type="email" autocomplete="off" :error="formErrors.email" />
        <TextField v-model="form.name" label="Nama (akun baru)" autocomplete="off" :error="formErrors.name" />
        <TextField
          v-model="form.phone"
          label="Nomor HP (akun baru)"
          type="tel"
          placeholder="08xxxxxxxxxx"
          autocomplete="off"
          :error="formErrors.phone"
        />
        <div>
          <TextField
            v-model="form.password"
            label="Kata sandi awal (akun baru)"
            autocomplete="new-password"
            :error="formErrors.password"
          />
          <button type="button" class="mt-1 text-sm font-medium text-brand-600 hover:underline" @click="generatePassword">
            Buat kata sandi acak
          </button>
        </div>

        <button
          type="submit"
          :disabled="submitting"
          class="rounded-lg bg-brand-600 py-2.5 font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
        >
          {{ submitting ? 'Menyimpan...' : 'Tambah petugas' }}
        </button>
      </form>
    </aside>
  </div>
</template>