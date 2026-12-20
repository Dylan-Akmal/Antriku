<script setup>
import { inject, ref, watch } from 'vue'
import { api, errorMessage, fieldErrors } from '@/lib/api'
import { DAY_NAMES } from '@/lib/labels'

const { location, update } = inject('ownerLocation')

const rows = ref([])
const errors = ref({})
const saving = ref(false)
const message = ref('')
const error = ref('')

/** Ubah data jam dari backend menjadi baris yang bisa diedit (Senin sampai Minggu). */
function fromHours(hours = []) {
  rows.value = [1, 2, 3, 4, 5, 6, 7].map((day) => {
    const hour = hours.find((item) => item.day_of_week === day)

    return {
      day_of_week: day,
      is_open: hour ? !hour.is_closed : day !== 7,
      open_time: hour?.open_time ?? '08:00',
      close_time: hour?.close_time ?? '17:00',
    }
  })
}

watch(() => location.value.hours, fromHours, { immediate: true })

function copyMonday() {
  const [monday] = rows.value

  rows.value = rows.value.map((row) => (row.day_of_week >= 2 && row.day_of_week <= 6
    ? { ...row, is_open: monday.is_open, open_time: monday.open_time, close_time: monday.close_time }
    : row))
}

function resetDefaults() {
  rows.value = rows.value.map((row) => ({
    ...row,
    is_open: row.day_of_week !== 7,
    open_time: '08:00',
    close_time: '17:00',
  }))
}

function rowError(index) {
  return errors.value[`hours.${index}.open_time`]
    ?? errors.value[`hours.${index}.close_time`]
    ?? errors.value[`hours.${index}.is_closed`]
    ?? ''
}

async function save() {
  saving.value = true
  errors.value = {}
  message.value = ''
  error.value = ''

  const payload = {
    hours: rows.value.map((row) => ({
      day_of_week: row.day_of_week,
      is_closed: !row.is_open,
      open_time: row.is_open ? row.open_time : null,
      close_time: row.is_open ? row.close_time : null,
    })),
  }

  try {
    const { data } = await api.put(`/owner/locations/${location.value.id}/hours`, payload)
    update(data.data)
    message.value = 'Jam buka disimpan.'
  } catch (e) {
    errors.value = fieldErrors(e)
    error.value = Object.keys(errors.value).length
      ? 'Periksa lagi baris yang ditandai merah.'
      : errorMessage(e)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <section class="max-w-2xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2 class="text-lg font-semibold text-slate-900">Jam buka</h2>
      <div class="flex gap-3 text-sm">
        <button type="button" class="font-medium text-brand-600 hover:underline" @click="copyMonday">
          Samakan Selasa–Sabtu dengan Senin
        </button>
        <button type="button" class="font-medium text-slate-500 hover:underline" @click="resetDefaults">
          Kembalikan ke bawaan
        </button>
      </div>
    </div>
    <p class="mt-1 text-sm text-slate-500">
      Pelanggan hanya bisa mengambil nomor di dalam jam buka. Jam tutup tidak termasuk.
    </p>

    <p v-if="message" class="mt-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ message }}</p>
    <p v-if="error" class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>

    <ul class="mt-4 divide-y divide-slate-100">
      <li v-for="(row, index) in rows" :key="row.day_of_week" class="py-3">
        <div class="flex flex-wrap items-center gap-4">
          <span class="w-20 font-medium text-slate-800">{{ DAY_NAMES[row.day_of_week] }}</span>

          <label class="flex cursor-pointer items-center gap-2 text-sm">
            <input v-model="row.is_open" type="checkbox" class="peer sr-only" />
            <span
              class="relative h-6 w-11 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:transition peer-checked:bg-emerald-500 peer-checked:after:translate-x-5"
            />
            <span class="w-12" :class="row.is_open ? 'text-emerald-700' : 'text-slate-500'">
              {{ row.is_open ? 'Buka' : 'Tutup' }}
            </span>
          </label>

          <div v-if="row.is_open" class="flex items-center gap-2">
            <input
              v-model="row.open_time"
              type="time"
              class="rounded-lg border px-2 py-1.5 outline-none focus:ring-4 focus:ring-brand-100"
              :class="errors[`hours.${index}.open_time`] ? 'border-red-400' : 'border-slate-300'"
            />
            <span class="text-slate-400">–</span>
            <input
              v-model="row.close_time"
              type="time"
              class="rounded-lg border px-2 py-1.5 outline-none focus:ring-4 focus:ring-brand-100"
              :class="errors[`hours.${index}.close_time`] ? 'border-red-400' : 'border-slate-300'"
            />
          </div>
        </div>
        <p v-if="rowError(index)" class="mt-1 text-sm text-red-600 sm:pl-24">{{ rowError(index) }}</p>
      </li>
    </ul>

    <button
      type="button"
      :disabled="saving"
      class="mt-4 rounded-lg bg-brand-600 px-5 py-2.5 font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
      @click="save"
    >
      {{ saving ? 'Menyimpan...' : 'Simpan jam buka' }}
    </button>
  </section>
</template>