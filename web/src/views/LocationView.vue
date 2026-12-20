<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import LocationStatusBadge from '@/components/LocationStatusBadge.vue'
import TextField from '@/components/ui/TextField.vue'
import { api, errorMessage, fieldErrors } from '@/lib/api'
import { guestId, rememberGuestName, savedGuestName } from '@/lib/guest'
import { CATEGORY_LABELS, DAY_NAMES, shortTime, todayIso } from '@/lib/labels'
import { useAuthStore } from '@/stores/auth'

const props = defineProps({
  slug: { type: String, required: true },
})

const auth = useAuthStore()
const router = useRouter()

const location = ref(null)
const loading = ref(true)
const notFound = ref(false)
const loadError = ref('')

const serviceId = ref(null)
const guestName = ref(savedGuestName())
const guestPhone = ref('')
const submitting = ref(false)
const errors = ref({})
const message = ref('')
const activeTicket = ref(null)

const today = todayIso()
const isGuest = computed(() => !auth.isLoggedIn)
const blockedRole = computed(() => auth.isLoggedIn && auth.role !== 'customer')
const canTake = computed(() => Boolean(location.value)
  && !location.value.is_paused
  && location.value.is_open_now
  && !blockedRole.value
  && location.value.services.length > 0)

async function load() {
  try {
    const { data } = await api.get(`/locations/${props.slug}`)
    location.value = data.data
    serviceId.value = location.value.services[0]?.id ?? null
  } catch (e) {
    if (e?.response?.status === 404) {
      notFound.value = true
    } else {
      loadError.value = errorMessage(e, 'Data tempat gagal dimuat.')
    }
  } finally {
    loading.value = false
  }
}

async function takeTicket() {
  submitting.value = true
  errors.value = {}
  message.value = ''
  activeTicket.value = null

  const body = { service_id: serviceId.value, source: 'web' }
  const headers = {}

  if (isGuest.value) {
    body.guest_name = guestName.value
    body.guest_phone = guestPhone.value.trim() || undefined
    headers['X-Guest-Id'] = guestId()
  }

  try {
    const { data } = await api.post(`/locations/${props.slug}/tickets`, body, { headers })

    if (isGuest.value) {
      rememberGuestName(guestName.value.trim())
    }

    router.push({ name: 'ticket', params: { token: data.data.public_token } })
  } catch (e) {
    const response = e?.response?.data ?? {}

    errors.value = fieldErrors(e)
    message.value = errors.value.guest_id ?? (Object.keys(errors.value).length ? '' : errorMessage(e))
    activeTicket.value = response.ticket ?? response.data?.ticket ?? null
  } finally {
    submitting.value = false
  }
}

onMounted(load)
</script>

