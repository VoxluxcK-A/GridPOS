<script setup>
import { onMounted, onUnmounted } from 'vue'
import AppIcon from './AppIcon.vue'
import { rupiah, waktu } from '../utils'

defineProps({
  struk: {
    type: Object,
    required: true,
  },
})

const emit = defineEmits(['tutup'])

function cetak() {
  window.print()
}

function tombolEsc(event) {
  if (event.key === 'Escape') emit('tutup')
}

onMounted(() => window.addEventListener('keydown', tombolEsc))
onUnmounted(() => window.removeEventListener('keydown', tombolEsc))
</script>

<template>
  <div
    class="animasi-pudar fixed inset-0 z-30 grid place-items-center overflow-y-auto bg-wood/55 px-4 py-6 backdrop-blur-sm"
    role="dialog"
    aria-modal="true"
    aria-labelledby="judul-struk"
    @click.self="emit('tutup')"
  >
    <div class="animasi-pop area-struk w-full max-w-sm rounded-[2rem] bg-card p-6 shadow-2xl ring-1 ring-line">
      <div class="flex items-center justify-center gap-2">
        <span class="grid h-9 w-9 place-items-center rounded-full bg-leaf/10 text-leaf">
          <AppIcon name="centang" :size="18" :stroke-width="2.2" />
        </span>
        <span class="rounded-full bg-leaf/10 px-2.5 py-1 text-[11px] font-semibold text-leaf">Lunas</span>
      </div>

      <p class="mt-2.5 text-center text-[11px] font-semibold tracking-[0.25em] text-muted uppercase">Warung Grid</p>
      <h2 id="judul-struk" class="mt-1 text-center font-display text-3xl">Struk {{ struk.kode }}</h2>
      <p class="mt-1 text-center text-xs text-muted">
        {{ waktu(struk.created_at) }}<span v-if="struk.kasir"> · {{ struk.kasir }}</span>
      </p>

      <ul class="mt-5 space-y-2.5 border-t border-dashed border-line pt-4 text-sm">
        <li v-for="item in struk.items" :key="item.id" class="flex justify-between gap-3">
          <div class="min-w-0">
            <p><span class="font-semibold">{{ item.quantity }}×</span> {{ item.name }}</p>
            <p class="text-[11px] text-muted">@ {{ rupiah(item.price) }}</p>
          </div>
          <p class="shrink-0 font-medium whitespace-nowrap">{{ rupiah(item.subtotal) }}</p>
        </li>
      </ul>

      <div class="mt-4 space-y-1.5 border-t border-dashed border-line pt-4 text-sm">
        <div class="flex justify-between text-base font-semibold">
          <span>Total</span>
          <span>{{ rupiah(struk.total) }}</span>
        </div>
        <div class="flex justify-between text-muted">
          <span>Dibayar</span>
          <span class="font-medium text-ink">{{ rupiah(struk.dibayar) }}</span>
        </div>
        <div class="flex justify-between text-muted">
          <span>Kembalian</span>
          <span class="font-medium text-ink">{{ rupiah(struk.kembalian) }}</span>
        </div>
      </div>

      <p
        v-if="struk.catatan"
        class="mt-3 rounded-2xl border border-dashed border-line bg-paper/70 px-3.5 py-2.5 text-xs leading-relaxed text-muted"
      >
        <span class="font-semibold text-ink">Catatan:</span> {{ struk.catatan }}
      </p>

      <div class="mt-4 flex items-center justify-center gap-1.5 text-xs text-muted">
        <AppIcon name="kilau" :size="13" class="text-clay" />
        <span>Makasih sudah belanja. Mampir lagi, ya!</span>
      </div>

      <div class="tanpa-cetak mt-5 grid grid-cols-2 gap-2">
        <button
          class="inline-flex items-center justify-center gap-1.5 rounded-full bg-paper px-3 py-2.5 text-sm font-semibold ring-1 ring-line transition hover:bg-cream"
          type="button"
          @click="cetak"
        >
          <AppIcon name="cetak" :size="15" />
          Cetak
        </button>
        <button
          class="inline-flex items-center justify-center gap-1.5 rounded-full bg-clay px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-clay-dark"
          type="button"
          @click="emit('tutup')"
        >
          <AppIcon name="tutup" :size="15" />
          Tutup
        </button>
      </div>
    </div>
  </div>
</template>
