<script setup>
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
</script>

<template>
  <main class="mx-auto max-w-6xl px-4 py-10">
    <h1 class="text-2xl font-bold text-slate-900">Panel Pemilik</h1>
    <p class="mt-1 text-slate-500">Halo {{ auth.user.name }}. Pengelolaan tempat dibuat di langkah 8.6.</p>
  </main>
</template>