<template>
  <main class="mx-auto max-w-6xl px-4 py-10">
    <RouterLink to="/" class="text-sm font-medium text-brand-600 hover:underline">&larr; Semua tempat</RouterLink>

    <div v-if="loading" class="mt-6 h-64 animate-pulse rounded-xl bg-slate-200" />

    <div v-else-if="notFound" class="mt-10 text-center">
      <h1 class="text-xl font-semibold text-slate-900">Tempat tidak ditemukan</h1>
      <p class="mt-1 text-slate-500">Tautan mungkin salah atau tempat sudah dihapus.</p>
    </div>

    <p v-else-if="loadError" class="mt-6 rounded-lg bg-red-50 px-4 py-3 text-red-700">{{ loadError }}</p>

    <div v-else class="mt-6 grid gap-8 lg:grid-cols-[1fr_380px]">
      <section class="flex flex-col gap-6">
        <div>
          <div class="flex flex-wrap items-center gap-3">
            <span class="text-xs font-medium uppercase tracking-wide text-slate-400">
              {{ CATEGORY_LABELS[location.category] ?? location.category }}
            </span>
            <LocationStatusBadge :location="location" />
          </div>
          <h1 class="mt-2 text-3xl font-bold text-slate-900">{{ location.name }}</h1>
          <p class="mt-1 text-slate-500">{{ location.address }}, {{ location.city }}</p>
          <RouterLink
            :to="{ name: 'display', params: { slug: location.slug } }"
            target="_blank"
            class="mt-2 inline-block text-sm font-medium text-brand-600 hover:underline"
          >
            Buka layar display ↗
          </RouterLink>
          <p v-if="location.is_paused && location.pause_reason" class="mt-3 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Antrean dijeda: {{ location.pause_reason }}
          </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
          <h2 class="font-semibold text-slate-900">Layanan</h2>
          <ul class="mt-3 divide-y divide-slate-100">
            <li v-for="service in location.services" :key="service.id" class="flex items-center gap-3 py-2.5">
              <span class="grid h-8 w-8 place-items-center rounded-lg bg-brand-50 font-bold text-brand-700">{{ service.prefix }}</span>
              <span class="flex-1 text-slate-800">{{ service.name }}</span>
              <span class="text-sm text-slate-400">± {{ service.default_service_minutes }} menit/orang</span>
            </li>
          </ul>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
          <h2 class="font-semibold text-slate-900">Jam buka</h2>
          <ul class="mt-3 text-sm">
            <li
              v-for="hour in location.hours"
              :key="hour.day_of_week"
              class="flex justify-between rounded-lg px-3 py-1.5"
              :class="hour.day_of_week === today ? 'bg-brand-50 font-semibold text-brand-700' : 'text-slate-600'"
            >
              <span>{{ DAY_NAMES[hour.day_of_week] }}</span>
              <span v-if="hour.is_closed">Tutup</span>
              <span v-else>{{ shortTime(hour.open_time) }} – {{ shortTime(hour.close_time) }}</span>
            </li>
          </ul>
        </div>
      </section>

      <aside class="h-fit rounded-xl border border-slate-200 bg-white p-6 shadow-sm lg:sticky lg:top-6">
        <h2 class="text-lg font-semibold text-slate-900">Ambil nomor antrean</h2>

        <p v-if="blockedRole" class="mt-4 rounded-lg bg-slate-100 px-4 py-3 text-sm text-slate-600">
          Akun pemilik dan petugas tidak bisa mengambil nomor. Masuk sebagai pelanggan atau keluar untuk mengambil sebagai tamu.
        </p>
        <p v-else-if="location.is_paused" class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800">
          Tempat ini sedang menjeda antrean.
        </p>
        <p v-else-if="!location.is_open_now" class="mt-4 rounded-lg bg-slate-100 px-4 py-3 text-sm text-slate-600">
          Tempat ini sedang tutup. Lihat jam buka di samping.
        </p>

        <form v-else class="mt-4 flex flex-col gap-4" @submit.prevent="takeTicket">
          <p v-if="message" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ message }}
            <RouterLink
              v-if="activeTicket"
              :to="{ name: 'ticket', params: { token: activeTicket.public_token } }"
              class="mt-1 block font-semibold underline"
            >
              Lihat tiket {{ activeTicket.code }}
            </RouterLink>
          </p>

          <fieldset>
            <legend class="mb-2 text-sm font-medium text-slate-700">Pilih layanan</legend>
            <div class="flex flex-col gap-2">
              <label
                v-for="service in location.services"
                :key="service.id"
                class="flex cursor-pointer items-center gap-3 rounded-lg border p-3 transition"
                :class="serviceId === service.id
                  ? 'border-brand-500 bg-brand-50 ring-2 ring-brand-100'
                  : 'border-slate-300 hover:border-slate-400'"
              >
                <input v-model="serviceId" type="radio" :value="service.id" class="sr-only" />
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-white font-bold text-brand-700 ring-1 ring-slate-200">
                  {{ service.prefix }}
                </span>
                <span class="font-medium text-slate-800">{{ service.name }}</span>
              </label>
            </div>
            <p v-if="errors.service_id" class="mt-1 text-sm text-red-600">{{ errors.service_id }}</p>
          </fieldset>

          <template v-if="isGuest">
            <p class="rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">
              Kamu mengambil nomor sebagai <span class="font-semibold">tamu</span>, tanpa perlu akun. Cukup isi nama.
            </p>
            <TextField v-model="guestName" label="Nama kamu" autocomplete="name" :error="errors.guest_name" />
            <TextField
              v-model="guestPhone"
              label="Nomor HP (opsional)"
              type="tel"
              autocomplete="tel"
              placeholder="08xxxxxxxxxx"
              :error="errors.guest_phone"
            />
            <p class="text-xs text-slate-400">
              Punya akun?
              <RouterLink :to="{ name: 'login', query: { redirect: `/l/${location.slug}` } }" class="font-medium text-brand-600 hover:underline">
                Masuk
              </RouterLink>
              supaya riwayat tiketmu tersimpan.
            </p>
          </template>
          <p v-else class="rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">
            Nomor akan diambil atas nama <span class="font-semibold">{{ auth.user.name }}</span>.
          </p>

          <button
            type="submit"
            :disabled="!canTake || submitting"
            class="rounded-lg bg-brand-600 py-3 font-semibold text-white transition hover:bg-brand-700 disabled:opacity-60"
          >
            {{ submitting ? 'Mengambil nomor...' : 'Ambil nomor' }}
          </button>
        </form>
      </aside>
    </div>
  </main>
</template>