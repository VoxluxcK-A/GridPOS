<script setup>
import { computed, onMounted, ref } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import StrukModal from '../components/StrukModal.vue'
import { minta } from '../api'
import { rupiah, rupiahSingkat, waktu } from '../utils'

const ringkasan = ref(null)
const transaksi = ref([])
const sedangMuat = ref(true)
const pesan = ref('')
const struk = ref(null)

const maksOmzet = computed(() => {
  const daftar = ringkasan.value?.tren || []
  return Math.max(...daftar.map((hari) => hari.omzet), 0)
})

const totalTren = computed(() =>
  (ringkasan.value?.tren || []).reduce((jumlah, hari) => jumlah + hari.omzet, 0),
)

const rataHarian = computed(() => {
  const daftar = ringkasan.value?.tren || []
  return daftar.length ? Math.round(totalTren.value / daftar.length) : 0
})

const adaPenjualanTren = computed(() => maksOmzet.value > 0)

function tinggiBar(nilai) {
  if (!maksOmzet.value || nilai <= 0) return 3
  return Math.max(7, Math.round((nilai / maksOmzet.value) * 100))
}

function labelHari(tanggal) {
  return new Intl.DateTimeFormat('id-ID', { weekday: 'short' }).format(new Date(`${tanggal}T00:00:00`))
}

function tooltipHari(hari) {
  const nama = new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'short',
  }).format(new Date(`${hari.tanggal}T00:00:00`))

  return `${nama}: ${rupiah(hari.omzet)} dari ${hari.transaksi} transaksi`
}

function kelasBar(hari, index) {
  if (hari.omzet <= 0) return 'bg-line/80'
  if (index === ringkasan.value.tren.length - 1) return 'bg-gradient-to-t from-clay to-[#e07a3f]'
  return 'bg-gradient-to-t from-wood/75 to-wood/40 group-hover:from-clay group-hover:to-[#e07a3f]'
}

function jumlahItem(items = []) {
  return items.reduce((jumlah, item) => jumlah + item.quantity, 0)
}

async function muatRingkasan() {
  sedangMuat.value = true
  pesan.value = ''

  try {
    const [hasilRingkasan, hasilSales] = await Promise.all([
      minta('/ringkasan'),
      minta('/sales?page=1'),
    ])

    ringkasan.value = hasilRingkasan
    transaksi.value = hasilSales.data.slice(0, 5)
  } catch (error) {
    pesan.value = error.message
  } finally {
    sedangMuat.value = false
  }
}

onMounted(muatRingkasan)
</script>

