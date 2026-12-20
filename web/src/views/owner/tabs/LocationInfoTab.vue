<script setup>
import { inject, ref } from 'vue'
import { useRouter } from 'vue-router'
import LocationForm from '@/components/owner/LocationForm.vue'
import { api, errorMessage, fieldErrors } from '@/lib/api'

const { location, update } = inject('ownerLocation')
const router = useRouter()

// Ubah data
const errors = ref({})
const saving = ref(false)
const saveMessage = ref('')
const saveError = ref('')

async function save(form) {
  saving.value = true
  errors.value = {}
  saveMessage.value = ''
  saveError.value = ''

  try {
    const { data } = await api.put(`/owner/locations/${location.value.id}`, form)
    update(data.data)
    saveMessage.value = 'Perubahan disimpan.'
  } catch (e) {
    errors.value = fieldErrors(e)
    saveError.value = Object.keys(errors.value).length ? '' : errorMessage(e)
  } finally {
    saving.value = false
  }
}

// Jeda / lanjut
const pauseReason = ref('')
const pausing = ref(false)
const pauseError = ref('')

async function pause() {
  pausing.value = true
  pauseError.value = ''

  try {
    const { data } = await api.post(`/owner/locations/${location.value.id}/pause`, {
      reason: pauseReason.value.trim() || undefined,
    })
    update(data.data)
    pauseReason.value = ''
  } catch (e) {
    pauseError.value = fieldErrors(e).reason ?? errorMessage(e)
  } finally {
    pausing.value = false
  }
}

async function resume() {
  pausing.value = true
  pauseError.value = ''

  try {
    const { data } = await api.post(`/owner/locations/${location.value.id}/resume`)
    update(data.data)
  } catch (e) {
    pauseError.value = errorMessage(e)
  } finally {
    pausing.value = false
  }
}

// Hapus
const confirmDelete = ref(false)
const deleting = ref(false)
const deleteError = ref('')

async function remove() {
  deleting.value = true
  deleteError.value = ''

  try {
    await api.delete(`/owner/locations/${location.value.id}`)
    router.replace({ name: 'owner-home' })
  } catch (e) {
    deleteError.value = errorMessage(e)
    confirmDelete.value = false
  } finally {
    deleting.value = false
  }
}
</script>

<template>
  <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <h2 class="mb-4 text-lg font-semibold text-slate-900">Data tempat</h2>
      <p v-if="saveMessage" class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ saveMessage }}</p>
      <p v-if="saveError" class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ saveError }}</p>
      <LocationForm :initial="location" :errors="errors" :submitting="saving" @submit="save" />
      <p class="mt-4 text-xs text-slate-400">
        Alamat tautan (<span class="font-mono">/l/{{ location.slug }}</span>) tidak berubah meskipun nama diganti,
        jadi QR yang sudah dicetak tetap berlaku.
      </p>
    </section>

    <div class="flex flex-col gap-6">
      <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-900">Penerimaan antrean</h2>

        <template v-if="location.is_paused">
          <p class="mt-2 text-sm text-amber-800">
            Antrean sedang <span class="font-semibold">dijeda</span>.
            <span v-if="location.pause_reason">Alasan: {{ location.pause_reason }}</span>
          </p>
          <button
            type="button"
            :disabled="pausing"
            class="mt-4 w-full rounded-lg bg-emerald-600 py-2 font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
            @click="resume"
          >
            Lanjutkan antrean
          </button>
        </template>

        <template v-else>
          <p class="mt-2 text-sm text-slate-500">
            Jeda sementara bila pelanggan tidak boleh mengambil nomor baru, misalnya saat istirahat.
          </p>
          <input
            v-model="pauseReason"
            type="text"
            maxlength="150"
            placeholder="Alasan (opsional)"
            class="mt-3 w-full rounded-lg border border-slate-300 px-3 py-2 outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-100"
          />
          <button
            type="button"
            :disabled="pausing"
            class="mt-3 w-full rounded-lg bg-amber-500 py-2 font-semibold text-white hover:bg-amber-600 disabled:opacity-60"
            @click="pause"
          >
            Jeda antrean
          </button>
        </template>

        <p v-if="pauseError" class="mt-3 text-sm text-red-600">{{ pauseError }}</p>
      </section>

      <section class="rounded-xl border border-red-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-red-700">Hapus tempat</h2>
        <p class="mt-2 text-sm text-slate-500">
          Semua layanan, loket, jam buka, dan riwayat antrean tempat ini ikut terhapus. Tindakan ini tidak bisa dibatalkan.
        </p>

        <button
          v-if="!confirmDelete"
          type="button"
          class="mt-4 w-full rounded-lg border border-red-300 py-2 font-semibold text-red-700 hover:bg-red-50"
          @click="confirmDelete = true"
        >
          Hapus tempat ini
        </button>
        <div v-else class="mt-4 flex gap-2">
          <button
            type="button"
            :disabled="deleting"
            class="flex-1 rounded-lg bg-red-600 py-2 font-semibold text-white hover:bg-red-700 disabled:opacity-60"
            @click="remove"
          >
            {{ deleting ? 'Menghapus...' : 'Ya, hapus' }}
          </button>
          <button
            type="button"
            class="flex-1 rounded-lg border border-slate-300 py-2 font-medium text-slate-700 hover:bg-slate-50"
            @click="confirmDelete = false"
          >
            Batal
          </button>
        </div>
        <p v-if="deleteError" class="mt-3 text-sm text-red-600">{{ deleteError }}</p>
      </section>
    </div>
  </div>
</template>