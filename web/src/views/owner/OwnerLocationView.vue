<script setup>
import { computed, provide, ref, watch } from 'vue'
import { RouterLink, RouterView } from 'vue-router'
import { api, errorMessage } from '@/lib/api'
import { CATEGORY_LABELS } from '@/lib/labels'

const props = defineProps({
  id: { type: String, required: true },
})

const location = ref(null)
const loading = ref(true)
const error = ref('')

async function load() {
  loading.value = true
  error.value = ''

  try {
    const { data } = await api.get(`/owner/locations/${props.id}`)
    location.value = data.data
  } catch (e) {
    error.value = e?.response?.status === 404 ? 'Tempat tidak ditemukan.' : errorMessage(e)
  } finally {
    loading.value = false
  }
}

/** Gabungkan data baru; field yang tidak dikirim backend (jam, jumlah) tetap dipakai. */
function update(data) {
  location.value = { ...location.value, ...data }
}

provide('ownerLocation', { location, reload: load, update })

watch(() => props.id, load, { immediate: true })

const tabs = computed(() => [
  { name: 'owner-location', label: 'Info' },
  { name: 'owner-location-report', label: 'Laporan' },
  { name: 'owner-location-hours', label: 'Jam buka' },
  { name: 'owner-location-services', label: 'Layanan' },
  { name: 'owner-location-counters', label: location.value?.unit_label ?? 'Loket' },
  { name: 'owner-location-staff', label: 'Petugas' },
  { name: 'owner-location-qr', label: 'QR & Poster' },
])
</script>

<template>
  <main class="mx-auto max-w-6xl px-4 py-10">
    <RouterLink :to="{ name: 'owner-home' }" class="text-sm font-medium text-brand-600 hover:underline">
      &larr; Tempat saya
    </RouterLink>

    <div v-if="loading && !location" class="mt-4 h-40 animate-pulse rounded-xl bg-slate-200" />

    <p v-else-if="error" class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-red-700">{{ error }}</p>

    <template v-else-if="location">
      <header class="mt-3 flex flex-wrap items-start justify-between gap-4">
        <div>
          <div class="flex items-center gap-3">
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
          <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ location.name }}</h1>
          <p class="text-slate-500">{{ location.address }}, {{ location.city }}</p>
        </div>

        <div class="flex gap-3 text-sm">
          <RouterLink
            :to="{ name: 'location', params: { slug: location.slug } }"
            target="_blank"
            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50"
          >
            Halaman publik ↗
          </RouterLink>
          <RouterLink
            :to="{ name: 'display', params: { slug: location.slug } }"
            target="_blank"
            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50"
          >
            Layar display ↗
          </RouterLink>
        </div>
      </header>

      <nav class="mt-6 flex gap-1 overflow-x-auto border-b border-slate-200">
        <RouterLink
          v-for="tab in tabs"
          :key="tab.name"
          :to="{ name: tab.name, params: { id } }"
          class="-mb-px whitespace-nowrap border-b-2 border-transparent px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-800"
          exact-active-class="!border-brand-600 !text-brand-700"
        >
          {{ tab.label }}
        </RouterLink>
      </nav>

      <div class="mt-6">
        <RouterView />
      </div>
    </template>
  </main>
</template>