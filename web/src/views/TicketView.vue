<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { api, errorMessage, fieldErrors } from '@/lib/api'
import { useEcho } from '@/lib/echo'
import { TICKET_STATUS_LABELS } from '@/lib/labels'
import { playChime } from '@/lib/sound'

const props = defineProps({
  token: { type: String, required: true },
})

const ACTIVE_STATUSES = ['waiting', 'called', 'serving']

const STATUS_STYLES = {
  waiting: 'bg-brand-50 text-brand-700',
  called: 'bg-amber-100 text-amber-800',
  serving: 'bg-emerald-100 text-emerald-700',
  done: 'bg-slate-100 text-slate-700',
  no_show: 'bg-red-50 text-red-700',
  cancelled: 'bg-red-50 text-red-700',
  expired: 'bg-red-50 text-red-700',
}

const ticket = ref(null)
const queue = ref(null)
const loading = ref(true)
const error = ref('')
const live = ref(false)

const confirmCancel = ref(false)
const cancelling = ref(false)
const actionError = ref('')

const rating = ref(0)
const hoverRating = ref(0)
const comment = ref('')
const ratingErrors = ref({})
const ratingSending = ref(false)

const isActive = computed(() => Boolean(ticket.value) && ACTIVE_STATUSES.includes(ticket.value.status))
const canCancel = computed(() => ['waiting', 'called'].includes(ticket.value?.status))
const canRate = computed(() => ticket.value?.status === 'done' && !ticket.value.rated_at)
const counterLabel = computed(() => {
  const unit = ticket.value?.location?.unit_label ?? 'Loket'
  const name = ticket.value?.counter?.name

  return name ?? unit
})
const estimatedTime = computed(() => {
  if (!queue.value?.estimated_call_at) return ''

  return new Date(queue.value.estimated_call_at).toLocaleTimeString('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
  })
})

async function load({ silent = false } = {}) {
  if (!silent) loading.value = true

  try {
    const { data } = await api.get(`/tickets/${props.token}`)
    ticket.value = data.data
    queue.value = data.queue
    error.value = ''
  } catch (e) {
    if (!silent) {
      error.value = e?.response?.status === 404 ? 'Tiket tidak ditemukan.' : errorMessage(e)
    }
  } finally {
    loading.value = false
  }
}

// Beberapa event bisa datang hampir bersamaan; cukup muat ulang sekali.
let reloadTimer = null
function scheduleReload() {
  clearTimeout(reloadTimer)
  reloadTimer = setTimeout(() => load({ silent: true }), 300)
}

// ---------- Realtime ----------
let echo = null
let locationChannelName = null

function onStateChange({ current }) {
  live.value = current === 'connected'
}

function subscribe() {
  echo = useEcho()
  echo.channel(`tickets.${props.token}`).listen('.ticket.status', scheduleReload)

  const connection = echo.connector.pusher.connection
  live.value = connection.state === 'connected'
  connection.bind('state_change', onStateChange)
}

watch(
  () => ticket.value?.location?.id,
  (locationId) => {
    if (!echo || !locationId || locationChannelName === `locations.${locationId}`) return

    locationChannelName = `locations.${locationId}`
    echo.channel(locationChannelName).listen('.queue.updated', () => {
      if (ticket.value?.status === 'waiting') scheduleReload()
    })
  },
)

// Bunyi saat baru dipanggil atau dipanggil ulang (bukan saat halaman pertama dibuka).
watch(
  () => [ticket.value?.status, ticket.value?.call_count],
  ([status, count], [previousStatus, previousCount]) => {
    if (status !== 'called' || previousStatus === undefined) return

    if (previousStatus !== 'called' || count > previousCount) {
      playChime()
      navigator.vibrate?.([300, 150, 300])
    }
  },
)

watch(ticket, (value) => {
  if (!value) return

  document.title = value.status === 'called'
    ? `🔔 ${value.code} dipanggil · Antriku`
    : `${value.code} · Antriku`
})

// Cadangan bila koneksi realtime terputus.
let pollTimer = null

onMounted(async () => {
  subscribe()
  await load()

  pollTimer = setInterval(() => {
    if (isActive.value) load({ silent: true })
  }, 30000)
})

onBeforeUnmount(() => {
  clearInterval(pollTimer)
  clearTimeout(reloadTimer)
  document.title = 'Antriku'

  if (echo) {
    echo.connector.pusher.connection.unbind('state_change', onStateChange)
    echo.leave(`tickets.${props.token}`)
    if (locationChannelName) echo.leave(locationChannelName)
  }
})

