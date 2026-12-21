<script setup>
import { onMounted, ref, watch } from 'vue'
import { api, errorMessage } from '../../lib/api'
import { PRIORITY_REASON_LABELS } from '../../lib/labels'

const props = defineProps({
  locationId: { type: Number, required: true },
  version: { type: Number, default: 0 },
})

const tickets = ref([])
const loading = ref(true)
const error = ref('')
const notice = ref('')
const editingId = ref(null)
const reason = ref('elderly')
const saving = ref(false)

async function load() {
  error.value = ''
  try {
    const { data } = await api.get(`/staff/locations/${props.locationId}/waiting`)
    tickets.value = data.data ?? []
    if (editingId.value && !tickets.value.some((ticket) => ticket.id === editingId.value)) {
      editingId.value = null
    }
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    loading.value = false
  }
}

function startEdit(ticket) {
  editingId.value = ticket.id
  reason.value = 'elderly'
  notice.value = ''
}

async function savePriority(ticket) {
  saving.value = true
  error.value = ''
  try {
    const { data } = await api.post(`/staff/tickets/${ticket.id}/priority`, {
      priority_reason: reason.value,
    })
    notice.value = data.message ?? ''
    editingId.value = null
    await load()
  } catch (e) {
    error.value = errorMessage(e)
    await load()
  } finally {
    saving.value = false
  }
}

function waitedMinutes(ticket) {
  if (!ticket.taken_at) return null
  return Math.max(0, Math.round((Date.now() - new Date(ticket.taken_at).getTime()) / 60000))
}

watch(() => [props.locationId, props.version], load)
onMounted(load)
</script>

<template>
  <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <div class="flex items-center justify-between">
      <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Daftar antrean di tempat ini</h2>
      <span class="text-xs text-slate-400">{{ tickets.length }} menunggu</span>
    </div>
    <p class="mt-1 text-xs text-slate-500">
      Urut sesuai waktu ambil. Tiket prioritas diselipkan saat pemanggilan sesuai pengaturan layanan.
    </p>

    <p v-if="notice" class="mt-3 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700">{{ notice }}</p>
    <p v-if="error" class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ error }}</p>

    <p v-if="loading" class="mt-4 text-sm text-slate-500">Memuat…</p>
    <p v-else-if="!tickets.length" class="mt-4 text-sm text-slate-500">Tidak ada antrean yang menunggu.</p>

    <ul v-else class="mt-4 divide-y divide-slate-100">
      <li v-for="ticket in tickets" :key="ticket.id" class="py-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <span class="font-mono text-lg font-bold text-slate-900">{{ ticket.code }}</span>
              <span
                v-if="ticket.is_priority"
                class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-medium text-rose-700"
              >
                Prioritas · {{ PRIORITY_REASON_LABELS[ticket.priority_reason] ?? ticket.priority_reason }}
              </span>
              <span
                v-if="ticket.source === 'walk_in'"
                class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600"
              >
                Walk-in
              </span>
            </div>
            <p class="mt-0.5 truncate text-sm text-slate-600">
              {{ ticket.service?.name }}<span v-if="ticket.guest_name"> · {{ ticket.guest_name }}</span>
              <span v-if="waitedMinutes(ticket) !== null" class="text-slate-400">
                · menunggu {{ waitedMinutes(ticket) }} mnt
              </span>
            </p>
          </div>

          <button
            v-if="!ticket.is_priority && editingId !== ticket.id"
            type="button"
            class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50"
            @click="startEdit(ticket)"
          >
            Jadikan prioritas
          </button>
        </div>

        <div v-if="editingId === ticket.id" class="mt-3 flex flex-wrap items-center gap-2">
          <select
            v-model="reason"
            class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-brand-500 focus:outline-none"
          >
            <option v-for="(label, value) in PRIORITY_REASON_LABELS" :key="value" :value="value">{{ label }}</option>
          </select>
          <button
            type="button"
            :disabled="saving"
            class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-50"
            @click="savePriority(ticket)"
          >
            {{ saving ? 'Menyimpan…' : 'Simpan' }}
          </button>
          <button
            type="button"
            class="rounded-lg px-3 py-1.5 text-xs text-slate-500 hover:text-slate-700"
            @click="editingId = null"
          >
            Batal
          </button>
        </div>
      </li>
    </ul>
  </section>
</template>