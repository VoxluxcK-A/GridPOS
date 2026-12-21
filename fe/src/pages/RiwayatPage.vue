<script setup>
import { computed, onMounted, ref } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import StrukModal from '../components/StrukModal.vue'
import { minta, unduhBerkas } from '../api'
import { rupiah, tanggalHariIni, waktu } from '../utils'

const daftar = ref([])
const meta = ref(null)
const sedangMuat = ref(true)
const sedangUnduh = ref(false)
const pesan = ref('')
const cari = ref('')
const tanggal = ref('')
const struk = ref(null)

const adaFilter = computed(() => cari.value.trim() !== '' || tanggal.value !== '')
const halaman = computed(() => meta.value?.current_page || 1)
const halamanTerakhir = computed(() => meta.value?.last_page || 1)
const totalTransaksi = computed(() => meta.value?.total ?? daftar.value.length)

function ringkasItem(items = []) {
  if (!items.length) return 'Tanpa item'
  return items.map((item) => `${item.quantity}× ${item.name}`).join(', ')
}

function jumlahItem(items = []) {
  return items.reduce((jumlah, item) => jumlah + item.quantity, 0)
}

function filterAktif() {
  const params = new URLSearchParams()
  const kata = cari.value.trim()
  if (kata) params.set('cari', kata)
  if (tanggal.value) params.set('tanggal', tanggal.value)
  return params
}

async function muatRiwayat(keHalaman = 1) {
  sedangMuat.value = true
  pesan.value = ''

  const params = filterAktif()
  params.set('page', String(keHalaman))

  try {
    const hasil = await minta(`/sales?${params.toString()}`)
    daftar.value = hasil.data
    meta.value = hasil.meta
    if (keHalaman > 1) window.scrollTo({ top: 0, behavior: 'smooth' })
  } catch (error) {
    pesan.value = error.message
  } finally {
    sedangMuat.value = false
  }
}

function cariSekarang() {
  muatRiwayat(1)
}

function pakaiHariIni() {
  tanggal.value = tanggalHariIni()
  muatRiwayat(1)
}

function resetFilter() {
  cari.value = ''
  tanggal.value = ''
  muatRiwayat(1)
}

async function unduhCsv() {
  if (sedangUnduh.value || sedangMuat.value || totalTransaksi.value === 0) return

  pesan.value = ''
  sedangUnduh.value = true

  try {
    const query = filterAktif().toString()
    await unduhBerkas(
      `/sales/export${query ? `?${query}` : ''}`,
      `riwayat-penjualan-${tanggalHariIni()}.csv`,
    )
  } catch (error) {
    pesan.value = error.message
  } finally {
    sedangUnduh.value = false
  }
}

onMounted(() => muatRiwayat(1))
</script>

