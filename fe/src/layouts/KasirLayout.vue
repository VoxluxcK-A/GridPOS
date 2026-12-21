<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppIcon from '../components/AppIcon.vue'
import { ambilUser, hapusSesi, minta } from '../api'

const route = useRoute()
const router = useRouter()
const user = computed(() => ambilUser())
const inisial = computed(() => (user.value?.name || 'Kasir').trim().charAt(0).toUpperCase())

const tautan = [
  { name: 'kasir', label: 'Kasir', ikon: 'kasir' },
  { name: 'menu', label: 'Menu', ikon: 'menu' },
  { name: 'riwayat', label: 'Riwayat', ikon: 'riwayat' },
  { name: 'ringkasan', label: 'Ringkasan', ikon: 'ringkasan' },
]

async function keluar() {
  try {
    await minta('/logout', { method: 'POST' })
  } catch {
    // Sesi di server bisa saja sudah habis. Yang di browser tetap dibersihkan.
  }

  hapusSesi()
  router.push({ name: 'masuk' })
}
</script>

<template>
  <div class="min-h-screen">
    <header
      class="sticky top-0 z-20 border-b border-white/10 bg-wood/95 text-paper shadow-[0_14px_30px_-22px_rgba(43,33,24,0.8)] backdrop-blur-md"
    >
      <div class="mx-auto max-w-6xl px-4 py-3">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:gap-5">
          <div class="flex items-center justify-between gap-3 lg:order-1">
            <RouterLink to="/" class="group flex items-center gap-2.5" aria-label="GridPOS, kembali ke kasir">
              <span
                class="relative grid h-10 w-10 place-items-center rounded-2xl bg-sun font-display text-xl font-bold text-wood shadow-inner transition-transform group-hover:-rotate-3"
              >
                G
                <span class="absolute right-1.5 bottom-1.5 h-1.5 w-1.5 rounded-full bg-clay"></span>
              </span>
              <span>
                <span class="block font-display text-xl leading-none tracking-tight">GridPOS</span>
                <span class="mt-0.5 block text-[11px] tracking-wide text-paper/60">kasir warung</span>
              </span>
            </RouterLink>

            <div class="flex items-center gap-2 lg:hidden">
              <span
                class="grid h-8 w-8 place-items-center rounded-full bg-white/10 font-display text-xs font-semibold text-sun"
              >
                {{ inisial }}
              </span>
              <button
                class="grid h-9 w-9 place-items-center rounded-full bg-white/10 text-paper/85 transition hover:bg-clay hover:text-white"
                type="button"
                aria-label="Keluar"
                title="Keluar"
                @click="keluar"
              >
                <AppIcon name="keluar" :size="16" />
              </button>
            </div>
          </div>

          <nav class="tanpa-scrollbar -mx-1 flex gap-1 overflow-x-auto px-1 lg:order-2 lg:flex-1 lg:justify-center">
            <RouterLink
              v-for="item in tautan"
              :key="item.name"
              :to="{ name: item.name }"
              class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-2 text-sm font-medium whitespace-nowrap transition"
              :class="
                route.name === item.name
                  ? 'bg-paper text-wood shadow-sm'
                  : 'text-paper/75 hover:bg-white/10 hover:text-paper'
              "
            >
              <AppIcon :name="item.ikon" :size="16" />
              {{ item.label }}
            </RouterLink>
          </nav>

          <div class="hidden items-center gap-2.5 lg:order-3 lg:flex">
            <span
              class="grid h-9 w-9 place-items-center rounded-full bg-white/10 font-display text-sm font-semibold text-sun"
            >
              {{ inisial }}
            </span>
            <span class="hidden leading-tight xl:block">
              <span class="block max-w-[130px] truncate text-sm font-medium">{{ user?.name || 'Kasir' }}</span>
              <span class="block text-[11px] text-paper/55">Kasir aktif</span>
            </span>
            <button
              class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 text-xs font-semibold text-paper/85 transition hover:bg-clay hover:text-white"
              type="button"
              @click="keluar"
            >
              <AppIcon name="keluar" :size="14" />
              Keluar
            </button>
          </div>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6 sm:py-8">
      <RouterView v-slot="{ Component, route: halaman }">
        <Transition name="halaman" mode="out-in">
          <component :is="Component" :key="halaman.name" />
        </Transition>
      </RouterView>
    </main>
  </div>
</template>
