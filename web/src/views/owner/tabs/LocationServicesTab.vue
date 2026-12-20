<script setup>
import { inject, onMounted, ref } from 'vue'
import ServiceForm from '@/components/owner/ServiceForm.vue'
import { api, errorMessage, fieldErrors } from '@/lib/api'

const { location, reload } = inject('ownerLocation')

const services = ref([])
const loading = ref(true)
const error = ref('')
const notice = ref('')

const editing = ref(null) // { id: number|null, initial: object }
const formErrors = ref({})
const formMessage = ref('')
const submitting = ref(false)

const confirmDeleteId = ref(null)
const busyId = ref(null)

const FIELDS = [
  'name',
  'prefix',
  'daily_quota',
  'max_recalls',
  'priority_interval',
  'notify_before_count',
  'notify_before_minutes',
  'default_service_minutes',
  'is_active',
  'sort_order',
]

function pick(service) {
  return Object.fromEntries(FIELDS.map((field) => [field, service[field]]))
}

function nextPrefix() {
  const used = new Set(services.value.map((service) => service.prefix))

  return 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'.split('').find((letter) => !used.has(letter)) ?? ''
}

async function load() {
  loading.value = true
  error.value = ''

  try {
    const { data } = await api.get(`/owner/locations/${location.value.id}/services`)
    services.value = data.data
  } catch (e) {
    error.value = errorMessage(e, 'Daftar layanan gagal dimuat.')
  } finally {
    loading.value = false
  }
}

function openCreate() {
  formErrors.value = {}
  formMessage.value = ''
  editing.value = {
    id: null,
    initial: {
      name: '',
      prefix: nextPrefix(),
      daily_quota: 100,
      max_recalls: 3,
      priority_interval: 3,
      notify_before_count: 3,
      notify_before_minutes: 10,
      default_service_minutes: 10,
      is_active: true,
      sort_order: services.value.length + 1,
    },
  }
}

function openEdit(service) {
  formErrors.value = {}
  formMessage.value = ''
  editing.value = { id: service.id, initial: pick(service) }
}

async function afterChange(message) {
  notice.value = message
  await load()
  reload()
}

async function save(form) {
  submitting.value = true
  formErrors.value = {}
  formMessage.value = ''

  try {
    if (editing.value.id) {
      await api.put(`/owner/services/${editing.value.id}`, form)
    } else {
      await api.post(`/owner/locations/${location.value.id}/services`, form)
    }

    const wasEdit = Boolean(editing.value.id)
    editing.value = null
    await afterChange(wasEdit ? 'Layanan diperbarui.' : 'Layanan ditambahkan.')
  } catch (e) {
    formErrors.value = fieldErrors(e)
    formMessage.value = Object.keys(formErrors.value).length ? '' : errorMessage(e)
  } finally {
    submitting.value = false
  }
}

async function toggleActive(service) {
  busyId.value = service.id
  notice.value = ''

  try {
    await api.put(`/owner/services/${service.id}`, { ...pick(service), is_active: !service.is_active })
    await afterChange(service.is_active ? `${service.name} dinonaktifkan.` : `${service.name} diaktifkan.`)
  } catch (e) {
    notice.value = errorMessage(e)
  } finally {
    busyId.value = null
  }
}

async function remove(service) {
  busyId.value = service.id
  notice.value = ''

  try {
    const { data } = await api.delete(`/owner/services/${service.id}`)
    confirmDeleteId.value = null
    if (editing.value?.id === service.id) editing.value = null
    await afterChange(data.message ?? 'Layanan dihapus.')
  } catch (e) {
    confirmDeleteId.value = null
    notice.value = errorMessage(e)
  } finally {
    busyId.value = null
  }
}

onMounted(load)
</script>

