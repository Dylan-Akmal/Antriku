<script setup>
import { onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { api, errorMessage } from '@/lib/api'
import { CATEGORY_LABELS } from '@/lib/labels'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()

const search = ref('')
const locations = ref([])
const loading = ref(true)
const error = ref('')

async function load() {
  loading.value = true
  error.value = ''

  try {
    const { data } = await api.get('/owner/locations', {
      params: { search: search.value.trim() || undefined },
    })
    locations.value = data.data
  } catch (e) {
    error.value = errorMessage(e, 'Daftar tempat gagal dimuat.')
  } finally {
    loading.value = false
  }
}

let timer = null
watch(search, () => {
  clearTimeout(timer)
  timer = setTimeout(load, 350)
})

onMounted(load)
</script>

<template>
  <main class="mx-auto max-w-6xl px-4 py-10">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <p class="text-sm font-medium text-brand-600">Halo, {{ auth.user.name }}</p>
        <h1 class="text-2xl font-bold text-slate-900">Tempat saya</h1>
      </div>
      <RouterLink
        :to="{ name: 'owner-location-create' }"
        class="rounded-lg bg-brand-600 px-4 py-2 font-semibold text-white hover:bg-brand-700"
      >
        + Tambah tempat
      </RouterLink>
    </div>

    <input
      v-model="search"
      type="search"
      placeholder="Cari nama tempat..."
      class="mt-6 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-100"
    />

    <p v-if="error" class="mt-6 rounded-lg bg-red-50 px-4 py-3 text-red-700">{{ error }}</p>

    <div v-else-if="loading" class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <div v-for="n in 3" :key="n" class="h-40 animate-pulse rounded-xl bg-slate-200" />
    </div>

    <div
      v-else-if="locations.length === 0"
      class="mt-6 rounded-xl border border-dashed border-slate-300 p-10 text-center text-slate-500"
    >
      {{ search ? 'Tidak ada tempat yang cocok.' : 'Belum ada tempat. Mulai dengan menambahkan tempat pertamamu.' }}
    </div>

    <div v-else class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <RouterLink
        v-for="location in locations"
        :key="location.id"
        :to="{ name: 'owner-location', params: { id: location.id } }"
        class="group flex flex-col gap-2 rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-300 hover:shadow-md"
      >
        <div class="flex items-center justify-between">
          <span class="text-xs font-medium uppercase tracking-wide text-slate-400">
            {{ CATEGORY_LABELS[location.category] ?? location.category }}
          </span>
          <span
            class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
            :class="location.is_paused ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700'"
          >
            {{ location.is_paused ? 'Dijeda' : 'Aktif' }}
          </span>
        </div>
        <h2 class="text-lg font-semibold text-slate-900 group-hover:text-brand-700">{{ location.name }}</h2>
        <p class="text-sm text-slate-500">{{ location.address }}, {{ location.city }}</p>
        <p class="mt-auto pt-2 text-sm text-slate-600">
          {{ location.services_count }} layanan · {{ location.counters_count }} {{ location.unit_label.toLowerCase() }}
        </p>
      </RouterLink>
    </div>
  </main>
</template>