<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { api, errorMessage, fieldErrors } from '../../lib/api'
import { PRIORITY_REASON_LABELS } from '../../lib/labels'

const props = defineProps({
  location: { type: Object, required: true },
})

const emit = defineEmits(['created'])

const services = computed(() => {
  const map = new Map()
  for (const counter of props.location.counters ?? []) {
    for (const service of counter.services ?? []) {
      if (service.is_active !== false) map.set(service.id, service)
    }
  }
  return [...map.values()].sort((a, b) => a.name.localeCompare(b.name))
})

const form = reactive({
  service_id: '',
  guest_name: '',
  guest_phone: '',
  is_priority: false,
  priority_reason: 'elderly',
})

const errors = ref({})
const error = ref('')
const saving = ref(false)
const created = ref(null)

watch(
  services,
  (list) => {
    if (!list.some((service) => service.id === Number(form.service_id))) {
      form.service_id = list[0]?.id ?? ''
    }
  },
  { immediate: true },
)

function fieldError(name) {
  const value = errors.value?.[name]
  return Array.isArray(value) ? value[0] : value
}

async function submit() {
  saving.value = true
  errors.value = {}
  error.value = ''
  created.value = null
  try {
    const { data } = await api.post(`/staff/locations/${props.location.id}/tickets`, {
      service_id: Number(form.service_id),
      guest_name: form.guest_name,
      guest_phone: form.guest_phone || null,
      is_priority: form.is_priority,
      priority_reason: form.is_priority ? form.priority_reason : null,
    })
    created.value = data.data
    emit('created', data.data)
    form.guest_name = ''
    form.guest_phone = ''
    form.is_priority = false
    form.priority_reason = 'elderly'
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
    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Tiket walk-in</h2>
    <p class="mt-1 text-xs text-slate-500">Untuk pelanggan yang datang langsung tanpa ambil nomor online.</p>

    <div
      v-if="created"
      class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-center"
    >
      <p class="text-xs text-emerald-700">Tiket dibuat, sebutkan nomor ini ke pelanggan</p>
      <p class="mt-1 text-4xl font-bold text-emerald-800">{{ created.code }}</p>
      <p class="mt-1 text-sm text-emerald-700">{{ created.service?.name }} · {{ created.guest_name }}</p>
      <RouterLink
        :to="{ name: 'ticket', params: { token: created.public_token } }"
        target="_blank"
        class="mt-2 inline-block text-xs text-emerald-700 underline"
      >
        Buka halaman tiket ↗
      </RouterLink>
    </div>

    <p v-if="error" class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ error }}</p>

    <p v-if="!services.length" class="mt-4 text-sm text-slate-500">Belum ada layanan aktif di tempat ini.</p>

    <form v-else class="mt-4 space-y-3" @submit.prevent="submit">
      <div>
        <label for="walkin-service" class="mb-1 block text-sm font-medium text-slate-700">Layanan</label>
        <select
          id="walkin-service"
          v-model="form.service_id"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none"
        >
          <option v-for="service in services" :key="service.id" :value="service.id">
            {{ service.prefix }} · {{ service.name }}
          </option>
        </select>
        <p v-if="fieldError('service_id')" class="mt-1 text-xs text-red-600">{{ fieldError('service_id') }}</p>
      </div>

      <div>
        <label for="walkin-name" class="mb-1 block text-sm font-medium text-slate-700">Nama pelanggan</label>
        <input
          id="walkin-name"
          v-model="form.guest_name"
          type="text"
          maxlength="100"
          placeholder="mis. Pak Budi"
          class="w-full rounded-lg border px-3 py-2 text-sm focus:outline-none"
          :class="fieldError('guest_name') ? 'border-red-400' : 'border-slate-300 focus:border-brand-500'"
        />
        <p v-if="fieldError('guest_name')" class="mt-1 text-xs text-red-600">{{ fieldError('guest_name') }}</p>
      </div>

      <div>
        <label for="walkin-phone" class="mb-1 block text-sm font-medium text-slate-700">
          Nomor HP <span class="font-normal text-slate-400">(opsional)</span>
        </label>
        <input
          id="walkin-phone"
          v-model="form.guest_phone"
          type="tel"
          placeholder="08xxxxxxxxxx"
          class="w-full rounded-lg border px-3 py-2 text-sm focus:outline-none"
          :class="fieldError('guest_phone') ? 'border-red-400' : 'border-slate-300 focus:border-brand-500'"
        />
        <p v-if="fieldError('guest_phone')" class="mt-1 text-xs text-red-600">{{ fieldError('guest_phone') }}</p>
      </div>

      <label class="flex items-center gap-2 text-sm text-slate-700">
        <input v-model="form.is_priority" type="checkbox" class="h-4 w-4 rounded border-slate-300" />
        Antrean prioritas
      </label>

      <div v-if="form.is_priority">
        <label for="walkin-reason" class="mb-1 block text-sm font-medium text-slate-700">Alasan prioritas</label>
        <select
          id="walkin-reason"
          v-model="form.priority_reason"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none"
        >
          <option v-for="(label, value) in PRIORITY_REASON_LABELS" :key="value" :value="value">{{ label }}</option>
        </select>
        <p v-if="fieldError('priority_reason')" class="mt-1 text-xs text-red-600">{{ fieldError('priority_reason') }}</p>
      </div>

      <button
        type="submit"
        :disabled="saving"
        class="w-full rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50"
      >
        {{ saving ? 'Membuat…' : 'Buat tiket' }}
      </button>
    </form>
  </section>
</template>