<script setup>
import { computed, reactive, ref, watch } from 'vue'
import TextField from '@/components/ui/TextField.vue'

const props = defineProps({
  initial: { type: Object, required: true },
  errors: { type: Object, default: () => ({}) },
  submitting: { type: Boolean, default: false },
  isEdit: { type: Boolean, default: false },
})

const emit = defineEmits(['submit', 'cancel'])

const ADVANCED_FIELDS = [
  'daily_quota',
  'max_recalls',
  'priority_interval',
  'notify_before_count',
  'notify_before_minutes',
  'sort_order',
]

const form = reactive({})
const advanced = ref(false)

watch(
  () => props.initial,
  (value) => {
    Object.assign(form, value)
    advanced.value = false
  },
  { immediate: true },
)

const hasAdvancedError = computed(() => ADVANCED_FIELDS.some((field) => props.errors[field]))

watch(hasAdvancedError, (value) => {
  if (value) advanced.value = true
})

function submit() {
  emit('submit', { ...form, prefix: String(form.prefix ?? '').toUpperCase() })
}
</script>

<template>
  <form class="flex flex-col gap-4" @submit.prevent="submit">
    <div class="grid grid-cols-[1fr_90px] gap-3">
      <TextField v-model="form.name" label="Nama layanan" :error="errors.name" />
      <TextField v-model="form.prefix" label="Prefix" placeholder="A" :error="errors.prefix" />
    </div>

    <TextField
      v-model.number="form.default_service_minutes"
      type="number"
      label="Perkiraan lama layanan (menit per orang)"
      :error="errors.default_service_minutes"
    />

    <label class="flex items-center gap-2 text-sm text-slate-700">
      <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600" />
      Layanan aktif (bisa dipilih pelanggan)
    </label>

    <div class="rounded-lg border border-slate-200">
      <button
        type="button"
        class="flex w-full items-center justify-between px-4 py-2.5 text-sm font-medium text-slate-700"
        @click="advanced = !advanced"
      >
        Pengaturan lanjutan
        <span class="text-slate-400">{{ advanced ? '▲' : '▼' }}</span>
      </button>

      <div v-if="advanced" class="grid gap-4 border-t border-slate-200 p-4 sm:grid-cols-2">
        <TextField v-model.number="form.daily_quota" type="number" label="Kuota nomor per hari" :error="errors.daily_quota" />
        <TextField v-model.number="form.max_recalls" type="number" label="Batas panggil ulang" :error="errors.max_recalls" />
        <div class="sm:col-span-2">
          <TextField
            v-model.number="form.priority_interval"
            type="number"
            label="Sisipkan 1 tiket prioritas setiap ... tiket reguler"
            :error="errors.priority_interval"
          />
        </div>
        <TextField
          v-model.number="form.notify_before_count"
          type="number"
          label="Notifikasi saat tersisa (orang)"
          :error="errors.notify_before_count"
        />
        <TextField
          v-model.number="form.notify_before_minutes"
          type="number"
          label="atau sekitar (menit lagi)"
          :error="errors.notify_before_minutes"
        />
        <TextField v-model.number="form.sort_order" type="number" label="Urutan tampil" :error="errors.sort_order" />
      </div>
    </div>

    <div class="flex gap-2">
      <button
        type="submit"
        :disabled="submitting"
        class="rounded-lg bg-brand-600 px-5 py-2.5 font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
      >
        {{ submitting ? 'Menyimpan...' : isEdit ? 'Simpan perubahan' : 'Tambah layanan' }}
      </button>
      <button
        type="button"
        class="rounded-lg border border-slate-300 px-5 py-2.5 font-medium text-slate-700 hover:bg-slate-50"
        @click="emit('cancel')"
      >
        Batal
      </button>
    </div>
  </form>
</template>