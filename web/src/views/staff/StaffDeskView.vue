<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { api, errorMessage } from '../../lib/api'
import { useAuthStore } from '../../stores/auth'
import { TICKET_STATUS_LABELS } from '../../lib/labels'
import { counterStatus, holderId, holderName, isHeldBy } from '../../lib/counters'

const props = defineProps({
  id: { type: [String, Number], required: true },
})

const router = useRouter()
const auth = useAuthStore()

const desk = ref(null)
const location = ref(null)
const loading = ref(true)
const busy = ref('')
const error = ref('')
const notice = ref('')

const counter = computed(() => desk.value?.counter ?? null)
const mine = computed(() => isHeldBy(counter.value, auth.user))
const totalWaiting = computed(() =>
  (desk.value?.waiting ?? []).reduce((sum, item) => sum + Number(item.waiting_count), 0),
)

async function loadDesk() {
  const { data } = await api.get(`/staff/counters/${props.id}/desk`)
  desk.value = data
}

async function loadLocation() {
  const { data } = await api.get('/staff/locations')
  location.value =
    (data.data ?? []).find((item) => item.counters?.some((c) => Number(c.id) === Number(props.id))) ?? null
}

async function load() {
  loading.value = true
  error.value = ''
  notice.value = ''
  try {
    await Promise.all([loadDesk(), loadLocation()])
  } catch (e) {
    desk.value = null
    error.value = errorMessage(e)
  } finally {
    loading.value = false
  }
}

async function run(action, request, after) {
  busy.value = action
  error.value = ''
  notice.value = ''
  try {
    const { data } = await request()
    notice.value = data?.message ?? ''
    if (after) await after(data)
    else await loadDesk()
  } catch (e) {
    error.value = errorMessage(e)
    await loadDesk().catch(() => {})
  } finally {
    busy.value = ''
  }
}

function openCounter() {
  run('open', () => api.post(`/staff/counters/${props.id}/open`))
}

function pauseCounter() {
  run('pause', () => api.post(`/staff/counters/${props.id}/pause`))
}

function resumeCounter() {
  run('resume', () => api.post(`/staff/counters/${props.id}/resume`))
}

function closeCounter() {
  if (!window.confirm(`Tutup ${counter.value?.name}? Anda tidak lagi memegang loket ini.`)) return
  run('close', () => api.post(`/staff/counters/${props.id}/close`), () =>
    router.push({ name: 'staff-home' }),
  )
}

onMounted(load)
watch(() => props.id, load)
</script>

<template>
  <main class="mx-auto max-w-5xl px-4 py-8">
    <RouterLink :to="{ name: 'staff-home' }" class="text-sm text-slate-500 hover:text-slate-700">
      ← Pilih loket lain
    </RouterLink>

    <p v-if="loading" class="mt-6 text-sm text-slate-500">Memuat meja…</p>

    <p v-else-if="!desk" class="mt-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
      {{ error || 'Meja tidak ditemukan.' }}
    </p>

    <template v-else>
      <header class="mt-3 flex flex-wrap items-end justify-between gap-4">
        <div>
          <p class="text-sm text-slate-500">{{ location?.name }}</p>
          <div class="flex items-center gap-3">
            <h1 class="text-3xl font-bold text-slate-900">{{ counter.name }}</h1>
            <span class="rounded-full px-3 py-1 text-xs font-medium" :class="counterStatus(counter).badge">
              {{ counterStatus(counter).label }}
            </span>
          </div>
        </div>

        <div class="flex flex-wrap gap-2">
          <template v-if="mine">
            <button
              v-if="counter.status === 'open'"
              type="button"
              :disabled="busy !== ''"
              class="rounded-lg border border-amber-400 px-4 py-2 text-sm font-semibold text-amber-700 hover:bg-amber-50 disabled:opacity-50"
              @click="pauseCounter"
            >
              {{ busy === 'pause' ? 'Menjeda…' : 'Jeda' }}
            </button>
            <button
              v-else-if="counter.status === 'paused'"
              type="button"
              :disabled="busy !== ''"
              class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
              @click="resumeCounter"
            >
              {{ busy === 'resume' ? 'Melanjutkan…' : 'Lanjutkan' }}
            </button>
            <button
              type="button"
              :disabled="busy !== ''"
              class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50"
              @click="closeCounter"
            >
              {{ busy === 'close' ? 'Menutup…' : 'Tutup' }}
            </button>
          </template>
          <button
            v-else-if="holderId(counter) === null"
            type="button"
            :disabled="busy !== ''"
            class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50"
            @click="openCounter"
          >
            {{ busy === 'open' ? 'Membuka…' : 'Buka & pegang' }}
          </button>
        </div>
      </header>

      <p v-if="notice" class="mt-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ notice }}</p>
      <p v-if="error" class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>

      <p v-if="!mine" class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800">
        {{
          holderName(counter)
            ? `Loket ini sedang dipegang ${holderName(counter)}. Anda hanya bisa melihat.`
            : 'Loket ini belum dipegang. Klik "Buka & pegang" untuk mulai melayani.'
        }}
      </p>
      <p v-else-if="counter.status === 'paused'" class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800">
        Loket sedang dijeda. Antrean tidak akan dipanggil ke loket ini sampai Anda klik "Lanjutkan".
      </p>

      <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
          <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Sedang dilayani</h2>
          <div v-if="desk.current_ticket" class="mt-4">
            <p class="text-6xl font-bold tracking-tight text-slate-900">{{ desk.current_ticket.code }}</p>
            <p class="mt-2 text-sm text-slate-600">
              {{ TICKET_STATUS_LABELS[desk.current_ticket.status] ?? desk.current_ticket.status }}
            </p>
          </div>
          <p v-else class="mt-4 text-sm text-slate-500">Belum ada antrean yang dipanggil ke loket ini.</p>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
          <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Antrean menunggu</h2>
            <button type="button" class="text-xs text-brand-700 hover:underline" @click="loadDesk">Muat ulang</button>
          </div>
          <p class="mt-2 text-4xl font-bold text-slate-900">{{ totalWaiting }}</p>
          <ul v-if="desk.waiting.length" class="mt-4 divide-y divide-slate-100">
            <li v-for="item in desk.waiting" :key="item.service_id" class="flex items-center justify-between py-2 text-sm">
              <span>
                <span class="font-mono font-semibold text-slate-900">{{ item.prefix }}</span>
                <span class="ml-2 text-slate-600">{{ item.name }}</span>
              </span>
              <span class="font-semibold text-slate-900">{{ item.waiting_count }}</span>
            </li>
          </ul>
          <p v-else class="mt-4 text-sm text-slate-500">Loket ini belum punya layanan aktif.</p>
        </section>
      </div>
    </template>
  </main>
</template>