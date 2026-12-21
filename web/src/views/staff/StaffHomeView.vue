<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { api, errorMessage } from '../../lib/api'
import { useAuthStore } from '../../stores/auth'
import { counterStatus, holderId, holderName, isHeldBy, unitLabel } from '../../lib/counters'

const router = useRouter()
const auth = useAuthStore()

const locations = ref([])
const loading = ref(true)
const error = ref('')
const busyId = ref(null)

const myCounter = computed(() => {
  for (const location of locations.value) {
    const counter = location.counters?.find((item) => isHeldBy(item, auth.user))
    if (counter) return { ...counter, location }
  }
  return null
})

function isMine(counter) {
  return isHeldBy(counter, auth.user)
}

function holderText(counter) {
  if (isMine(counter)) return 'Dipegang Anda'
  if (holderId(counter) !== null) return `Dipegang ${holderName(counter) ?? 'petugas lain'}`
  return 'Belum ada petugas'
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/staff/locations')
    locations.value = data.data ?? []
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    loading.value = false
  }
}

function goToDesk(counter) {
  router.push({ name: 'staff-desk', params: { id: counter.id } })
}

async function openCounter(counter) {
  busyId.value = counter.id
  error.value = ''
  try {
    await api.post(`/staff/counters/${counter.id}/open`)
    goToDesk(counter)
  } catch (e) {
    error.value = errorMessage(e)
    await load()
  } finally {
    busyId.value = null
  }
}

onMounted(load)
</script>

<template>
  <main class="mx-auto max-w-5xl px-4 py-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-slate-900">Meja Petugas</h1>
      <p class="mt-1 text-sm text-slate-500">
        Pilih loket yang akan Anda pegang. Satu petugas hanya bisa memegang satu loket dalam satu waktu.
      </p>
    </div>

    <div
      v-if="myCounter"
      class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3"
    >
      <p class="text-sm text-slate-700">
        Anda sedang memegang <strong>{{ myCounter.name }}</strong> di {{ myCounter.location.name }}.
      </p>
      <button
        type="button"
        class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"
        @click="goToDesk(myCounter)"
      >
        Lanjut ke meja →
      </button>
    </div>

    <p v-if="error" class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>

    <p v-if="loading" class="text-sm text-slate-500">Memuat tempat…</p>

    <div
      v-else-if="!locations.length"
      class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500"
    >
      Anda belum ditugaskan di tempat mana pun. Minta pemilik menambahkan Anda di tab <strong>Petugas</strong>.
    </div>

    <section
      v-for="location in locations"
      :key="location.id"
      class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
    >
      <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-3">
          <h2 class="text-lg font-semibold text-slate-900">{{ location.name }}</h2>
          <RouterLink
            :to="{ name: 'staff-reservations', params: { id: location.id } }"
            class="text-sm text-brand-700 hover:underline"
          >
            Reservasi →
          </RouterLink>
        </div>
        <span
          v-if="location.is_paused"
          class="rounded-full bg-amber-100 px-3 py-1 text-xs font-medium text-amber-700"
        >
          Antrean dijeda{{ location.pause_reason ? `: ${location.pause_reason}` : '' }}
        </span>
      </div>

      <p v-if="!location.counters?.length" class="text-sm text-slate-500">
        Belum ada {{ unitLabel(location) }} di tempat ini.
      </p>

      <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <article
          v-for="counter in location.counters"
          :key="counter.id"
          class="flex flex-col rounded-xl border p-4"
          :class="isMine(counter) ? 'border-brand-400 ring-1 ring-brand-200' : 'border-slate-200'"
        >
          <div class="flex items-start justify-between gap-2">
            <h3 class="font-semibold text-slate-900">{{ counter.name }}</h3>
            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="counterStatus(counter).badge">
              {{ counterStatus(counter).label }}
            </span>
          </div>
          <p class="mt-1 text-xs text-slate-500">{{ holderText(counter) }}</p>
          <p v-if="counter.services?.length" class="mt-2 text-xs text-slate-500">
            Layanan: {{ counter.services.map((service) => service.name).join(', ') }}
          </p>

          <div class="mt-auto pt-4">
            <button
              v-if="isMine(counter)"
              type="button"
              class="w-full rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700"
              @click="goToDesk(counter)"
            >
              Masuk meja
            </button>
            <button
              v-else-if="holderId(counter) !== null"
              type="button"
              disabled
              class="w-full cursor-not-allowed rounded-lg bg-slate-100 px-3 py-2 text-sm text-slate-400"
            >
              Dipakai {{ holderName(counter) ?? 'petugas lain' }}
            </button>
            <button
              v-else-if="myCounter"
              type="button"
              disabled
              class="w-full cursor-not-allowed rounded-lg bg-slate-100 px-3 py-2 text-sm text-slate-400"
            >
              Tutup {{ myCounter.name }} dulu
            </button>
            <button
              v-else
              type="button"
              :disabled="busyId !== null"
              class="w-full rounded-lg border border-brand-600 px-3 py-2 text-sm font-semibold text-brand-700 hover:bg-brand-50 disabled:opacity-50"
              @click="openCounter(counter)"
            >
              {{ busyId === counter.id ? 'Membuka…' : `Buka ${unitLabel(location)}` }}
            </button>
          </div>
        </article>
      </div>
    </section>
  </main>
</template>