<script setup>
import { RouterLink, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

const roleLabels = {
  owner: 'Pemilik',
  staff: 'Petugas',
  customer: 'Pelanggan',
}

async function logout() {
  await auth.logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <header class="border-b border-slate-200 bg-white">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4">
      <RouterLink to="/" class="flex items-center gap-2 text-xl font-bold text-brand-700">
        <span class="grid h-8 w-8 place-items-center rounded-lg bg-brand-600 text-sm text-white">A</span>
        Antriku
      </RouterLink>

      <nav class="flex items-center gap-3 text-sm">
        <template v-if="auth.isLoggedIn">
          <RouterLink
            v-if="auth.role === 'owner'"
            :to="{ name: 'owner-home' }"
            class="font-medium text-slate-600 hover:text-brand-700"
          >
            Panel Pemilik
          </RouterLink>
          <RouterLink
            v-if="auth.role === 'staff'"
            :to="{ name: 'staff-home' }"
            class="font-medium text-slate-600 hover:text-brand-700"
          >
            Meja Petugas
          </RouterLink>

          <span class="hidden text-slate-500 sm:inline">
            {{ auth.user.name }} · {{ roleLabels[auth.role] }}
          </span>

          <button
            type="button"
            class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50"
            @click="logout"
          >
            Keluar
          </button>
        </template>

        <template v-else>
          <RouterLink :to="{ name: 'login' }" class="font-medium text-slate-600 hover:text-brand-700">
            Masuk
          </RouterLink>
          <RouterLink
            :to="{ name: 'register' }"
            class="rounded-lg bg-brand-600 px-3 py-1.5 font-medium text-white hover:bg-brand-700"
          >
            Daftar
          </RouterLink>
        </template>
      </nav>
    </div>
  </header>
</template>