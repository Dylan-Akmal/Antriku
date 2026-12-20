<script setup>
import QRCode from 'qrcode'
import { computed, inject, ref, watch } from 'vue'
import { CATEGORY_LABELS } from '@/lib/labels'

const { location } = inject('ownerLocation')

const baseUrl = (import.meta.env.VITE_PUBLIC_URL || window.location.origin).replace(/\/$/, '')
const publicUrl = computed(() => `${baseUrl}/l/${location.value.slug}`)
const displayUrl = computed(() => `${baseUrl}/display/${location.value.slug}`)

const qrImage = ref('')
const copied = ref('')

const QR_OPTIONS = {
  margin: 1,
  errorCorrectionLevel: 'M',
  color: { dark: '#0f172a', light: '#ffffff' },
}

watch(
  publicUrl,
  async (url) => {
    qrImage.value = await QRCode.toDataURL(url, { ...QR_OPTIONS, width: 600 })
  },
  { immediate: true },
)

async function downloadQr() {
  const link = document.createElement('a')
  link.href = await QRCode.toDataURL(publicUrl.value, { ...QR_OPTIONS, width: 1200, margin: 2 })
  link.download = `qr-${location.value.slug}.png`
  link.click()
}

function printPoster() {
  window.print()
}

async function copy(text, key) {
  try {
    await navigator.clipboard.writeText(text)
    copied.value = key
    setTimeout(() => {
      copied.value = ''
    }, 2000)
  } catch {
    copied.value = ''
  }
}
</script>

<template>
  <div class="grid gap-6 lg:grid-cols-[1fr_360px]">
    <!-- Poster -->
    <section class="print-area mx-auto w-full max-w-md rounded-2xl border border-slate-200 bg-white p-10 text-center shadow-sm">
      <p class="text-sm font-bold uppercase tracking-[0.3em] text-brand-600">Antriku</p>
      <h2 class="mt-3 text-3xl font-bold text-slate-900">{{ location.name }}</h2>
      <p class="mt-1 text-slate-500">{{ CATEGORY_LABELS[location.category] ?? location.category }} · {{ location.city }}</p>

      <img
        v-if="qrImage"
        :src="qrImage"
        :alt="`Kode QR ${location.name}`"
        class="mx-auto mt-8 w-full max-w-[280px]"
      />

      <p class="mt-8 text-2xl font-bold text-slate-900">Scan untuk ambil nomor antrean</p>
      <p class="mt-2 text-slate-600">
        Tanpa aplikasi dan tanpa daftar. Pantau giliranmu dari HP, lalu datang saat hampir dipanggil.
      </p>

      <p class="mt-6 break-all rounded-lg bg-slate-100 px-3 py-2 font-mono text-sm text-slate-700">{{ publicUrl }}</p>
    </section>

    <!-- Aksi -->
    <aside class="flex h-fit flex-col gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <h2 class="text-lg font-semibold text-slate-900">Kode QR</h2>
      <p class="text-sm text-slate-500">
        Cetak poster ini dan tempel di pintu masuk atau meja depan. Pelanggan cukup scan untuk mengambil nomor.
      </p>

      <button
        type="button"
        class="rounded-lg bg-brand-600 py-2.5 font-semibold text-white hover:bg-brand-700"
        @click="printPoster"
      >
        Cetak poster
      </button>
      <button
        type="button"
        class="rounded-lg border border-slate-300 py-2.5 font-medium text-slate-700 hover:bg-slate-50"
        @click="downloadQr"
      >
        Unduh QR (PNG)
      </button>

      <div class="border-t border-slate-100 pt-4">
        <p class="text-sm font-medium text-slate-700">Halaman ambil nomor</p>
        <div class="mt-1 flex items-center gap-2">
          <span class="flex-1 truncate font-mono text-xs text-slate-500">{{ publicUrl }}</span>
          <button type="button" class="text-sm font-medium text-brand-600 hover:underline" @click="copy(publicUrl, 'public')">
            {{ copied === 'public' ? 'Tersalin' : 'Salin' }}
          </button>
        </div>
      </div>

      <div>
        <p class="text-sm font-medium text-slate-700">Layar display TV</p>
        <div class="mt-1 flex items-center gap-2">
          <span class="flex-1 truncate font-mono text-xs text-slate-500">{{ displayUrl }}</span>
          <button type="button" class="text-sm font-medium text-brand-600 hover:underline" @click="copy(displayUrl, 'display')">
            {{ copied === 'display' ? 'Tersalin' : 'Salin' }}
          </button>
        </div>
      </div>

      <p v-if="baseUrl.includes('localhost')" class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
        Alamat masih <span class="font-mono">localhost</span>, jadi QR ini belum bisa dibuka dari HP lain.
        Isi <span class="font-mono">VITE_PUBLIC_URL</span> setelah web online.
      </p>
    </aside>
  </div>
</template>