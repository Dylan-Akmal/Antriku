<script setup>
import { RouterLink } from 'vue-router'
</script>

<template>
  <main class="mx-auto flex max-w-md flex-col items-center gap-4 px-4 py-24 text-center">
    <p class="text-6xl font-bold text-brand-600">404</p>
    <h1 class="text-xl font-semibold text-slate-900">Halaman tidak ditemukan</h1>
    <RouterLink to="/" class="font-medium text-brand-600 hover:underline">Kembali ke beranda</RouterLink>
  </main>
</template>