<template>
  <div>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-sm font-semibold text-clay">Papan pantau</p>
        <h1 class="font-display text-4xl">Ringkasan penjualan</h1>
        <p class="mt-1 max-w-xl text-sm text-muted">
          Lihat gimana jualan hari ini dan beberapa hari terakhir. Datanya langsung dari kasir.
        </p>
      </div>
      <button
        type="button"
        class="inline-flex w-fit items-center gap-2 rounded-full bg-card px-4 py-2.5 text-sm font-semibold ring-1 ring-line transition hover:bg-cream disabled:opacity-50"
        :disabled="sedangMuat"
        @click="muatRingkasan"
      >
        <AppIcon name="segarkan" :size="16" :class="sedangMuat ? 'animate-spin' : ''" />
        {{ sedangMuat ? 'Memuat...' : 'Muat ulang' }}
      </button>
    </div>

    <p
      v-if="pesan"
      class="animasi-muncul mt-4 flex items-start gap-2 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-100"
      role="alert"
    >
      <AppIcon name="peringatan" :size="16" class="mt-0.5" />
      <span>{{ pesan }}</span>
    </p>

    <div v-if="sedangMuat && !ringkasan" class="mt-5 space-y-4">
      <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="skeleton h-40 rounded-[2rem] sm:col-span-2"></div>
        <div class="skeleton h-40 rounded-[2rem]"></div>
        <div class="skeleton h-40 rounded-[2rem]"></div>
      </div>
      <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="space-y-4">
          <div class="skeleton h-80 rounded-[2rem]"></div>
          <div class="skeleton h-56 rounded-[2rem]"></div>
        </div>
        <div class="skeleton h-72 rounded-[2rem]"></div>
      </div>
    </div>

    <template v-if="ringkasan">
      <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="relative overflow-hidden rounded-[2rem] bg-wood p-5 text-paper shadow-lembut sm:col-span-2 sm:p-6">
          <div class="pointer-events-none absolute -top-12 -right-10 h-44 w-44 rounded-full bg-sun/20 blur-2xl"></div>
          <div class="pointer-events-none absolute right-20 -bottom-16 h-36 w-36 rounded-full bg-clay/30 blur-2xl"></div>

          <div class="relative">
            <div class="flex items-start justify-between gap-3">
              <p class="text-[11px] font-semibold tracking-[0.2em] text-sun uppercase">Omzet hari ini</p>
              <span class="grid h-10 w-10 place-items-center rounded-2xl bg-white/10 text-sun">
                <AppIcon name="banknote" :size="20" />
              </span>
            </div>
            <p class="mt-3 font-display text-4xl leading-none font-semibold sm:text-5xl">
              {{ rupiah(ringkasan.omzet) }}
            </p>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
              <p class="text-sm text-paper/70">{{ ringkasan.tanggal }}</p>
              <span
                class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-paper/85"
              >
                <AppIcon name="kasir" :size="13" />
                {{ ringkasan.total_transaksi }} transaksi
              </span>
            </div>
          </div>
        </div>

        <div class="rounded-[2rem] border border-line bg-card p-5 shadow-kartu">
          <div class="flex items-start justify-between gap-2">
            <p class="text-[11px] font-semibold tracking-[0.12em] text-muted uppercase">Transaksi</p>
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-clay/10 text-clay">
              <AppIcon name="riwayat" :size="17" />
            </span>
          </div>
          <p class="mt-3 font-display text-4xl leading-none">{{ ringkasan.total_transaksi }}</p>
          <p class="mt-2 text-sm text-muted">{{ ringkasan.item_terjual }} item terjual</p>
        </div>

        <div class="rounded-[2rem] border border-line bg-card p-5 shadow-kartu">
          <div class="flex items-start justify-between gap-2">
            <p class="text-[11px] font-semibold tracking-[0.12em] text-muted uppercase">Rata-rata / transaksi</p>
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-leaf/10 text-leaf">
              <AppIcon name="tren" :size="17" />
            </span>
          </div>
          <p class="mt-3 font-display text-4xl leading-none">{{ rupiah(ringkasan.rata_rata) }}</p>
          <p class="mt-2 text-sm text-muted">{{ ringkasan.menu_aktif }} menu aktif dijual</p>
        </div>
      </div>

      <div class="mt-4 grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="space-y-4">
          <section class="rounded-[2rem] border border-line bg-card p-5 shadow-kartu sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
              <div>
                <p class="text-xs font-semibold tracking-wide text-clay uppercase">Tren 7 hari</p>
                <h2 class="mt-1 font-display text-3xl">Omzet mingguan</h2>
              </div>
              <div class="rounded-2xl bg-paper px-4 py-2.5 text-right ring-1 ring-line">
                <p class="text-[11px] font-medium text-muted">Total 7 hari</p>
                <p class="font-semibold">{{ rupiah(totalTren) }}</p>
                <p class="mt-0.5 text-[11px] text-muted">Rata-rata {{ rupiahSingkat(rataHarian) }} / hari</p>
              </div>
            </div>

            <div class="relative mt-7 h-52">
              <div
                class="pointer-events-none absolute inset-x-0 top-0 bottom-6 flex flex-col justify-between"
                aria-hidden="true"
              >
                <span class="border-t border-dashed border-line/80"></span>
                <span class="border-t border-dashed border-line/80"></span>
                <span class="border-t border-dashed border-line/80"></span>
                <span class="border-t border-line"></span>
              </div>

              <div class="relative flex h-full items-end gap-2 sm:gap-3">
                <div
                  v-for="(hari, index) in ringkasan.tren"
                  :key="hari.tanggal"
                  class="group flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2"
                  :title="tooltipHari(hari)"
                >
                  <div class="relative flex w-full flex-1 items-end justify-center">
                    <span
                      v-if="hari.omzet > 0"
                      class="pointer-events-none absolute left-1/2 z-10 -translate-x-1/2 rounded-full bg-wood px-2 py-0.5 text-[10px] font-semibold whitespace-nowrap text-paper opacity-0 shadow-lg transition-opacity group-hover:opacity-100"
                      :style="{ bottom: `calc(${tinggiBar(hari.omzet)}% + 0.4rem)` }"
                    >
                      {{ rupiahSingkat(hari.omzet) }}
                    </span>
                    <div
                      class="animasi-batang w-full max-w-9 rounded-t-xl transition-colors sm:max-w-10"
                      :class="kelasBar(hari, index)"
                      :style="{ height: tinggiBar(hari.omzet) + '%', '--urut': index }"
                    ></div>
                  </div>
                  <span
                    class="h-4 text-xs leading-4"
                    :class="index === ringkasan.tren.length - 1 ? 'font-semibold text-clay' : 'text-muted'"
                  >
                    {{ labelHari(hari.tanggal) }}
                  </span>
                </div>
              </div>
            </div>

            <p
              v-if="!adaPenjualanTren"
              class="mt-4 rounded-2xl border border-dashed border-line bg-paper/50 px-4 py-3 text-sm text-muted"
            >
              Belum ada penjualan dalam 7 hari terakhir. Yuk mulai catat transaksi pertama di kasir.
            </p>
            <p v-else class="mt-4 text-xs text-muted">
              Batang berwarna paling kanan itu hari ini. Arahkan kursor ke batang buat lihat nominalnya.
            </p>
          </section>

          <section class="rounded-[2rem] border border-line bg-card p-5 shadow-kartu sm:p-6">
            <div class="flex items-center justify-between gap-3">
              <div>
                <p class="text-xs font-semibold tracking-wide text-leaf uppercase">Barusan terjadi</p>
                <h2 class="mt-1 font-display text-3xl">Transaksi terbaru</h2>
              </div>
              <RouterLink
                :to="{ name: 'riwayat' }"
                class="inline-flex items-center gap-1 text-sm font-semibold text-clay hover:underline"
              >
                Lihat semua
                <AppIcon name="panahKanan" :size="15" />
              </RouterLink>
            </div>

            <div
              v-if="transaksi.length === 0"
              class="mt-4 rounded-2xl border border-dashed border-line bg-paper/50 px-4 py-6 text-center"
            >
              <span class="mx-auto grid h-11 w-11 place-items-center rounded-full bg-card text-muted ring-1 ring-line">
                <AppIcon name="riwayat" :size="19" />
              </span>
              <p class="mt-3 text-sm text-muted">
                Belum ada transaksi. Setelah kasir menyimpan pembayaran, daftarnya muncul di sini.
              </p>
            </div>

            <ul v-else class="mt-4 divide-y divide-line">
              <li
                v-for="item in transaksi"
                :key="item.id"
                class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
              >
                <div class="flex min-w-0 items-center gap-3">
                  <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-paper text-muted ring-1 ring-line">
                    <AppIcon name="riwayat" :size="16" />
                  </span>
                  <div class="min-w-0">
                    <p class="font-semibold">{{ item.kode }}</p>
                    <p class="text-xs text-muted">
                      {{ waktu(item.created_at) }} · {{ jumlahItem(item.items) }} item · Oleh {{ item.kasir || '-' }}
                    </p>
                  </div>
                </div>
                <div class="flex items-center gap-3">
                  <p class="text-sm font-semibold">{{ rupiah(item.total) }}</p>
                  <button
                    type="button"
                    class="rounded-full bg-paper px-3 py-1.5 text-xs font-semibold ring-1 ring-line transition hover:bg-cream"
                    @click="struk = item"
                  >
                    Struk
                  </button>
                </div>
              </li>
            </ul>
          </section>
        </div>

        <aside class="space-y-4">
          <section class="rounded-[2rem] border border-line bg-card p-5 shadow-kartu sm:p-6">
            <div class="flex items-start justify-between gap-3">
              <div>
                <p class="text-xs font-semibold tracking-wide text-clay uppercase">Perlu restok</p>
                <h2 class="mt-1 font-display text-3xl">Stok menipis</h2>
              </div>
              <span
                class="rounded-full px-2.5 py-1 text-xs font-semibold"
                :class="ringkasan.stok_menipis.length ? 'bg-clay/10 text-clay' : 'bg-leaf/10 text-leaf'"
              >
                {{ ringkasan.stok_menipis.length }} menu
              </span>
            </div>

            <div
              v-if="ringkasan.stok_menipis.length === 0"
              class="mt-4 rounded-2xl border border-dashed border-line bg-leaf/5 px-4 py-5 text-center"
            >
              <span class="mx-auto grid h-10 w-10 place-items-center rounded-full bg-leaf/10 text-leaf">
                <AppIcon name="centang" :size="18" :stroke-width="2.2" />
              </span>
              <p class="mt-2.5 text-sm text-muted">Aman, semua menu aktif stoknya masih di atas 5.</p>
            </div>

            <ul v-else class="mt-4 space-y-2">
              <li
                v-for="menu in ringkasan.stok_menipis"
                :key="menu.id"
                class="flex items-center justify-between gap-3 rounded-2xl bg-paper/70 px-3 py-2.5 ring-1 ring-line/60"
              >
                <span class="flex min-w-0 items-center gap-2.5">
                  <span
                    class="grid h-8 w-8 shrink-0 place-items-center rounded-xl"
                    :class="menu.quantity <= 0 ? 'bg-red-100 text-red-700' : 'bg-clay/10 text-clay'"
                  >
                    <AppIcon :name="menu.quantity <= 0 ? 'tutup' : 'peringatan'" :size="15" />
                  </span>
                  <span class="min-w-0 truncate text-sm font-medium">{{ menu.name }}</span>
                </span>
                <span
                  class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                  :class="menu.quantity <= 0 ? 'bg-red-100 text-red-700' : 'bg-clay/10 text-clay'"
                >
                  {{ menu.quantity <= 0 ? 'Habis' : `Sisa ${menu.quantity}` }}
                </span>
              </li>
            </ul>

            <RouterLink
              :to="{ name: 'menu' }"
              class="mt-4 inline-flex w-full items-center justify-center gap-1.5 rounded-full bg-wood px-4 py-2.5 text-sm font-semibold text-paper transition hover:bg-wood/90"
            >
              Atur stok di menu
              <AppIcon name="panahKanan" :size="15" />
            </RouterLink>
          </section>
        </aside>
      </div>
    </template>

    <StrukModal v-if="struk" :struk="struk" @tutup="struk = null" />
  </div>
</template>
