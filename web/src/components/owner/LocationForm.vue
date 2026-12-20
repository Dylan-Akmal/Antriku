<script setup>
import { reactive, watch } from 'vue'
import TextField from '@/components/ui/TextField.vue'
import { CATEGORY_LABELS } from '@/lib/labels'

const props = defineProps({
  initial: { type: Object, default: () => ({}) },
  errors: { type: Object, default: () => ({}) },
  submitting: { type: Boolean, default: false },
  submitLabel: { type: String, default: 'Simpan' },
})

const emit = defineEmits(['submit'])

const form = reactive({
  name: '',
  category: 'clinic',
  address: '',
  city: '',
  unit_label: 'Loket',
})

watch(
  () => props.initial,
  (value) => {
    Object.assign(form, {
      name: value.name ?? '',
      category: value.category ?? 'clinic',
      address: value.address ?? '',
      city: value.city ?? '',
      unit_label: value.unit_label ?? 'Loket',
    })
  },
  { immediate: true },
)

const categories = Object.entries(CATEGORY_LABELS)
</script>

<template>
  <form class="flex flex-col gap-4" @submit.prevent="emit('submit', { ...form })">
    <TextField v-model="form.name" label="Nama tempat" :error="errors.name" />

    <div>
      <label for="location-category" class="mb-1 block text-sm font-medium text-slate-700">Kategori</label>
      <select
        id="location-category"
        v-model="form.category"
        class="w-full rounded-lg border bg-white px-3 py-2 outline-none focus:ring-4"
        :class="errors.category
          ? 'border-red-400 focus:ring-red-100'
          : 'border-slate-300 focus:border-brand-500 focus:ring-brand-100'"
      >
        <option v-for="[value, label] in categories" :key="value" :value="value">{{ label }}</option>
      </select>
      <p v-if="errors.category" class="mt-1 text-sm text-red-600">{{ errors.category }}</p>
    </div>

    <TextField v-model="form.address" label="Alamat" autocomplete="street-address" :error="errors.address" />

    <div class="grid gap-4 sm:grid-cols-2">
      <TextField v-model="form.city" label="Kota" autocomplete="address-level2" :error="errors.city" />
      <div>
        <TextField v-model="form.unit_label" label="Sebutan unit layanan" :error="errors.unit_label" />
        <p class="mt-1 text-xs text-slate-400">Misalnya Loket, Kursi, Meja, atau Ruang.</p>
      </div>
    </div>

    <div>
      <button
        type="submit"
        :disabled="submitting"
        class="rounded-lg bg-brand-600 px-5 py-2.5 font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
      >
        {{ submitting ? 'Menyimpan...' : submitLabel }}
      </button>
    </div>
  </form>
</template>