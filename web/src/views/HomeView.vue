<script setup>
import { onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import LocationStatusBadge from '@/components/LocationStatusBadge.vue'
import { api, errorMessage } from '@/lib/api'
import { CATEGORY_LABELS } from '@/lib/labels'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const search = ref(typeof route.query.search === 'string' ? route.query.search : '')
const category = ref(typeof route.query.category === 'string' ? route.query.category : '')
const page = ref(Number(route.query.page) || 1)

const locations = ref([])
const meta = ref(null)
const loading = ref(true)
const error = ref('')

const categories = Object.entries(CATEGORY_LABELS)

async function load() {
  loading.value = true
  error.value = ''

  try {
    const { data } = await api.get('/locations', {
      params: {
        search: search.value.trim() || undefined,
        category: category.value || undefined,
        page: page.value,
      },
    })
    locations.value = data.data
    meta.value = data.meta
  } catch (e) {
    error.value = errorMessage(e, 'Daftar tempat gagal dimuat.')
  } finally {
    loading.value = false
  }
}

function syncQuery() {
  router.replace({
    query: {
      search: search.value.trim() || undefined,
      category: category.value || undefined,
      page: page.value > 1 ? page.value : undefined,
    },
  })
}

function refresh() {
  syncQuery()
  load()
}

let searchTimer = null

watch(search, () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    page.value = 1
    refresh()
  }, 350)
})

watch(category, () => {
  page.value = 1
  refresh()
})

function goToPage(target) {
  page.value = target
  refresh()
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

onMounted(load)
</script>

<template>
  <main class="mx-auto max-w-6xl px-4 py-10">
    <section class="mb-8">
      <p v-if="auth.isLoggedIn" class="text-sm font-medium text-brand-600">Halo, {{ auth.user.name }}</p>
      <h1 class="mt-1 max-w-2xl text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
        Ambil nomor antrean dari mana saja.
      </h1>
      <p class="mt-2 max-w-xl text-slate-500">
        Pilih tempat, ambil nomor, lalu datang saat giliranmu hampir tiba.
      </p>
    </section>

    <section class="mb-6 flex flex-col gap-3">
      <input
        v-model="search"
        type="search"
        placeholder="Cari nama tempat atau alamat..."
        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-100"
      />

      <div class="flex flex-wrap gap-2">
        <button
          type="button"
          class="rounded-full px-3 py-1 text-sm font-medium transition"
          :class="category === '' ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-300 hover:bg-slate-50'"
          @click="category = ''"
        >
          Semua
        </button>
        <button
          v-for="[value, label] in categories"
          :key="value"
          type="button"
          class="rounded-full px-3 py-1 text-sm font-medium transition"
          :class="category === value ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-300 hover:bg-slate-50'"
          @click="category = value"
        >
          {{ label }}
        </button>
      </div>
    </section>

    <p v-if="error" class="rounded-lg bg-red-50 px-4 py-3 text-red-700">{{ error }}</p>

    <div v-else-if="loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <div v-for="n in 3" :key="n" class="h-36 animate-pulse rounded-xl bg-slate-200" />
    </div>

    <p v-else-if="locations.length === 0" class="rounded-xl border border-dashed border-slate-300 p-10 text-center text-slate-500">
      Tidak ada tempat yang cocok dengan pencarian ini.
    </p>

    <template v-else>
      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <RouterLink
          v-for="location in locations"
          :key="location.id"
          :to="{ name: 'location', params: { slug: location.slug } }"
          class="group flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-300 hover:shadow-md"
        >
          <div class="flex items-start justify-between gap-3">
            <span class="text-xs font-medium uppercase tracking-wide text-slate-400">
              {{ CATEGORY_LABELS[location.category] ?? location.category }}
            </span>
            <LocationStatusBadge :location="location" />
          </div>
          <h2 class="text-lg font-semibold text-slate-900 group-hover:text-brand-700">{{ location.name }}</h2>
          <p class="text-sm text-slate-500">{{ location.address }}, {{ location.city }}</p>
        </RouterLink>
      </div>

      <nav v-if="meta && meta.last_page > 1" class="mt-8 flex items-center justify-center gap-3">
        <button
          type="button"
          class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm disabled:opacity-40"
          :disabled="meta.current_page <= 1"
          @click="goToPage(meta.current_page - 1)"
        >
          Sebelumnya
        </button>
        <span class="text-sm text-slate-500">Halaman {{ meta.current_page }} dari {{ meta.last_page }}</span>
        <button
          type="button"
          class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm disabled:opacity-40"
          :disabled="meta.current_page >= meta.last_page"
          @click="goToPage(meta.current_page + 1)"
        >
          Berikutnya
        </button>
      </nav>
    </template>
  </main>
</template>