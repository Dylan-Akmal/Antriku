<script setup>
import { reactive, ref, watch } from 'vue'
import { api, errorMessage, fieldErrors } from '../../lib/api'

const props = defineProps({
  location: { type: Object, required: true },
  date: { type: String, required: true },
})

const emit = defineEmits(['created'])

const form = reactive({
  counter_id: '',
  reserved_date: props.date,
  start_time: '',
  end_time: '',
  customer_name: '',
  customer_phone: '',
  notes: '',
})

const errors = ref({})
const error = ref('')
const notice = ref('')
const saving = ref(false)

watch(
  () => props.date,
  (value) => {
    form.reserved_date = value
  },
)

watch(
  () => props.location.counters,
  (list) => {
    if (!list?.some((counter) => counter.id === Number(form.counter_id))) {
      form.counter_id = list?.[0]?.id ?? ''
    }
  },
  { immediate: true },
)

function fieldError(name) {
  const value = errors.value?.[name]
  return Array.isArray(value) ? value[0] : value
}

function inputClass(name) {
  return fieldError(name) ? 'border-red-400' : 'border-slate-300 focus:border-brand-500'
}

async function submit() {
  saving.value = true
  errors.value = {}
  error.value = ''
  notice.value = ''
  try {
    const { data } = await api.post(`/staff/locations/${props.location.id}/reservations`, {
      counter_id: Number(form.counter_id),
      reserved_date: form.reserved_date,
      start_time: form.start_time,
      end_time: form.end_time,
      customer_name: form.customer_name,
      customer_phone: form.customer_phone || null,
      notes: form.notes || null,
    })
    notice.value = data.message ?? 'Reservasi dibuat.'
    emit('created', data.data)
    form.start_time = ''
    form.end_time = ''
    form.customer_name = ''
    form.customer_phone = ''
    form.notes = ''
  } catch (e) {
    errors.value = fieldErrors(e) ?? {}
    if (!Object.keys(errors.value).length) error.value = errorMessage(e)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Buat reservasi</h2>
    <p class="mt-1 text-xs text-slate-500">
      Selama jam reservasi, {{ (location.unit_label ?? 'loket').toLowerCase() }} itu tidak memanggil antrean biasa.
    </p>

    <p v-if="notice" class="mt-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700">{{ notice }}</p>
    <p v-if="error" class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ error }}</p>

    <p v-if="!location.counters?.length" class="mt-4 text-sm text-slate-500">Belum ada loket di tempat ini.</p>

    <form v-else class="mt-4 space-y-3" @submit.prevent="submit">
      <div>
        <label for="res-counter" class="mb-1 block text-sm font-medium text-slate-700">
          {{ location.unit_label ?? 'Loket' }}
        </label>
        <select
          id="res-counter"
          v-model="form.counter_id"
          class="w-full rounded-lg border px-3 py-2 text-sm focus:outline-none"
          :class="inputClass('counter_id')"
        >
          <option v-for="counter in location.counters" :key="counter.id" :value="counter.id">{{ counter.name }}</option>
        </select>
        <p v-if="fieldError('counter_id')" class="mt-1 text-xs text-red-600">{{ fieldError('counter_id') }}</p>
      </div>

      <div>
        <label for="res-date" class="mb-1 block text-sm font-medium text-slate-700">Tanggal</label>
        <input
          id="res-date"
          v-model="form.reserved_date"
          type="date"
          class="w-full rounded-lg border px-3 py-2 text-sm focus:outline-none"
          :class="inputClass('reserved_date')"
        />
        <p v-if="fieldError('reserved_date')" class="mt-1 text-xs text-red-600">{{ fieldError('reserved_date') }}</p>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label for="res-start" class="mb-1 block text-sm font-medium text-slate-700">Jam mulai</label>
          <input
            id="res-start"
            v-model="form.start_time"
            type="time"
            class="w-full rounded-lg border px-3 py-2 text-sm focus:outline-none"
            :class="inputClass('start_time')"
          />
        </div>
        <div>
          <label for="res-end" class="mb-1 block text-sm font-medium text-slate-700">Jam selesai</label>
          <input
            id="res-end"
            v-model="form.end_time"
            type="time"
            class="w-full rounded-lg border px-3 py-2 text-sm focus:outline-none"
            :class="inputClass('end_time')"
          />
        </div>
      </div>
      <p v-if="fieldError('start_time')" class="-mt-1 text-xs text-red-600">{{ fieldError('start_time') }}</p>
      <p v-if="fieldError('end_time')" class="-mt-1 text-xs text-red-600">{{ fieldError('end_time') }}</p>

      <div>
        <label for="res-name" class="mb-1 block text-sm font-medium text-slate-700">Nama pelanggan</label>
        <input
          id="res-name"
          v-model="form.customer_name"
          type="text"
          maxlength="100"
          class="w-full rounded-lg border px-3 py-2 text-sm focus:outline-none"
          :class="inputClass('customer_name')"
        />
        <p v-if="fieldError('customer_name')" class="mt-1 text-xs text-red-600">{{ fieldError('customer_name') }}</p>
      </div>

      <div>
        <label for="res-phone" class="mb-1 block text-sm font-medium text-slate-700">
          Nomor HP <span class="font-normal text-slate-400">(opsional)</span>
        </label>
        <input
          id="res-phone"
          v-model="form.customer_phone"
          type="tel"
          placeholder="08xxxxxxxxxx"
          class="w-full rounded-lg border px-3 py-2 text-sm focus:outline-none"
          :class="inputClass('customer_phone')"
        />
        <p v-if="fieldError('customer_phone')" class="mt-1 text-xs text-red-600">{{ fieldError('customer_phone') }}</p>
      </div>

      <div>
        <label for="res-notes" class="mb-1 block text-sm font-medium text-slate-700">
          Catatan <span class="font-normal text-slate-400">(opsional)</span>
        </label>
        <textarea
          id="res-notes"
          v-model="form.notes"
          rows="2"
          maxlength="500"
          class="w-full rounded-lg border px-3 py-2 text-sm focus:outline-none"
          :class="inputClass('notes')"
        ></textarea>
      </div>

      <button
        type="submit"
        :disabled="saving"
        class="w-full rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50"
      >
        {{ saving ? 'Menyimpan…' : 'Buat reservasi' }}
      </button>
    </form>
  </section>
</template>