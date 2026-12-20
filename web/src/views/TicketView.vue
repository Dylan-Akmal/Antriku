<script setup>
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { api, errorMessage } from '@/lib/api'
import { TICKET_STATUS_LABELS } from '@/lib/labels'

const props = defineProps({
  token: { type: String, required: true },
})

const ticket = ref(null)
const queue = ref(null)
const loading = ref(true)
const error = ref('')

async function load() {
  loading.value = true
  error.value = ''

  try {
    const { data } = await api.get(`/tickets/${props.token}`)
    ticket.value = data.data
    queue.value = data.queue
  } catch (e) {
    error.value = e?.response?.status === 404 ? 'Tiket tidak ditemukan.' : errorMessage(e)
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <main class="mx-auto max-w-md px-4 py-10">
    <div v-if="loading" class="h-80 animate-pulse rounded-2xl bg-slate-200" />

    <p v-else-if="error" class="rounded-lg bg-red-50 px-4 py-3 text-red-700">{{ error }}</p>

    <div v-else class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
      <RouterLink
        :to="{ name: 'location', params: { slug: ticket.location.slug } }"
        class="text-sm font-medium text-brand-600 hover:underline"
      >
        {{ ticket.location.name }}
      </RouterLink>
      <p class="mt-1 text-sm text-slate-500">{{ ticket.service.name }}</p>

      <p class="mt-6 text-sm font-medium uppercase tracking-widest text-slate-400">Nomor antrean</p>
      <p class="text-7xl font-bold tracking-tight text-brand-700">{{ ticket.code }}</p>

      <p class="mt-4 inline-block rounded-full bg-slate-100 px-3 py-1 text-sm font-semibold text-slate-700">
        {{ TICKET_STATUS_LABELS[ticket.status] ?? ticket.status }}
      </p>

      <div v-if="ticket.status === 'waiting' && queue" class="mt-6 grid grid-cols-2 gap-3">
        <div class="rounded-xl bg-slate-50 p-4">
          <p class="text-3xl font-bold text-slate-900">{{ queue.people_ahead }}</p>
          <p class="text-xs text-slate-500">orang di depanmu</p>
        </div>
        <div class="rounded-xl bg-slate-50 p-4">
          <p class="text-3xl font-bold text-slate-900">± {{ queue.eta_minutes }}</p>
          <p class="text-xs text-slate-500">menit lagi</p>
        </div>
      </div>

      <button
        type="button"
        class="mt-6 text-sm font-medium text-brand-600 hover:underline"
        @click="load"
      >
        Muat ulang
      </button>
    </div>
  </main>
</template>