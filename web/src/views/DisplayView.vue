<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { api, errorMessage } from '@/lib/api'
import { useEcho } from '@/lib/echo'
import { playChime } from '@/lib/sound'

const props = defineProps({
  slug: { type: String, required: true },
})

const snapshot = ref(null)
const error = ref('')
const started = ref(false)
const live = ref(false)
const latestCall = ref(null)
const flashing = ref(false)
const now = ref(new Date())

const location = computed(() => snapshot.value?.location ?? null)
const unitLabel = computed(() => location.value?.unit_label ?? 'Loket')
const history = computed(() => (snapshot.value?.recent_calls ?? [])
  .filter((call) => call.code !== latestCall.value?.code)
  .slice(0, 4))
const clock = computed(() => now.value.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }))
const dateLabel = computed(() => now.value.toLocaleDateString('id-ID', {
  weekday: 'long',
  day: 'numeric',
  month: 'long',
  year: 'numeric',
}))

const COUNTER_STATUS = {
  closed: { label: 'Tutup', classes: 'text-slate-500' },
  paused: { label: 'Istirahat', classes: 'text-amber-400' },
  open: { label: 'Buka', classes: 'text-emerald-400' },
}

async function load() {
  try {
    const { data } = await api.get(`/locations/${props.slug}/queue`)
    snapshot.value = data
    error.value = ''

    // Saat pertama dibuka, tampilkan panggilan terakhir tanpa bunyi.
    if (!latestCall.value && data.recent_calls?.length) {
      const [last] = data.recent_calls
      latestCall.value = { code: last.code, counter: last.counter, service: last.service }
    }
  } catch (e) {
    error.value = e?.response?.status === 404 ? 'Tempat tidak ditemukan.' : errorMessage(e)
  }
}

let reloadTimer = null
function scheduleReload() {
  clearTimeout(reloadTimer)
  reloadTimer = setTimeout(load, 300)
}

// ---------- Pengumuman ----------
function speak({ code, counter }) {
  if (!('speechSynthesis' in window)) return

  const prefix = code.replace(/\d+/g, '').split('').join(' ')
  const number = Number(code.replace(/\D/g, ''))
  const utterance = new SpeechSynthesisUtterance(`Nomor antrean ${prefix} ${number}, silakan menuju ${counter}.`)

  utterance.lang = 'id-ID'
  utterance.rate = 0.9

  const voice = window.speechSynthesis.getVoices().find((item) => item.lang?.toLowerCase().startsWith('id'))
  if (voice) utterance.voice = voice

  window.speechSynthesis.speak(utterance)
}

let flashTimer = null
function announce(call) {
  latestCall.value = call
  flashing.value = true
  clearTimeout(flashTimer)
  flashTimer = setTimeout(() => {
    flashing.value = false
  }, 8000)

  if (started.value) {
    playChime()
    setTimeout(() => speak(call), 900)
  }
}

function onTicketCalled(payload) {
  announce({
    code: payload.ticket.code,
    counter: payload.counter.name,
    service: payload.service.name,
  })
  scheduleReload()
}

// ---------- Realtime ----------
let echo = null
let channelName = null

function onStateChange({ current }) {
  live.value = current === 'connected'
}

function subscribe() {
  if (!location.value || channelName) return

  echo = useEcho()
  channelName = `locations.${location.value.id}`

  echo.channel(channelName)
    .listen('.ticket.called', onTicketCalled)
    .listen('.queue.updated', scheduleReload)

  const connection = echo.connector.pusher.connection
  live.value = connection.state === 'connected'
  connection.bind('state_change', onStateChange)
}

function start() {
  started.value = true
  playChime()
  document.documentElement.requestFullscreen?.().catch(() => {})
}

let clockTimer = null
let pollTimer = null

onMounted(async () => {
  await load()
  subscribe()

  clockTimer = setInterval(() => {
    now.value = new Date()
  }, 1000)
  pollTimer = setInterval(load, 60000)
})

onBeforeUnmount(() => {
  clearInterval(clockTimer)
  clearInterval(pollTimer)
  clearTimeout(reloadTimer)
  clearTimeout(flashTimer)
  window.speechSynthesis?.cancel()

  if (echo && channelName) {
    echo.connector.pusher.connection.unbind('state_change', onStateChange)
    echo.leave(channelName)
  }
})
</script>

