<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { api, errorMessage } from '../../lib/api'
import { useEcho } from '../../lib/echo'
import { useAuthStore } from '../../stores/auth'
import { RESERVATION_STATUS_LABELS, TICKET_STATUS_LABELS } from '../../lib/labels'
import { counterStatus, holderId, holderName, isHeldBy } from '../../lib/counters'
import WalkInForm from '../../components/staff/WalkInForm.vue'
import WaitingList from '../../components/staff/WaitingList.vue'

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
const version = ref(0)

const counter = computed(() => desk.value?.counter ?? null)
const ticket = computed(() => desk.value?.current_ticket ?? null)
const reservation = computed(() => desk.value?.active_reservation ?? null)
const mine = computed(() => isHeldBy(counter.value, auth.user))
const totalWaiting = computed(() =>
  (desk.value?.waiting ?? []).reduce((sum, item) => sum + Number(item.waiting_count), 0),
)
const canCall = computed(
  () =>
    mine.value &&
    counter.value?.status === 'open' &&
    !ticket.value &&
    !reservation.value &&
    busy.value === '',
)

const STATUS_BADGE = {
  called: 'bg-amber-100 text-amber-700',
  serving: 'bg-sky-100 text-sky-700',
}

function ticketName(item) {
  return item?.guest_name ?? item?.customer?.name ?? item?.user?.name ?? null
}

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

function callNext() {
  run('call', () => api.post(`/staff/counters/${props.id}/call-next`))
}

function ticketAction(action) {
  run(action, () => api.post(`/staff/tickets/${ticket.value.id}/${action}`))
}

function markNoShow() {
  if (!window.confirm(`Tandai ${ticket.value?.code} tidak hadir?`)) return
  ticketAction('no-show')
}

function reservationAction(action) {
  run(`res-${action}`, () => api.post(`/staff/reservations/${reservation.value.id}/${action}`))
}

// Realtime: muat ulang meja setiap antrean di tempat ini berubah.
let channelName = null
let refreshTimer = null
let pollTimer = null

function scheduleRefresh() {
  clearTimeout(refreshTimer)
  refreshTimer = setTimeout(() => {
    version.value++
    if (busy.value === '') loadDesk().catch(() => {})
  }, 300)
}

function unsubscribe() {
  if (channelName) {
    useEcho().leave(channelName)
    channelName = null
  }
}

function subscribe(locationId) {
  unsubscribe()
  if (!locationId) return
  channelName = `locations.${locationId}`
  useEcho()
    .channel(channelName)
    .listen('.queue.updated', scheduleRefresh)
    .listen('.ticket.called', scheduleRefresh)
}

watch(() => location.value?.id, subscribe)
watch(() => props.id, load)

onMounted(() => {
  load()
  pollTimer = setInterval(() => {
    if (busy.value === '') loadDesk().catch(() => {})
  }, 30000)
})

onBeforeUnmount(() => {
  unsubscribe()
  clearTimeout(refreshTimer)
  clearInterval(pollTimer)
})
</script>