<template>
  <div>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-sm font-semibold text-clay">Catatan jualan</p>
        <h1 class="font-display text-4xl">Riwayat transaksi</h1>
        <p class="mt-1 max-w-xl text-sm text-muted">
          Semua transaksi yang sudah dibayar ada di sini. Klik "Lihat struk" kalau mau cetak ulang.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          class="inline-flex items-center gap-2 rounded-full bg-card px-4 py-2.5 text-sm font-semibold ring-1 ring-line transition hover:bg-cream disabled:cursor-not-allowed disabled:opacity-45"
          :disabled="sedangUnduh || sedangMuat || totalTransaksi === 0"
          @click="unduhCsv"
        >
          <AppIcon
            :name="sedangUnduh ? 'segarkan' : 'unduh'"
            :size="16"
            :class="sedangUnduh ? 'animate-spin' : ''"
          />
          {{ sedangUnduh ? 'Menyiapkan...' : 'Unduh CSV' }}
        </button>
        <RouterLink
          :to="{ name: 'kasir' }"
          class="inline-flex items-center gap-1.5 rounded-full bg-clay px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-clay-dark"
        >
          <AppIcon name="tambah" :size="16" :stroke-width="2.2" />
          Transaksi baru
        </RouterLink>
      </div>
    </div>

    <form
      class="mt-5 grid gap-3 rounded-[1.75rem] border border-line bg-card p-4 shadow-kartu sm:grid-cols-[minmax(0,1fr)_190px_auto] sm:items-end"
      @submit.prevent="cariSekarang"
    >
      <label class="block text-sm font-medium">
        Cari
        <span class="relative mt-1.5 block">
          <span class="pointer-events-none absolute inset-y-0 left-0 grid w-11 place-items-center text-muted">
            <AppIcon name="cari" :size="17" />
          </span>
          <input
            v-model="cari"
            class="field pl-11"
            type="search"
            placeholder="Kode struk, nama kasir, atau catatan..."
          />
        </span>
      </label>

      <div class="text-sm font-medium">
        <div class="flex items-center justify-between gap-2">
          <label for="filter-tanggal">Tanggal</label>
          <button
            type="button"
            class="text-xs font-semibold text-clay underline-offset-2 hover:underline"
            @click="pakaiHariIni"
          >
            Hari ini
          </button>
        </div>
        <input
          id="filter-tanggal"
          v-model="tanggal"
          class="field mt-1.5"
          type="date"
          @change="cariSekarang"
        />
      </div>

      <div class="flex gap-2">
        <button
          type="submit"
          class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-full bg-wood px-5 py-3 text-sm font-semibold text-paper transition hover:bg-wood/90 sm:flex-none"
        >
          <AppIcon name="cari" :size="16" />
          Cari
        </button>
        <button
          v-if="adaFilter"
          type="button"
          class="rounded-full bg-paper px-4 py-3 text-sm font-medium ring-1 ring-line transition hover:bg-cream"
          @click="resetFilter"
        >
          Reset
        </button>
      </div>
    </form>

    <p
      v-if="pesan"
      class="animasi-muncul mt-4 flex items-start gap-2 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-100"
      role="alert"
    >
      <AppIcon name="peringatan" :size="16" class="mt-0.5" />
      <span>{{ pesan }}</span>
    </p>

    <div v-if="sedangMuat" class="mt-5 space-y-3">
      <div v-for="n in 3" :key="n" class="rounded-[1.75rem] border border-line bg-card p-5">
        <div class="flex items-start justify-between gap-4">
          <div class="flex items-start gap-3">
            <div class="skeleton h-10 w-10 rounded-2xl"></div>
            <div class="space-y-2.5">
              <div class="skeleton h-5 w-40 rounded-full"></div>
              <div class="skeleton h-3 w-52 rounded-full"></div>
              <div class="skeleton h-3 w-64 rounded-full"></div>
            </div>
          </div>
          <div class="hidden space-y-2 sm:block">
            <div class="skeleton h-5 w-24 rounded-full"></div>
            <div class="skeleton h-8 w-28 rounded-full"></div>
          </div>
        </div>
      </div>
    </div>

    <div
      v-else-if="daftar.length === 0"
      class="animasi-muncul mt-5 rounded-[1.75rem] border border-dashed border-line bg-card/70 px-6 py-10 text-center"
    >
      <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-paper text-muted ring-1 ring-line">
        <AppIcon :name="adaFilter ? 'cari' : 'riwayat'" :size="22" />
      </span>
      <p class="mt-3 font-display text-2xl">
        {{ adaFilter ? 'Nggak ada transaksi yang cocok.' : 'Belum ada transaksi.' }}
      </p>
      <p class="mt-1.5 text-sm text-muted">
        {{
          adaFilter
            ? 'Coba kata kunci atau tanggal lain, atau reset filternya.'
            : 'Setelah pembayaran pertama di kasir, riwayatnya bakal muncul di sini.'
        }}
      </p>
      <button
        v-if="adaFilter"
        class="mt-4 rounded-full bg-wood px-4 py-2 text-sm font-semibold text-paper transition hover:bg-wood/90"
        type="button"
        @click="resetFilter"
      >
        Reset filter
      </button>
      <RouterLink
        v-else
        :to="{ name: 'kasir' }"
        class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-clay px-4 py-2 text-sm font-semibold text-white transition hover:bg-clay-dark"
      >
        <AppIcon name="panahKiri" :size="15" />
        Ke kasir
      </RouterLink>
    </div>

    <template v-else>
      <p class="mt-4 text-sm text-muted">
        Menampilkan {{ daftar.length }} dari {{ totalTransaksi }} transaksi<span v-if="adaFilter"> yang cocok</span>.
      </p>

      <ul class="mt-3 space-y-3">
        <li
          v-for="(transaksi, index) in daftar"
          :key="transaksi.id"
          class="animasi-kartu rounded-[1.75rem] border border-line bg-card p-4 transition duration-200 hover:border-clay/30 hover:shadow-kartu sm:p-5"
          :style="{ '--urut': Math.min(index, 8) }"
        >
          <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex min-w-0 items-start gap-3">
              <span class="mt-0.5 grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-leaf/10 text-leaf">
                <AppIcon name="riwayat" :size="19" />
              </span>
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                  <p class="font-display text-2xl leading-none">{{ transaksi.kode }}</p>
                  <span class="inline-flex items-center gap-1 rounded-full bg-paper px-2.5 py-1 text-[11px] font-medium text-muted">
                    <AppIcon name="jam" :size="12" />
                    {{ waktu(transaksi.created_at) }}
                  </span>
                </div>
                <p class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted">
                  <span class="inline-flex items-center gap-1">
                    <AppIcon name="pengguna" :size="13" />
                    {{ transaksi.kasir || '-' }}
                  </span>
                  <span class="text-line">•</span>
                  <span class="inline-flex items-center gap-1">
                    <AppIcon name="kotak" :size="13" />
                    {{ jumlahItem(transaksi.items) }} item
                  </span>
                </p>
                <p class="mt-1.5 line-clamp-2 text-sm">{{ ringkasItem(transaksi.items) }}</p>
                <p v-if="transaksi.catatan" class="mt-2 rounded-xl bg-paper px-3 py-1.5 text-sm text-muted">
                  <span class="font-medium text-ink">Catatan:</span> {{ transaksi.catatan }}
                </p>
              </div>
            </div>

            <div class="flex shrink-0 items-center justify-between gap-4 sm:flex-col sm:items-end">
              <div class="sm:text-right">
                <p class="font-display text-xl font-semibold">{{ rupiah(transaksi.total) }}</p>
                <p class="mt-0.5 text-xs text-muted">
                  Bayar {{ rupiah(transaksi.dibayar) }} · Kembali {{ rupiah(transaksi.kembalian) }}
                </p>
              </div>
              <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-full bg-clay px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-clay-dark active:scale-95"
                @click="struk = transaksi"
              >
                <AppIcon name="riwayat" :size="15" />
                Lihat struk
              </button>
            </div>
          </div>
        </li>
      </ul>

      <div v-if="halamanTerakhir > 1" class="mt-5 flex items-center justify-between gap-3">
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-full bg-card px-4 py-2 text-sm font-medium ring-1 ring-line transition hover:bg-cream disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-card"
          :disabled="halaman <= 1"
          @click="muatRiwayat(halaman - 1)"
        >
          <AppIcon name="kiri" :size="16" />
          Sebelumnya
        </button>
        <p class="rounded-full bg-paper px-3 py-1.5 text-xs font-medium text-muted ring-1 ring-line">
          Halaman {{ halaman }} dari {{ halamanTerakhir }}
        </p>
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-full bg-card px-4 py-2 text-sm font-medium ring-1 ring-line transition hover:bg-cream disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-card"
          :disabled="halaman >= halamanTerakhir"
          @click="muatRiwayat(halaman + 1)"
        >
          Berikutnya
          <AppIcon name="kanan" :size="16" />
        </button>
      </div>
    </template>

    <StrukModal v-if="struk" :struk="struk" @tutup="struk = null" />
  </div>
</template>
