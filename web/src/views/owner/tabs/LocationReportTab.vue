<script setup>
import { BarElement, CategoryScale, Chart, Legend, LinearScale, Tooltip } from 'chart.js'
import { computed, inject, onMounted, ref } from 'vue'
import { Bar } from 'vue-chartjs'
import { api, errorMessage, fieldErrors } from '@/lib/api'

Chart.register(BarElement, CategoryScale, LinearScale, Tooltip, Legend)

const { location } = inject('ownerLocation')

// ---------- Tanggal ----------
function isoDate(date) {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')

  return `${year}-${month}-${day}`
}

function daysAgo(days) {
  const date = new Date()
  date.setDate(date.getDate() - days)

  return isoDate(date)
}

function shortDate(value) {
  return new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' })
}

function longDate(value) {
  return new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
}

function number(value, suffix = '') {
  if (value === null || value === undefined) return '–'

  return `${Number(value).toLocaleString('id-ID', { maximumFractionDigits: 1 })}${suffix}`
}

function hourLabel(hour) {
  return `${String(hour).padStart(2, '0')}.00`
}

// ---------- Data ----------
const presets = [
  { label: '7 hari', days: 7 },
  { label: '30 hari', days: 30 },
  { label: '90 hari', days: 90 },
]

const from = ref(daysAgo(6))
const to = ref(isoDate(new Date()))
const activePreset = ref(7)

const report = ref(null)
const loading = ref(true)
const error = ref('')
const errors = ref({})

async function load() {
  loading.value = true
  error.value = ''
  errors.value = {}

  try {
    const { data } = await api.get(`/owner/locations/${location.value.id}/report`, {
      params: { from: from.value, to: to.value },
    })
    report.value = data
  } catch (e) {
    errors.value = fieldErrors(e)
    error.value = errors.value.from ?? errors.value.to ?? errorMessage(e, 'Laporan gagal dimuat.')
  } finally {
    loading.value = false
  }
}

function applyPreset(preset) {
  activePreset.value = preset.days
  from.value = daysAgo(preset.days - 1)
  to.value = isoDate(new Date())
  load()
}

function applyCustom() {
  activePreset.value = null
  load()
}

const summary = computed(() => report.value?.summary ?? null)
const isEmpty = computed(() => (summary.value?.total ?? 0) === 0)

const peakLabel = computed(() => {
  const hour = report.value?.peak_hour

  return hour === null || hour === undefined ? '–' : `${hourLabel(hour)}–${hourLabel(hour + 1)}`
})

const cards = computed(() => {
  const s = summary.value
  if (!s) return []

  return [
    { label: 'Total tiket', value: number(s.total), note: `${number(s.done)} selesai` },
    { label: 'Tidak hadir', value: number(s.no_show_rate, '%'), note: `${number(s.no_show)} tiket` },
    { label: 'Rata-rata tunggu', value: number(s.avg_wait_minutes, ' mnt'), note: 'ambil nomor sampai dipanggil' },
    { label: 'Rata-rata layanan', value: number(s.avg_service_minutes, ' mnt'), note: 'mulai sampai selesai' },
    { label: 'Rating', value: s.rating_avg ? `${number(s.rating_avg)} ★` : '–', note: `${number(s.rating_count)} ulasan` },
    { label: 'Jam tersibuk', value: peakLabel.value, note: 'berdasarkan jam ambil nomor' },
  ]
})

// ---------- Grafik ----------
const COLORS = {
  brand: '#2563eb',
  brandLight: '#bfdbfe',
  amber: '#f59e0b',
  slate: '#cbd5e1',
}

const dailyChart = computed(() => {
  const daily = report.value?.daily ?? []

  return {
    labels: daily.map((day) => shortDate(day.date)),
    datasets: [
      { label: 'Selesai', data: daily.map((day) => day.done), backgroundColor: COLORS.brand, borderRadius: 4 },
      { label: 'Tidak hadir', data: daily.map((day) => day.no_show), backgroundColor: COLORS.amber, borderRadius: 4 },
      {
        label: 'Lainnya',
        data: daily.map((day) => Math.max(day.total - day.done - day.no_show, 0)),
        backgroundColor: COLORS.slate,
        borderRadius: 4,
      },
    ],
  }
})

