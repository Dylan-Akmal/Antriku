<script setup>
import { ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import LocationForm from '@/components/owner/LocationForm.vue'
import { api, errorMessage, fieldErrors } from '@/lib/api'

const router = useRouter()

const errors = ref({})
const message = ref('')
const submitting = ref(false)

async function create(form) {
  submitting.value = true
  errors.value = {}
  message.value = ''

  try {
    const { data } = await api.post('/owner/locations', form)
    router.push({ name: 'owner-location', params: { id: data.data.id } })
  } catch (e) {
    errors.value = fieldErrors(e)
    message.value = Object.keys(errors.value).length ? '' : errorMessage(e)
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <main class="mx-auto max-w-2xl px-4 py-10">
    <RouterLink :to="{ name: 'owner-home' }" class="text-sm font-medium text-brand-600 hover:underline">
      &larr; Tempat saya
    </RouterLink>
    <h1 class="mt-2 text-2xl font-bold text-slate-900">Tambah tempat</h1>
    <p class="mt-1 text-slate-500">
      Jam buka bawaan Senin–Sabtu 08.00–17.00 dan Minggu tutup. Semuanya bisa diubah setelah tempat dibuat.
    </p>

    <div class="mt-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <p v-if="message" class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ message }}</p>
      <LocationForm :errors="errors" :submitting="submitting" submit-label="Buat tempat" @submit="create" />
    </div>
  </main>
</template>