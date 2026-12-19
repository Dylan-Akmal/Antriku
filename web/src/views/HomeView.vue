<script setup>
import { onMounted, ref } from 'vue'
import { api, errorMessage } from '@/lib/api'

const health = ref(null)
const error = ref('')
const loading = ref(true)

onMounted(async () => {
  try {
    const { data } = await api.get('/health')
    health.value = data
  } catch (e) {
    error.value = errorMessage(e, 'Tidak bisa terhubung ke API. Pastikan php artisan serve berjalan.')
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <main class="mx-auto flex min-h-screen max-w-xl flex-col justify-center gap-6 px-6">
    <div>
      <h1 class="text-3xl font-bold text-brand-700">Antriku</h1>
      <p class="mt-1 text-slate-500">Antrean online realtime</p>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
      <p class="text-sm font-medium text-slate-500">Koneksi API</p>

      <p v-if="loading" class="mt-2 text-slate-400">Memeriksa...</p>

      <p v-else-if="error" class="mt-2 font-medium text-red-600">{{ error }}</p>

      <div v-else class="mt-2">
        <p class="font-medium text-emerald-600">Terhubung</p>
        <pre class="mt-3 overflow-x-auto rounded-lg bg-slate-100 p-3 text-xs">{{ health }}</pre>
      </div>
    </div>
  </main>
</template>