const dailyOptions = {
  responsive: true,
  maintainAspectRatio: false,
  scales: {
    x: { stacked: true, grid: { display: false } },
    y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } },
  },
  plugins: {
    legend: { position: 'bottom' },
    tooltip: { mode: 'index', intersect: false },
  },
}

const hoursChart = computed(() => {
  const hours = report.value?.busiest_hours ?? []
  const peak = report.value?.peak_hour

  return {
    labels: hours.map((item) => hourLabel(item.hour)),
    datasets: [
      {
        label: 'Tiket',
        data: hours.map((item) => item.total),
        backgroundColor: hours.map((item) => (item.hour === peak ? COLORS.brand : COLORS.brandLight)),
        borderRadius: 4,
      },
    ],
  }
})

const hoursOptions = {
  responsive: true,
  maintainAspectRatio: false,
  scales: {
    x: { grid: { display: false } },
    y: { beginAtZero: true, ticks: { precision: 0 } },
  },
  plugins: { legend: { display: false } },
}

onMounted(load)
</script>

<template>
  <div class="flex flex-col gap-6">
    <!-- Filter -->
    <section class="flex flex-wrap items-end gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
      <div class="flex gap-2">
        <button
          v-for="preset in presets"
          :key="preset.days"
          type="button"
          class="rounded-full px-3 py-1.5 text-sm font-medium transition"
          :class="activePreset === preset.days
            ? 'bg-brand-600 text-white'
            : 'bg-white text-slate-600 ring-1 ring-slate-300 hover:bg-slate-50'"
          @click="applyPreset(preset)"
        >
          {{ preset.label }}
        </button>
      </div>

      <div class="flex flex-wrap items-end gap-2">
        <label class="text-sm text-slate-600">
          Dari
          <input
            v-model="from"
            type="date"
            class="mt-1 block rounded-lg border px-2 py-1.5"
            :class="errors.from ? 'border-red-400' : 'border-slate-300'"
          />
        </label>
        <label class="text-sm text-slate-600">
          Sampai
          <input
            v-model="to"
            type="date"
            class="mt-1 block rounded-lg border px-2 py-1.5"
            :class="errors.to ? 'border-red-400' : 'border-slate-300'"
          />
        </label>
        <button
          type="button"
          class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
          @click="applyCustom"
        >
          Terapkan
        </button>
      </div>

      <p v-if="report" class="ml-auto text-sm text-slate-500">
        {{ longDate(report.period.from) }} – {{ longDate(report.period.to) }}
      </p>
    </section>

    <p v-if="error" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>

    <div v-if="loading && !report" class="grid gap-4 sm:grid-cols-3">
      <div v-for="n in 6" :key="n" class="h-24 animate-pulse rounded-xl bg-slate-200" />
    </div>

    <template v-else-if="report">
      <!-- Ringkasan -->
      <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" :class="loading ? 'opacity-60' : ''">
        <div v-for="card in cards" :key="card.label" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
          <p class="text-sm text-slate-500">{{ card.label }}</p>
          <p class="mt-1 text-3xl font-bold text-slate-900">{{ card.value }}</p>
          <p class="mt-1 text-xs text-slate-400">{{ card.note }}</p>
        </div>
      </section>

      <p v-if="isEmpty" class="rounded-xl border border-dashed border-slate-300 p-10 text-center text-slate-500">
        Belum ada antrean pada rentang tanggal ini.
      </p>

      <template v-else>
        <!-- Grafik -->
        <section class="grid gap-6 lg:grid-cols-2">
          <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-slate-900">Tiket per hari</h3>
            <div class="mt-4 h-64">
              <Bar :data="dailyChart" :options="dailyOptions" />
            </div>
          </div>
          <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-slate-900">Jam tersibuk</h3>
            <div class="mt-4 h-64">
              <Bar :data="hoursChart" :options="hoursOptions" />
            </div>
          </div>
        </section>

        <!-- Per layanan -->
        <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
          <h3 class="px-5 pt-5 font-semibold text-slate-900">Per layanan</h3>
          <table class="mt-3 w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500">
              <tr>
                <th class="px-5 py-2 font-medium">Layanan</th>
                <th class="px-3 py-2 text-right font-medium">Total</th>
                <th class="px-3 py-2 text-right font-medium">Selesai</th>
                <th class="px-3 py-2 text-right font-medium">Tidak hadir</th>
                <th class="px-3 py-2 text-right font-medium">Tunggu</th>
                <th class="px-3 py-2 text-right font-medium">Layanan</th>
                <th class="px-5 py-2 text-right font-medium">Rating</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="row in report.by_service" :key="row.service_id">
                <td class="px-5 py-2.5">
                  <span class="mr-2 font-bold text-brand-700">{{ row.prefix }}</span>{{ row.name }}
                </td>
                <td class="px-3 py-2.5 text-right">{{ number(row.total) }}</td>
                <td class="px-3 py-2.5 text-right">{{ number(row.done) }}</td>
                <td class="px-3 py-2.5 text-right">{{ number(row.no_show) }}</td>
                <td class="px-3 py-2.5 text-right">{{ number(row.avg_wait_minutes, ' mnt') }}</td>
                <td class="px-3 py-2.5 text-right">{{ number(row.avg_service_minutes, ' mnt') }}</td>
                <td class="px-5 py-2.5 text-right">{{ row.rating_avg ? `${number(row.rating_avg)} ★` : '–' }}</td>
              </tr>
            </tbody>
          </table>
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
          <!-- Per loket -->
          <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <h3 class="px-5 pt-5 font-semibold text-slate-900">Per {{ location.unit_label.toLowerCase() }}</h3>
            <table class="mt-3 w-full text-sm">
              <thead class="bg-slate-50 text-left text-slate-500">
                <tr>
                  <th class="px-5 py-2 font-medium">{{ location.unit_label }}</th>
                  <th class="px-3 py-2 text-right font-medium">Dilayani</th>
                  <th class="px-3 py-2 text-right font-medium">Tidak hadir</th>
                  <th class="px-5 py-2 text-right font-medium">Rata-rata</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr v-for="row in report.by_counter" :key="row.counter_id">
                  <td class="px-5 py-2.5">{{ row.name }}</td>
                  <td class="px-3 py-2.5 text-right">{{ number(row.served) }}</td>
                  <td class="px-3 py-2.5 text-right">{{ number(row.no_show) }}</td>
                  <td class="px-5 py-2.5 text-right">{{ number(row.avg_service_minutes, ' mnt') }}</td>
                </tr>
              </tbody>
            </table>
          </section>

          <!-- Ulasan -->
          <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-slate-900">Ulasan terbaru</h3>
            <p v-if="report.recent_reviews.length === 0" class="mt-3 text-sm text-slate-500">Belum ada ulasan.</p>
            <ul v-else class="mt-3 divide-y divide-slate-100">
              <li v-for="review in report.recent_reviews" :key="`${review.code}-${review.rated_at}`" class="py-2.5">
                <div class="flex items-center justify-between gap-2">
                  <span class="text-amber-400">
                    <span v-for="star in 5" :key="star" :class="star <= review.rating ? '' : 'text-slate-200'">★</span>
                  </span>
                  <span class="text-xs text-slate-400">{{ review.code }} · {{ longDate(review.rated_at) }}</span>
                </div>
                <p v-if="review.comment" class="mt-1 text-sm text-slate-700">{{ review.comment }}</p>
              </li>
            </ul>
          </section>
        </div>
      </template>
    </template>
  </div>
</template>