// ---------- Aksi ----------
async function cancel() {
  cancelling.value = true
  actionError.value = ''

  try {
    const { data } = await api.post(`/tickets/${props.token}/cancel`)
    ticket.value = data.data
    confirmCancel.value = false
  } catch (e) {
    actionError.value = errorMessage(e)
  } finally {
    cancelling.value = false
  }
}

async function sendRating() {
  ratingErrors.value = {}
  actionError.value = ''

  if (!rating.value) {
    ratingErrors.value = { rating: 'Pilih nilai 1 sampai 5 bintang.' }
    return
  }

  ratingSending.value = true

  try {
    const { data } = await api.post(`/tickets/${props.token}/rating`, {
      rating: rating.value,
      comment: comment.value.trim() || undefined,
    })
    ticket.value = data.data
  } catch (e) {
    ratingErrors.value = fieldErrors(e)
    if (!Object.keys(ratingErrors.value).length) actionError.value = errorMessage(e)
  } finally {
    ratingSending.value = false
  }
}
</script>

<template>
  <main class="mx-auto max-w-md px-4 py-10">
    <div v-if="loading" class="h-96 animate-pulse rounded-2xl bg-slate-200" />

    <div v-else-if="error" class="rounded-2xl border border-slate-200 bg-white p-8 text-center">
      <p class="font-semibold text-slate-900">{{ error }}</p>
      <RouterLink to="/" class="mt-3 inline-block text-sm font-medium text-brand-600 hover:underline">
        Kembali ke daftar tempat
      </RouterLink>
    </div>

    <div v-else class="flex flex-col gap-4">
      <section class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
        <RouterLink
          :to="{ name: 'location', params: { slug: ticket.location.slug } }"
          class="text-sm font-medium text-brand-600 hover:underline"
        >
          {{ ticket.location.name }}
        </RouterLink>
        <p class="mt-1 text-sm text-slate-500">{{ ticket.service.name }}</p>

        <p class="mt-6 text-sm font-medium uppercase tracking-widest text-slate-400">Nomor antrean</p>
        <p class="text-7xl font-bold tracking-tight text-brand-700">{{ ticket.code }}</p>

        <span
          class="mt-4 inline-block rounded-full px-3 py-1 text-sm font-semibold"
          :class="STATUS_STYLES[ticket.status] ?? 'bg-slate-100 text-slate-700'"
        >
          {{ TICKET_STATUS_LABELS[ticket.status] ?? ticket.status }}
        </span>

        <!-- Dipanggil -->
        <div
          v-if="ticket.status === 'called'"
          class="mt-6 animate-pulse rounded-xl border-2 border-amber-300 bg-amber-50 p-5"
        >
          <p class="text-lg font-bold text-amber-900">Nomor kamu dipanggil!</p>
          <p class="mt-1 text-amber-800">
            Silakan menuju <span class="font-bold">{{ counterLabel }}</span>.
          </p>
          <p v-if="ticket.call_count > 1" class="mt-1 text-xs text-amber-700">
            Panggilan ke-{{ ticket.call_count }}
          </p>
        </div>

        <!-- Sedang dilayani -->
        <p v-else-if="ticket.status === 'serving'" class="mt-6 rounded-xl bg-emerald-50 p-4 text-emerald-800">
          Kamu sedang dilayani di <span class="font-semibold">{{ counterLabel }}</span>.
        </p>

        <!-- Menunggu -->
        <div v-else-if="ticket.status === 'waiting' && queue" class="mt-6 flex flex-col gap-3">
          <div class="grid grid-cols-2 gap-3">
            <div class="rounded-xl bg-slate-50 p-4">
              <p class="text-3xl font-bold text-slate-900">{{ queue.people_ahead }}</p>
              <p class="text-xs text-slate-500">orang di depanmu</p>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
              <p class="text-3xl font-bold text-slate-900">± {{ queue.eta_minutes }}</p>
              <p class="text-xs text-slate-500">menit lagi<span v-if="estimatedTime"> (sekitar {{ estimatedTime }})</span></p>
            </div>
          </div>

          <p v-if="queue.open_counters === 0" class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
            Belum ada {{ ticket.location.unit_label.toLowerCase() }} yang buka, jadi perkiraan waktu bisa berubah.
          </p>

          <div v-if="queue.now_serving?.length" class="rounded-xl border border-slate-100 p-3 text-left text-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Sedang dipanggil</p>
            <p v-for="item in queue.now_serving" :key="item.code" class="mt-1 text-slate-700">
              <span class="font-semibold">{{ item.code }}</span> di {{ item.counter }}
            </p>
          </div>
        </div>

        <!-- Selesai / tidak aktif -->
        <p v-else-if="ticket.status === 'done'" class="mt-6 text-slate-600">
          Terima kasih sudah datang. Semoga layanannya menyenangkan.
        </p>
        <div v-else class="mt-6 text-slate-600">
          <p v-if="ticket.status === 'cancelled'">Tiket ini sudah dibatalkan.</p>
          <p v-else-if="ticket.status === 'no_show'">Nomor ini sudah dipanggil tetapi pemegangnya tidak hadir.</p>
          <p v-else>Tiket ini sudah kedaluwarsa.</p>
          <RouterLink
            :to="{ name: 'location', params: { slug: ticket.location.slug } }"
            class="mt-3 inline-block rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"
          >
            Ambil nomor baru
          </RouterLink>
        </div>

        <p v-if="actionError" class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ actionError }}</p>
      </section>

      <!-- Nilai layanan -->
      <section v-if="canRate" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="font-semibold text-slate-900">Bagaimana layanannya?</h2>
        <div class="mt-3 flex gap-1" @mouseleave="hoverRating = 0">
          <button
            v-for="star in 5"
            :key="star"
            type="button"
            class="text-4xl leading-none transition"
            :class="star <= (hoverRating || rating) ? 'text-amber-400' : 'text-slate-200'"
            :aria-label="`${star} bintang`"
            @mouseenter="hoverRating = star"
            @click="rating = star"
          >
            ★
          </button>
        </div>
        <p v-if="ratingErrors.rating" class="mt-1 text-sm text-red-600">{{ ratingErrors.rating }}</p>

        <textarea
          v-model="comment"
          rows="3"
          maxlength="500"
          placeholder="Komentar (opsional)"
          class="mt-3 w-full rounded-lg border border-slate-300 px-3 py-2 outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-100"
        />
        <p v-if="ratingErrors.comment" class="mt-1 text-sm text-red-600">{{ ratingErrors.comment }}</p>

        <button
          type="button"
          :disabled="ratingSending"
          class="mt-3 w-full rounded-lg bg-brand-600 py-2.5 font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
          @click="sendRating"
        >
          {{ ratingSending ? 'Mengirim...' : 'Kirim nilai' }}
        </button>
      </section>

      <section v-else-if="ticket.rated_at" class="rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
        <p class="text-3xl text-amber-400">
          <span v-for="star in 5" :key="star" :class="star <= ticket.rating ? '' : 'text-slate-200'">★</span>
        </p>
        <p class="mt-1 text-sm text-slate-500">Terima kasih atas penilaianmu.</p>
        <p v-if="ticket.rating_comment" class="mt-2 text-sm italic text-slate-600">"{{ ticket.rating_comment }}"</p>
      </section>

      <!-- Kaki halaman -->
      <footer class="flex flex-wrap items-center justify-between gap-3 px-1 text-sm">
        <span class="flex items-center gap-2 text-slate-500">
          <span class="h-2.5 w-2.5 rounded-full" :class="live ? 'bg-emerald-500' : 'bg-slate-300'" />
          {{ live ? 'Live' : 'Menyambungkan...' }}
        </span>

        <div class="flex items-center gap-4">
          <button type="button" class="font-medium text-brand-600 hover:underline" @click="load({ silent: true })">
            Muat ulang
          </button>

          <template v-if="canCancel">
            <button
              v-if="!confirmCancel"
              type="button"
              class="font-medium text-red-600 hover:underline"
              @click="confirmCancel = true"
            >
              Batalkan
            </button>
            <span v-else class="flex items-center gap-2">
              <span class="text-slate-600">Yakin?</span>
              <button
                type="button"
                :disabled="cancelling"
                class="rounded-md bg-red-600 px-2 py-1 font-semibold text-white disabled:opacity-60"
                @click="cancel"
              >
                Ya, batalkan
              </button>
              <button type="button" class="text-slate-500 hover:underline" @click="confirmCancel = false">
                Tidak
              </button>
            </span>
          </template>
        </div>
      </footer>

      <p v-if="isActive" class="px-1 text-xs text-slate-400">
        Simpan tautan halaman ini. Tautan inilah tiketmu, dan halaman ini akan diperbarui sendiri.
      </p>
    </div>
  </main>
</template>