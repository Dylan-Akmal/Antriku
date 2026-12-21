<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { api, errorMessage } from '../../lib/api'
import { useEcho } from '../../lib/echo'
import { RESERVATION_STATUS_LABELS, todayIso } from '../../lib/labels'
import ReservationForm from '../../components/staff/ReservationForm.vue'

const props = defineProps({
  id: { type: [String, Number], required: true },
})

const STATUS_BADGE = {
  booked: 'bg-sky-100 text-sky-700',
  checked_in: 'bg-violet-100 text-violet-700',
  completed: 'bg-emerald-100 text-emerald-700',
  cancelled: 'bg-slate-100 text-slate-500',
  no_show: 'bg-red-100 text-red-700',
}

const ACTIONS = {
  booked: [
    { action: 'check-in', label: 'Hadir', style: 'bg-brand-600 text-white hover:bg-brand-700' },
    { action: 'no-show', label: 'Tidak hadir', style: 'border border-red-300 text-red-700 hover:bg-red-50' },
    { action: 'cancel', label: 'Batalkan', style: 'border border-slate-300 text-slate-600 hover:bg-slate-50' },
  ],
  checked_in: [
    { action: 'complete', label: 'Selesai', style: 'bg-emerald-600 text-white hover:bg-emerald-700' },
  ],
}

const CONFIRM = {
  cancel: 'Batalkan reservasi ini?',
  'no-show': 'Tandai pelanggan reservasi ini tidak hadir?',
}

const location = ref(null)
const reservations = ref([])
const date = ref(todayIso())
const loading = ref(true)
const listLoading = ref(false)
const error = ref('')
const notice = ref('')
const busyKey = ref('')

async function loadLocation() {
  const { data } = await api.get('/staff/locations')
  location.value = (data.data ?? []).find((item) => Number(item.id) === Number(props.id)) ?? null
  if (!location.value) error.value = 'Tempat tidak ditemukan atau Anda tidak ditugaskan di sini.'
}

async function loadReservations() {
  listLoading.value = true
  try {
    const { data } = await api.get(`/staff/locations/${props.id}/reservations`, {
      params: { date: date.value },
    })
    reservations.value = data.data ?? []
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    listLoading.value = false
  }
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    await loadLocation()
    if (location.value) await loadReservations()
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    loading.value = false
  }
}

async function act(reservation, action) {
  if (CONFIRM[action] && !window.confirm(CONFIRM[action])) return
  busyKey.value = `${reservation.id}:${action}`
  error.value = ''
  notice.value = ''
  try {
    const { data } = await api.post(`/staff/reservations/${reservation.id}/${action}`)
    notice.value = data.message ?? ''
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    busyKey.value = ''
    await loadReservations()
  }
}

function onCreated(reservation) {
  if (reservation?.reserved_date && reservation.reserved_date !== date.value) {
    date.value = reservation.reserved_date
  } else {
    loadReservations()
  }
}

// Realtime: muat ulang daftar saat ada perubahan di tempat ini.
let channelName = null
let refreshTimer = null

function subscribe() {
  channelName = `locations.${props.id}`
  useEcho()
    .channel(channelName)
    .listen('.queue.updated', () => {
      clearTimeout(refreshTimer)
      refreshTimer = setTimeout(() => loadReservations(), 300)
    })
}

function unsubscribe() {
  if (channelName) {
    useEcho().leave(channelName)
    channelName = null
  }
}

watch(date, () => {
  notice.value = ''
  loadReservations()
})

watch(
  () => props.id,
  () => {
    unsubscribe()
    subscribe()
    load()
  },
)

onMounted(() => {
  subscribe()
  load()
})

onBeforeUnmount(() => {
  unsubscribe()
  clearTimeout(refreshTimer)
})
</script>

<template>
  <main class="mx-auto max-w-5xl px-4 py-8">
    <RouterLink :to="{ name: 'staff-home' }" class="text-sm text-slate-500 hover:text-slate-700">
      ← Meja Petugas
    </RouterLink>

    <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
      <div>
        <p class="text-sm text-slate-500">{{ location?.name }}</p>
        <h1 class="text-2xl font-bold text-slate-900">Reservasi {{ (location?.unit_label ?? 'loket').toLowerCase() }}</h1>
      </div>
      <div class="flex items-center gap-2">
        <input
          v-model="date"
          type="date"
          class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none"
        />
        <button
          type="button"
          class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"
          @click="date = todayIso()"
        >
          Hari ini
        </button>
      </div>
    </div>

    <p v-if="notice" class="mt-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ notice }}</p>
    <p v-if="error" class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>

    <p v-if="loading" class="mt-6 text-sm text-slate-500">Memuat…</p>

    <div v-else-if="location" class="mt-6 grid gap-6 lg:grid-cols-3">
      <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
        <div class="flex items-center justify-between">
          <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Daftar reservasi</h2>
          <span class="text-xs text-slate-400">{{ listLoading ? 'Memuat…' : `${reservations.length} reservasi` }}</span>
        </div>

        <p v-if="!reservations.length && !listLoading" class="mt-4 text-sm text-slate-500">
          Belum ada reservasi pada tanggal ini.
        </p>

        <ul v-else class="mt-4 divide-y divide-slate-100">
          <li v-for="reservation in reservations" :key="reservation.id" class="py-3">
            <div class="flex flex-wrap items-start justify-between gap-3">
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="font-mono text-base font-bold text-slate-900">
                    {{ reservation.start_time }}–{{ reservation.end_time }}
                  </span>
                  <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">
                    {{ reservation.counter?.name }}
                  </span>
                  <span
                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                    :class="STATUS_BADGE[reservation.status] ?? 'bg-slate-100 text-slate-600'"
                  >
                    {{ RESERVATION_STATUS_LABELS[reservation.status] ?? reservation.status }}
                  </span>
                </div>
                <p class="mt-0.5 text-sm text-slate-700">
                  {{ reservation.customer_name }}
                  <span v-if="reservation.customer_phone" class="text-slate-400">· {{ reservation.customer_phone }}</span>
                </p>
                <p v-if="reservation.notes" class="mt-0.5 text-xs text-slate-500">Catatan: {{ reservation.notes }}</p>
              </div>

              <div v-if="ACTIONS[reservation.status]" class="flex flex-wrap gap-2">
                <button
                  v-for="item in ACTIONS[reservation.status]"
                  :key="item.action"
                  type="button"
                  :disabled="busyKey !== ''"
                  class="rounded-lg px-3 py-1.5 text-xs font-semibold disabled:opacity-50"
                  :class="item.style"
                  @click="act(reservation, item.action)"
                >
                  {{ busyKey === `${reservation.id}:${item.action}` ? '…' : item.label }}
                </button>
              </div>
            </div>
          </li>
        </ul>
      </section>

      <ReservationForm :location="location" :date="date" @created="onCreated" />
    </div>
  </main>
</template>