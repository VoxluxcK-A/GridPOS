<script setup>
import { useRouter } from 'vue-router'
import AppIcon from '../components/AppIcon.vue'

const router = useRouter()
</script>

<template>
  <div
    class="animasi-muncul mx-auto flex max-w-xl flex-col items-center rounded-[2rem] border border-line bg-card px-6 py-12 text-center shadow-lembut sm:px-10"
  >
    <span class="grid h-16 w-16 place-items-center rounded-3xl bg-sun/25 text-wood">
      <AppIcon name="cari" :size="28" />
    </span>
    <p class="mt-5 text-sm font-semibold tracking-[0.2em] text-clay uppercase">404</p>
    <h1 class="mt-2 font-display text-4xl">Halaman ini nggak ada di rak.</h1>
    <p class="mt-3 max-w-md text-sm leading-relaxed text-muted">
      Mungkin alamatnya salah ketik, atau halamannya sudah dipindah. Tenang, catatan jualanmu tetap aman.
    </p>
    <button
      type="button"
      class="mt-6 inline-flex items-center gap-2 rounded-full bg-clay px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-clay-dark active:scale-95"
      @click="router.push({ name: 'kasir' })"
    >
      <AppIcon name="panahKiri" :size="16" />
      Balik ke kasir
    </button>
  </div>
</template>
