<script setup>
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
</script>

<template>
  <main class="mx-auto max-w-6xl px-4 py-16">
    <p v-if="auth.isLoggedIn" class="text-sm font-medium text-brand-600">Halo, {{ auth.user.name }}</p>
    <h1 class="mt-2 max-w-2xl text-4xl font-bold tracking-tight text-slate-900">
      Ambil nomor antrean dari mana saja, datang saat giliranmu hampir tiba.
    </h1>
    <p class="mt-4 max-w-xl text-lg text-slate-500">
      Antriku membantu klinik, barbershop, dan layanan kampus mengatur antrean secara realtime.
    </p>
  </main>
</template>