<template>
  <div class="grid gap-6 lg:grid-cols-[1fr_400px]">
    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <div class="flex items-center justify-between gap-3">
        <h2 class="text-lg font-semibold text-slate-900">Layanan</h2>
        <button
          type="button"
          class="rounded-lg bg-brand-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-brand-700"
          @click="openCreate"
        >
          + Tambah layanan
        </button>
      </div>

      <p v-if="notice" class="mt-4 rounded-lg bg-slate-100 px-4 py-3 text-sm text-slate-700">{{ notice }}</p>
      <p v-if="error" class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>

      <div v-if="loading" class="mt-4 h-32 animate-pulse rounded-lg bg-slate-100" />

      <p v-else-if="services.length === 0" class="mt-4 rounded-lg border border-dashed border-slate-300 p-6 text-center text-slate-500">
        Belum ada layanan. Tambahkan minimal satu layanan supaya pelanggan bisa mengambil nomor.
      </p>

      <ul v-else class="mt-4 divide-y divide-slate-100">
        <li v-for="service in services" :key="service.id" class="flex flex-wrap items-center gap-3 py-3">
          <span class="grid h-10 w-10 place-items-center rounded-lg bg-brand-50 text-lg font-bold text-brand-700">
            {{ service.prefix }}
          </span>

          <div class="min-w-0 flex-1">
            <p class="font-medium text-slate-900">
              {{ service.name }}
              <span
                class="ml-2 rounded-full px-2 py-0.5 text-xs font-semibold"
                :class="service.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600'"
              >
                {{ service.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </p>
            <p class="text-sm text-slate-500">
              ± {{ service.default_service_minutes }} menit · kuota {{ service.daily_quota }}/hari ·
              {{ service.counters_count ?? 0 }} {{ location.unit_label.toLowerCase() }}
            </p>
          </div>

          <div v-if="confirmDeleteId === service.id" class="flex items-center gap-2 text-sm">
            <span class="text-slate-600">Hapus?</span>
            <button
              type="button"
              :disabled="busyId === service.id"
              class="rounded-md bg-red-600 px-2 py-1 font-semibold text-white disabled:opacity-60"
              @click="remove(service)"
            >
              Ya
            </button>
            <button type="button" class="text-slate-500 hover:underline" @click="confirmDeleteId = null">Tidak</button>
          </div>

          <div v-else class="flex items-center gap-3 text-sm">
            <button type="button" class="font-medium text-brand-600 hover:underline" @click="openEdit(service)">Ubah</button>
            <button
              type="button"
              :disabled="busyId === service.id"
              class="font-medium text-slate-600 hover:underline disabled:opacity-50"
              @click="toggleActive(service)"
            >
              {{ service.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
            </button>
            <button type="button" class="font-medium text-red-600 hover:underline" @click="confirmDeleteId = service.id">
              Hapus
            </button>
          </div>
        </li>
      </ul>

      <p class="mt-4 text-xs text-slate-400">
        Layanan yang sudah punya riwayat antrean tidak dihapus permanen, hanya dinonaktifkan dan disembunyikan,
        supaya laporan lama tetap utuh. Prefix-nya juga tidak bisa dipakai ulang.
      </p>
    </section>

    <aside class="h-fit rounded-xl border border-slate-200 bg-white p-6 shadow-sm lg:sticky lg:top-6">
      <template v-if="editing">
        <h2 class="mb-4 text-lg font-semibold text-slate-900">
          {{ editing.id ? 'Ubah layanan' : 'Layanan baru' }}
        </h2>
        <p v-if="formMessage" class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ formMessage }}</p>
        <ServiceForm
          :initial="editing.initial"
          :errors="formErrors"
          :submitting="submitting"
          :is-edit="Boolean(editing.id)"
          @submit="save"
          @cancel="editing = null"
        />
      </template>
      <p v-else class="text-sm text-slate-500">
        Klik <span class="font-medium text-slate-700">+ Tambah layanan</span> atau <span class="font-medium text-slate-700">Ubah</span>
        pada salah satu layanan untuk membuka form di sini.
      </p>
    </aside>
  </div>
</template>