<template>
  <main class="mx-auto max-w-5xl px-4 py-8">
    <div class="flex items-center justify-between">
      <RouterLink :to="{ name: 'staff-home' }" class="text-sm text-slate-500 hover:text-slate-700">
        ← Pilih loket lain
      </RouterLink>
      <RouterLink
        v-if="location"
        :to="{ name: 'staff-reservations', params: { id: location.id } }"
        class="text-sm text-brand-700 hover:underline"
      >
        Reservasi {{ (location.unit_label ?? 'loket').toLowerCase() }} →
      </RouterLink>
    </div>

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
              :disabled="busy !== '' || Boolean(ticket)"
              :title="ticket ? 'Selesaikan antrean dulu' : ''"
              class="rounded-lg border border-amber-400 px-4 py-2 text-sm font-semibold text-amber-700 hover:bg-amber-50 disabled:cursor-not-allowed disabled:opacity-50"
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
              :disabled="busy !== '' || Boolean(ticket)"
              :title="ticket ? 'Selesaikan antrean dulu' : ''"
              class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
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

      <div v-if="reservation" class="mt-4 rounded-xl border border-violet-200 bg-violet-50 px-4 py-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <p class="text-sm font-semibold text-violet-900">
              Reservasi {{ reservation.start_time }}–{{ reservation.end_time }} · {{ reservation.customer_name }}
            </p>
            <p class="mt-0.5 text-xs text-violet-700">
              {{ RESERVATION_STATUS_LABELS[reservation.status] ?? reservation.status }}.
              Antrean biasa tidak dipanggil ke loket ini selama reservasi berlangsung.
              <span v-if="reservation.notes"> Catatan: {{ reservation.notes }}</span>
            </p>
          </div>
          <div class="flex gap-2">
            <button
              v-if="reservation.status === 'booked'"
              type="button"
              :disabled="busy !== ''"
              class="rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-700 disabled:opacity-50"
              @click="reservationAction('check-in')"
            >
              {{ busy === 'res-check-in' ? 'Menyimpan…' : 'Pelanggan hadir' }}
            </button>
            <button
              v-if="reservation.status === 'checked_in'"
              type="button"
              :disabled="busy !== ''"
              class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
              @click="reservationAction('complete')"
            >
              {{ busy === 'res-complete' ? 'Menyimpan…' : 'Reservasi selesai' }}
            </button>
          </div>
        </div>
      </div>

      <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
          <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Sedang dilayani</h2>

          <template v-if="ticket">
            <div class="mt-4 flex flex-wrap items-center gap-3">
              <p class="text-6xl font-bold tracking-tight text-slate-900">{{ ticket.code }}</p>
              <span
                class="rounded-full px-3 py-1 text-xs font-medium"
                :class="STATUS_BADGE[ticket.status] ?? 'bg-slate-100 text-slate-600'"
              >
                {{ TICKET_STATUS_LABELS[ticket.status] ?? ticket.status }}
              </span>
              <span v-if="ticket.is_priority" class="rounded-full bg-rose-100 px-3 py-1 text-xs font-medium text-rose-700">
                Prioritas
              </span>
            </div>
            <p class="mt-2 text-sm text-slate-600">
              {{ ticket.service?.name }}<span v-if="ticketName(ticket)"> · {{ ticketName(ticket) }}</span>
            </p>
            <p v-if="ticket.status === 'called'" class="mt-1 text-xs text-slate-500">
              Sudah dipanggil {{ ticket.call_count }} kali
            </p>

            <div v-if="mine" class="mt-6 flex flex-wrap gap-2">
              <template v-if="ticket.status === 'called'">
                <button
                  type="button"
                  :disabled="busy !== ''"
                  class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50"
                  @click="ticketAction('start')"
                >
                  {{ busy === 'start' ? 'Memulai…' : 'Mulai layani' }}
                </button>
                <button
                  type="button"
                  :disabled="busy !== ''"
                  class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                  @click="ticketAction('recall')"
                >
                  {{ busy === 'recall' ? 'Memanggil…' : 'Panggil ulang' }}
                </button>
                <button
                  type="button"
                  :disabled="busy !== ''"
                  class="rounded-lg border border-red-300 px-5 py-2.5 text-sm font-semibold text-red-700 hover:bg-red-50 disabled:opacity-50"
                  @click="markNoShow"
                >
                  {{ busy === 'no-show' ? 'Menandai…' : 'Tidak hadir' }}
                </button>
              </template>
              <button
                v-else-if="ticket.status === 'serving'"
                type="button"
                :disabled="busy !== ''"
                class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
                @click="ticketAction('finish')"
              >
                {{ busy === 'finish' ? 'Menyelesaikan…' : 'Selesai' }}
              </button>
            </div>
          </template>

          <template v-else>
            <p class="mt-4 text-sm text-slate-500">Belum ada antrean yang dipanggil ke loket ini.</p>
            <button
              v-if="mine"
              type="button"
              :disabled="!canCall"
              class="mt-6 w-full rounded-xl bg-brand-600 px-8 py-4 text-lg font-semibold text-white hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
              @click="callNext"
            >
              {{ busy === 'call' ? 'Memanggil…' : 'Panggil berikutnya' }}
            </button>
            <p v-if="mine && reservation" class="mt-2 text-xs text-violet-700">
              Pemanggilan antrean berhenti sampai reservasi selesai.
            </p>
          </template>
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

      <div v-if="location" class="mt-6 grid gap-6 lg:grid-cols-3">
        <WaitingList class="lg:col-span-2" :location-id="location.id" :version="version" />
        <WalkInForm :location="location" @created="scheduleRefresh" />
      </div>
    </template>
  </main>
</template>