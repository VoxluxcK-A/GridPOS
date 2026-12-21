<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from '../components/AppIcon.vue'
import { minta, simpanSesi } from '../api'

const router = useRouter()
const email = ref('kasir@gridpos.test')
const password = ref('password')
const sedangMasuk = ref(false)
const pesan = ref('')

const keunggulan = [
  'Pilih menu & atur keranjang',
  'Kembalian dihitung otomatis',
  'Stok & riwayat rapi tersimpan',
  'Struk siap dicetak kapan aja',
]

async function masuk() {
  pesan.value = ''
  sedangMasuk.value = true

  try {
    const hasil = await minta('/login', {
      method: 'POST',
      body: JSON.stringify({
        email: email.value,
        password: password.value,
      }),
    })

    simpanSesi(hasil.token, hasil.user)
    router.push({ name: 'kasir' })
  } catch (error) {
    pesan.value = error.message
  } finally {
    sedangMasuk.value = false
  }
}
</script>

<template>
  <div class="grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
    <section
      class="relative hidden overflow-hidden bg-wood px-10 py-10 text-paper lg:flex lg:flex-col lg:justify-between xl:px-14"
    >
      <div class="pointer-events-none absolute -top-24 -right-20 h-72 w-72 rounded-full bg-sun/20 blur-3xl"></div>
      <div class="pointer-events-none absolute bottom-0 -left-24 h-72 w-72 rounded-full bg-clay/25 blur-3xl"></div>
      <div class="pointer-events-none absolute inset-0 opacity-[0.07] [background-image:radial-gradient(#fff_1px,transparent_1px)] [background-size:22px_22px]"></div>

      <div class="relative flex items-center gap-3">
        <span class="relative grid h-11 w-11 place-items-center rounded-2xl bg-sun font-display text-2xl font-bold text-wood">
          G
          <span class="absolute right-1.5 bottom-1.5 h-1.5 w-1.5 rounded-full bg-clay"></span>
        </span>
        <span>
          <span class="block font-display text-2xl leading-none">GridPOS</span>
          <span class="mt-1 block text-xs tracking-wide text-paper/60">kasir warung</span>
        </span>
      </div>

      <div class="relative my-10 max-w-xl">
        <span
          class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1.5 text-xs font-medium text-sun backdrop-blur"
        >
          <AppIcon name="kilau" :size="14" />
          POS sederhana buat warung kecil
        </span>
        <h1 class="mt-5 font-display text-4xl leading-[1.1] xl:text-5xl">
          Catat jualan tanpa ribet, bahkan saat jam makan siang.
        </h1>
        <p class="mt-4 max-w-lg text-sm leading-relaxed text-paper/70 sm:text-base">
          Pilih menu, hitung kembalian, stok berkurang sendiri, dan struk langsung siap dicetak. Semua dari satu layar.
        </p>

        <ul class="mt-7 grid gap-3 text-sm text-paper/85 sm:grid-cols-2">
          <li v-for="poin in keunggulan" :key="poin" class="flex items-center gap-2.5">
            <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-sun/20 text-sun">
              <AppIcon name="centang" :size="13" :stroke-width="2.4" />
            </span>
            {{ poin }}
          </li>
        </ul>
      </div>

      <div class="relative flex items-end gap-5">
        <div
          class="w-full max-w-[15rem] rotate-[-2deg] rounded-2xl bg-card p-4 text-ink shadow-2xl ring-1 ring-white/10"
        >
          <div class="flex items-center justify-between text-[10px] font-semibold tracking-[0.18em] text-muted uppercase">
            <span>Struk</span>
            <span>WG-001</span>
          </div>
          <div class="mt-2.5 space-y-1.5 border-t border-dashed border-line pt-2.5 text-xs">
            <div class="flex justify-between gap-3">
              <span>1× Nasi goreng</span>
              <span class="font-medium">Rp 18.000</span>
            </div>
            <div class="flex justify-between gap-3">
              <span>2× Es teh manis</span>
              <span class="font-medium">Rp 10.000</span>
            </div>
          </div>
          <div class="mt-2.5 flex items-center justify-between border-t border-dashed border-line pt-2.5 text-sm font-semibold">
            <span>Total</span>
            <span class="font-display text-lg">Rp 28.000</span>
          </div>
          <div class="mt-2.5 flex items-center justify-between rounded-xl bg-leaf/10 px-2.5 py-1.5 text-[11px] font-semibold text-leaf">
            <span>Tunai · Lunas</span>
            <span>Kembali Rp 22.000</span>
          </div>
        </div>

        <div
          class="mb-2 hidden max-w-xs rounded-2xl border border-white/10 bg-white/5 p-4 text-sm leading-relaxed text-paper/75 backdrop-blur xl:block"
        >
          Yang biasanya dicatat di kertas, sekarang ada di satu layar.
        </div>
      </div>
    </section>

    <section class="flex items-center justify-center px-4 py-10 sm:px-8">
      <div class="w-full max-w-md">
        <form
          class="animasi-muncul rounded-[2.2rem] border border-line bg-card/95 p-6 shadow-lembut sm:p-9"
          @submit.prevent="masuk"
        >
          <div class="flex items-center gap-3 lg:hidden">
            <span class="relative grid h-10 w-10 place-items-center rounded-2xl bg-sun font-display text-xl font-bold text-wood">
              G
              <span class="absolute right-1.5 bottom-1.5 h-1.5 w-1.5 rounded-full bg-clay"></span>
            </span>
            <span>
              <span class="block font-display text-xl leading-none">GridPOS</span>
              <span class="mt-0.5 block text-[11px] text-muted">kasir warung</span>
            </span>
          </div>

          <p class="mt-5 text-sm font-semibold text-clay lg:mt-0">Masuk kasir</p>
          <h2 class="mt-2 font-display text-4xl">Halo, selamat kerja.</h2>
          <p class="mt-2 text-sm leading-relaxed text-muted">
            Pakai akun percobaan di bawah, atau ganti kalau sudah punya akun sendiri.
          </p>

          <label class="mt-6 block text-sm font-medium">
            Email
            <span class="relative mt-1.5 block">
              <span class="pointer-events-none absolute inset-y-0 left-0 grid w-11 place-items-center text-muted">
                <AppIcon name="pengguna" :size="17" />
              </span>
              <input
                v-model="email"
                class="field pl-11"
                type="email"
                autocomplete="username"
                placeholder="nama@warung.test"
                required
              />
            </span>
          </label>

          <label class="mt-4 block text-sm font-medium">
            Kata sandi
            <span class="relative mt-1.5 block">
              <span class="pointer-events-none absolute inset-y-0 left-0 grid w-11 place-items-center text-muted">
                <AppIcon name="gembok" :size="17" />
              </span>
              <input
                v-model="password"
                class="field pl-11"
                type="password"
                autocomplete="current-password"
                placeholder="••••••••"
                required
              />
            </span>
          </label>

          <div
            class="mt-4 flex items-start gap-2.5 rounded-2xl bg-paper/80 px-3.5 py-3 text-xs leading-relaxed text-muted ring-1 ring-line"
          >
            <AppIcon name="kilau" :size="15" class="mt-0.5 text-clay" />
            <span>
              Akun demo sudah terisi otomatis. Tinggal klik
              <span class="font-semibold text-ink">Masuk ke kasir</span>.
            </span>
          </div>

          <p
            v-if="pesan"
            class="mt-4 flex items-start gap-2 rounded-2xl bg-red-50 px-3.5 py-3 text-sm text-red-700 ring-1 ring-red-100"
            role="alert"
          >
            <AppIcon name="peringatan" :size="16" class="mt-0.5" />
            <span>{{ pesan }}</span>
          </p>

          <button
            class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-full bg-clay px-4 py-3.5 font-semibold text-white shadow-[0_16px_28px_-16px_rgba(194,78,36,0.9)] transition hover:bg-clay-dark active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60"
            type="submit"
            :disabled="sedangMasuk"
          >
            <AppIcon
              :name="sedangMasuk ? 'segarkan' : 'panahKanan'"
              :size="17"
              :class="sedangMasuk ? 'animate-spin' : ''"
            />
            {{ sedangMasuk ? 'Sebentar...' : 'Masuk ke kasir' }}
          </button>
        </form>

        <p class="mt-5 text-center text-xs text-muted">GridPOS · dibuat buat warung kecil</p>
      </div>
    </section>
  </div>
</template>
