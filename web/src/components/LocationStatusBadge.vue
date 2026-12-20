<script setup>
import { computed } from 'vue'

const props = defineProps({
  location: { type: Object, required: true },
})

const status = computed(() => {
  if (props.location.is_paused) {
    return { label: 'Dijeda', classes: 'bg-amber-100 text-amber-800' }
  }

  if (props.location.is_open_now) {
    return { label: 'Buka', classes: 'bg-emerald-100 text-emerald-700' }
  }

  return { label: 'Tutup', classes: 'bg-slate-200 text-slate-600' }
})
</script>

<template>
  <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="status.classes">
    {{ status.label }}
  </span>
</template>