<template>
  <div class="min-h-screen bg-slate-950 text-white">
    <div v-if="error" class="grid min-h-screen place-items-center text-2xl text-slate-300">{{ error }}</div>

    <div v-else-if="!snapshot" class="grid min-h-screen place-items-center text-xl text-slate-500">Memuat...</div>

    <div v-else class="flex min-h-screen flex-col gap-6 p-8">
      <!-- Kepala -->
      <header class="flex items-center justify-between">
        <div>
          <p class="text-sm font-semibold uppercase tracking-[0.3em] text-brand-100/70">Antriku</p>
          <h1 class="text-4xl font-bold">{{ location.name }}</h1>
        </div>
        <div class="text-right">
          <p class="text-5xl font-bold tabular-nums">{{ clock }}</p>
          <p class="text-slate-400">{{ dateLabel }}</p>
        </div>
      </header>

      <p
        v-if="location.is_paused || !location.is_open"
        class="rounded-xl bg-amber-500/15 px-6 py-3 text-xl text-amber-300"
      >
        {{ location.is_paused ? `Antrean dijeda${location.pause_reason ? `: ${location.pause_reason}` : ''}` : 'Tempat sedang tutup.' }}
      </p>

      <div class="grid flex-1 gap-6 lg:grid-cols-[1.4fr_1fr]">
        <!-- Panggilan terakhir -->
        <section
          class="flex flex-col items-center justify-center rounded-3xl p-10 text-center transition-colors duration-500"
          :class="flashing ? 'bg-amber-400 text-slate-950' : 'bg-brand-700'"
        >
          <p class="text-2xl font-semibold uppercase tracking-widest opacity-80">Nomor dipanggil</p>
          <template v-if="latestCall">
            <p class="my-4 text-[10rem] leading-none font-black tracking-tight tabular-nums" :class="flashing ? 'animate-pulse' : ''">
              {{ latestCall.code }}
            </p>
            <p class="text-5xl font-bold">{{ latestCall.counter }}</p>
            <p class="mt-2 text-2xl opacity-80">{{ latestCall.service }}</p>
          </template>
          <p v-else class="my-10 text-4xl opacity-70">Belum ada panggilan</p>
        </section>

        <!-- Loket -->
        <section class="flex flex-col gap-3">
          <h2 class="text-xl font-semibold text-slate-400">{{ unitLabel }}</h2>
          <div class="grid gap-3">
            <div
              v-for="counter in snapshot.counters"
              :key="counter.id"
              class="flex items-center justify-between rounded-2xl bg-slate-900 px-6 py-4"
            >
              <div>
                <p class="text-2xl font-semibold">{{ counter.name }}</p>
                <p class="text-sm" :class="counter.is_reserved ? 'text-sky-400' : COUNTER_STATUS[counter.status]?.classes">
                  {{ counter.is_reserved ? 'Reservasi' : COUNTER_STATUS[counter.status]?.label ?? counter.status }}
                </p>
              </div>
              <p class="text-5xl font-bold tabular-nums" :class="counter.current_ticket ? 'text-white' : 'text-slate-700'">
                {{ counter.current_ticket?.code ?? '–' }}
              </p>
            </div>
          </div>
        </section>
      </div>

      <!-- Bawah: antrean menunggu dan riwayat -->
      <div class="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
        <section class="grid grid-cols-2 gap-3 sm:grid-cols-3">
          <div v-for="service in snapshot.services" :key="service.id" class="rounded-2xl bg-slate-900 px-5 py-4">
            <p class="text-slate-400">
              <span class="font-bold text-white">{{ service.prefix }}</span> · {{ service.name }}
            </p>
            <p class="mt-1 text-4xl font-bold tabular-nums">
              {{ service.waiting_count }}
              <span class="text-base font-normal text-slate-400">menunggu</span>
            </p>
          </div>
        </section>

        <section class="rounded-2xl bg-slate-900 px-6 py-4">
          <p class="text-sm font-semibold uppercase tracking-widest text-slate-500">Panggilan sebelumnya</p>
          <ul class="mt-2 flex flex-col gap-1">
            <li v-for="call in history" :key="`${call.code}-${call.called_at}`" class="flex justify-between text-xl">
              <span class="font-bold tabular-nums">{{ call.code }}</span>
              <span class="text-slate-400">{{ call.counter }}</span>
            </li>
            <li v-if="history.length === 0" class="text-slate-600">–</li>
          </ul>
        </section>
      </div>

      <footer class="flex items-center gap-2 text-sm text-slate-500">
        <span class="h-2.5 w-2.5 rounded-full" :class="live ? 'bg-emerald-500' : 'bg-slate-600'" />
        {{ live ? 'Live' : 'Menyambungkan...' }}
      </footer>
    </div>

    <!-- Tombol mulai: diperlukan agar browser mengizinkan suara -->
    <div v-if="snapshot && !started" class="fixed inset-0 grid place-items-center bg-slate-950/85 backdrop-blur-sm">
      <div class="text-center">
        <p class="mb-6 text-xl text-slate-300">Layar display {{ location.name }}</p>
        <button
          type="button"
          class="rounded-2xl bg-brand-500 px-10 py-5 text-2xl font-bold text-white shadow-lg hover:bg-brand-600"
          @click="start"
        >
          Mulai tampilan
        </button>
        <p class="mt-4 text-sm text-slate-500">Mengaktifkan suara panggilan dan layar penuh.</p>
      </div>
    </div>
  </div>
</template>