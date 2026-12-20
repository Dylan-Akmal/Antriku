<script setup>
import { computed, inject, onMounted, ref } from 'vue'
import TextField from '@/components/ui/TextField.vue'
import { api, errorMessage, fieldErrors } from '@/lib/api'

const { location, reload } = inject('ownerLocation')

const counters = ref([])
const services = ref([])
const loading = ref(true)
const error = ref('')
const notice = ref('')

const editing = ref(null) // { id: number|null, name: string, service_ids: number[] }
const formErrors = ref({})
const formMessage = ref('')
const submitting = ref(false)

const confirmDeleteId = ref(null)
const busyId = ref(null)

const unit = computed(() => location.value.unit_label)

const STATUS = {
  closed: { label: 'Tutup', classes: 'bg-slate-200 text-slate-600' },
  open: { label: 'Buka', classes: 'bg-emerald-100 text-emerald-700' },
  paused: { label: 'Istirahat', classes: 'bg-amber-100 text-amber-800' },
}

/** Pesan error untuk daftar layanan, termasuk error per item (service_ids.0, dst.). */
const servicesError = computed(() => formErrors.value.service_ids
  ?? Object.entries(formErrors.value).find(([key]) => key.startsWith('service_ids.'))?.[1]
  ?? '')

async function load() {
  loading.value = true
  error.value = ''

  try {
    const [countersResponse, servicesResponse] = await Promise.all([
      api.get(`/owner/locations/${location.value.id}/counters`),
      api.get(`/owner/locations/${location.value.id}/services`),
    ])
    counters.value = countersResponse.data.data
    services.value = servicesResponse.data.data
  } catch (e) {
    error.value = errorMessage(e, `Daftar ${unit.value.toLowerCase()} gagal dimuat.`)
  } finally {
    loading.value = false
  }
}

function openCreate() {
  formErrors.value = {}
  formMessage.value = ''
  editing.value = {
    id: null,
    name: `${unit.value} ${counters.value.length + 1}`,
    service_ids: services.value.filter((service) => service.is_active).map((service) => service.id),
  }
}

function openEdit(counter) {
  formErrors.value = {}
  formMessage.value = ''
  editing.value = {
    id: counter.id,
    name: counter.name,
    service_ids: counter.services.map((service) => service.id),
  }
}

async function afterChange(message) {
  notice.value = message
  await load()
  reload()
}

async function save() {
  submitting.value = true
  formErrors.value = {}
  formMessage.value = ''

  const payload = { name: editing.value.name, service_ids: editing.value.service_ids }

  try {
    if (editing.value.id) {
      await api.put(`/owner/counters/${editing.value.id}`, payload)
    } else {
      await api.post(`/owner/locations/${location.value.id}/counters`, payload)
    }

    const wasEdit = Boolean(editing.value.id)
    editing.value = null
    await afterChange(wasEdit ? `${unit.value} diperbarui.` : `${unit.value} ditambahkan.`)
  } catch (e) {
    formErrors.value = fieldErrors(e)
    formMessage.value = Object.keys(formErrors.value).length ? '' : errorMessage(e)
  } finally {
    submitting.value = false
  }
}

async function remove(counter) {
  busyId.value = counter.id
  notice.value = ''

  try {
    const { data } = await api.delete(`/owner/counters/${counter.id}`)
    confirmDeleteId.value = null
    if (editing.value?.id === counter.id) editing.value = null
    await afterChange(data.message ?? `${unit.value} dihapus.`)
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
  <div class="grid gap-6 lg:grid-cols-[1fr_380px]">
    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <div class="flex items-center justify-between gap-3">
        <h2 class="text-lg font-semibold text-slate-900">{{ unit }}</h2>
        <button
          type="button"
          class="rounded-lg bg-brand-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-brand-700"
          @click="openCreate"
        >
          + Tambah {{ unit.toLowerCase() }}
        </button>
      </div>

      <p v-if="notice" class="mt-4 rounded-lg bg-slate-100 px-4 py-3 text-sm text-slate-700">{{ notice }}</p>
      <p v-if="error" class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>

      <div v-if="loading" class="mt-4 h-32 animate-pulse rounded-lg bg-slate-100" />

      <p v-else-if="counters.length === 0" class="mt-4 rounded-lg border border-dashed border-slate-300 p-6 text-center text-slate-500">
        Belum ada {{ unit.toLowerCase() }}. Tambahkan minimal satu supaya petugas bisa memanggil antrean.
      </p>

      <div v-else class="mt-4 grid gap-3 sm:grid-cols-2">
        <article v-for="counter in counters" :key="counter.id" class="flex flex-col gap-3 rounded-xl border border-slate-200 p-4">
          <div class="flex items-start justify-between gap-2">
            <div>
              <h3 class="font-semibold text-slate-900">{{ counter.name }}</h3>
              <p v-if="counter.current_staff" class="text-sm text-slate-500">Dipakai {{ counter.current_staff.name }}</p>
            </div>
            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="STATUS[counter.status]?.classes">
              {{ STATUS[counter.status]?.label ?? counter.status }}
            </span>
          </div>

          <div class="flex flex-wrap gap-1.5">
            <span
              v-for="service in counter.services"
              :key="service.id"
              class="rounded-md bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700"
            >
              {{ service.prefix }} · {{ service.name }}
            </span>
          </div>

          <div v-if="confirmDeleteId === counter.id" class="mt-auto flex items-center gap-2 text-sm">
            <span class="text-slate-600">Hapus {{ counter.name }}?</span>
            <button
              type="button"
              :disabled="busyId === counter.id"
              class="rounded-md bg-red-600 px-2 py-1 font-semibold text-white disabled:opacity-60"
              @click="remove(counter)"
            >
              Ya
            </button>
            <button type="button" class="text-slate-500 hover:underline" @click="confirmDeleteId = null">Tidak</button>
          </div>
          <div v-else class="mt-auto flex gap-3 text-sm">
            <button type="button" class="font-medium text-brand-600 hover:underline" @click="openEdit(counter)">Ubah</button>
            <button type="button" class="font-medium text-red-600 hover:underline" @click="confirmDeleteId = counter.id">
              Hapus
            </button>
          </div>
        </article>
      </div>

      <p class="mt-4 text-xs text-slate-400">
        {{ unit }} yang sedang dibuka petugas, masih punya antrean aktif, atau punya reservasi mendatang tidak bisa dihapus.
      </p>
    </section>

    <aside class="h-fit rounded-xl border border-slate-200 bg-white p-6 shadow-sm lg:sticky lg:top-6">
      <form v-if="editing" class="flex flex-col gap-4" @submit.prevent="save">
        <h2 class="text-lg font-semibold text-slate-900">
          {{ editing.id ? `Ubah ${unit.toLowerCase()}` : `${unit} baru` }}
        </h2>
        <p v-if="formMessage" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ formMessage }}</p>

        <TextField v-model="editing.name" :label="`Nama ${unit.toLowerCase()}`" :error="formErrors.name" />

        <fieldset>
          <legend class="mb-2 text-sm font-medium text-slate-700">Layanan yang dilayani</legend>
          <p v-if="services.length === 0" class="text-sm text-slate-500">Belum ada layanan. Tambahkan di tab Layanan.</p>
          <div class="flex flex-col gap-2">
            <label
              v-for="service in services"
              :key="service.id"
              class="flex cursor-pointer items-center gap-3 rounded-lg border px-3 py-2"
              :class="editing.service_ids.includes(service.id) ? 'border-brand-500 bg-brand-50' : 'border-slate-300'"
            >
              <input
                v-model="editing.service_ids"
                type="checkbox"
                :value="service.id"
                class="h-4 w-4 rounded border-slate-300 text-brand-600"
              />
              <span class="font-semibold text-brand-700">{{ service.prefix }}</span>
              <span class="flex-1 text-slate-800">{{ service.name }}</span>
              <span v-if="!service.is_active" class="text-xs text-slate-400">nonaktif</span>
            </label>
          </div>
          <p v-if="servicesError" class="mt-1 text-sm text-red-600">{{ servicesError }}</p>
        </fieldset>

        <div class="flex gap-2">
          <button
            type="submit"
            :disabled="submitting"
            class="rounded-lg bg-brand-600 px-5 py-2.5 font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
          >
            {{ submitting ? 'Menyimpan...' : 'Simpan' }}
          </button>
          <button
            type="button"
            class="rounded-lg border border-slate-300 px-5 py-2.5 font-medium text-slate-700 hover:bg-slate-50"
            @click="editing = null"
          >
            Batal
          </button>
        </div>
      </form>

      <p v-else class="text-sm text-slate-500">
        Klik <span class="font-medium text-slate-700">+ Tambah {{ unit.toLowerCase() }}</span> atau
        <span class="font-medium text-slate-700">Ubah</span> pada salah satu kartu untuk membuka form di sini.
      </p>
    </aside>
  </div>
</template>