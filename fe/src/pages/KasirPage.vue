<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import StrukModal from '../components/StrukModal.vue'
import { minta } from '../api'
import { gayaKategori } from '../kategori'
import { angkaRibuan, hanyaAngka, rupiah } from '../utils'

const KUNCI_KERANJANG = 'gridpos_keranjang'

const menu = ref([])
const sedangMuat = ref(true)
const sedangBayar = ref(false)
const pesan = ref('')
const cari = ref('')
const jenis = ref('Semua')
const keranjang = ref([])
const dibayar = ref('')
const catatan = ref('')
const struk = ref(null)
const panelKeranjang = ref(null)
let sudahDipulihkan = false

const jenisMenu = ['Semua', 'Makanan', 'Minuman', 'Camilan']
const uangCepat = [20000, 50000, 100000]

const tampilan = computed(() => {
  const kata = cari.value.trim().toLowerCase()

  return menu.value.filter((item) => {
    const cocokJenis = jenis.value === 'Semua' || item.category === jenis.value
    const cocokNama = item.name.toLowerCase().includes(kata)
    return cocokJenis && cocokNama
  })
})

const hitunganJenis = computed(() => {
  const hitung = { Semua: menu.value.length }
  for (const nama of ['Makanan', 'Minuman', 'Camilan']) {
    hitung[nama] = menu.value.filter((item) => item.category === nama).length
  }
  return hitung
})

const menuTipis = computed(() => menu.value.filter((item) => item.quantity <= 5).length)
const total = computed(() => keranjang.value.reduce((jumlah, item) => jumlah + item.price * item.qty, 0))
const jumlahItem = computed(() => keranjang.value.reduce((jumlah, item) => jumlah + item.qty, 0))
const uang = computed(() => Number(dibayar.value) || 0)
const kembalian = computed(() => uang.value - total.value)
const bolehBayar = computed(
  () => keranjang.value.length > 0 && uang.value >= total.value && !sedangBayar.value,
)

const panelKembalian = computed(() => {
  if (uang.value === 0) {
    return { kelas: 'border border-dashed border-line bg-paper/50 text-muted', ikon: 'info' }
  }

  if (kembalian.value < 0) {
    return { kelas: 'bg-clay/10 text-clay ring-1 ring-clay/15', ikon: 'peringatan' }
  }

  return { kelas: 'bg-leaf/10 text-leaf ring-1 ring-leaf/15', ikon: 'centang' }
})

function diKeranjang(item) {
  return keranjang.value.find((baris) => baris.id === item.id)?.qty || 0
}

function sisa(item) {
  const ada = keranjang.value.find((baris) => baris.id === item.id)
  return item.quantity - (ada?.qty || 0)
}

function bisaNaik(item) {
  const sumber = menu.value.find((menuItem) => menuItem.id === item.id)
  return Boolean(sumber) && sisa(sumber) > 0
}

function labelStok(item) {
  if (item.quantity <= 0) return 'Habis'
  if (item.quantity <= 5) return `Sisa ${item.quantity}`
  return `Stok ${item.quantity}`
}

function kelasStok(item) {
  if (item.quantity <= 0) return 'bg-red-100 text-red-700'
  if (item.quantity <= 5) return 'bg-clay/10 text-clay'
  return 'bg-paper text-muted ring-1 ring-line'
}

function labelTombol(item) {
  if (item.quantity <= 0) return 'Habis'
  if (sisa(item) <= 0) return 'Maksimal'
  return 'Tambah'
}

function resetPencarian() {
  cari.value = ''
  jenis.value = 'Semua'
}

function tambah(item) {
  if (sisa(item) <= 0) return

  const ada = keranjang.value.find((baris) => baris.id === item.id)
  if (ada) {
    ada.qty += 1
    return
  }

  keranjang.value.push({
    id: item.id,
    name: item.name,
    price: item.price,
    qty: 1,
  })
}

function kurang(item) {
  if (item.qty === 1) {
    keranjang.value = keranjang.value.filter((baris) => baris.id !== item.id)
    return
  }

  item.qty -= 1
}

function naik(item) {
  const sumber = menu.value.find((menuItem) => menuItem.id === item.id)
  if (!sumber || sisa(sumber) <= 0) return
  item.qty += 1
}

function ketikBayar(event) {
  dibayar.value = hanyaAngka(event.target.value).slice(0, 12)
}

function ambilKeranjangTersimpan() {
  try {
    const mentah = localStorage.getItem(KUNCI_KERANJANG)
    const data = mentah ? JSON.parse(mentah) : []
    return Array.isArray(data) ? data : []
  } catch {
    return []
  }
}

function pulihkanKeranjang(tersimpan) {
  return tersimpan
    .map((baris) => {
      const item = menu.value.find((menuItem) => menuItem.id === baris.id)
      if (!item || item.quantity <= 0) return null

      const qty = Math.min(Math.max(1, Number(baris.qty) || 1), item.quantity)
      return { id: item.id, name: item.name, price: item.price, qty }
    })
    .filter(Boolean)
}

function gulirKeKeranjang() {
  panelKeranjang.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

watch(
  keranjang,
  (daftar) => {
    try {
      localStorage.setItem(
        KUNCI_KERANJANG,
        JSON.stringify(daftar.map(({ id, qty }) => ({ id, qty }))),
      )
    } catch {
      // Kalau localStorage diblokir browser, keranjang tetap jalan di memori.
    }
  },
  { deep: true },
)

async function muatMenu() {
  sedangMuat.value = true
  pesan.value = ''

  try {
    const hasil = await minta('/products?aktif_saja=1')
    menu.value = hasil.data

    if (!sudahDipulihkan) {
      keranjang.value = pulihkanKeranjang(ambilKeranjangTersimpan())
      sudahDipulihkan = true
    }
  } catch (error) {
    pesan.value = error.message
  } finally {
    sedangMuat.value = false
  }
}

async function bayar() {
  if (!bolehBayar.value) return

  pesan.value = ''
  sedangBayar.value = true

  try {
    const hasil = await minta('/sales', {
      method: 'POST',
      body: JSON.stringify({
        paid: uang.value,
        note: catatan.value || null,
        items: keranjang.value.map((item) => ({
          product_id: item.id,
          quantity: item.qty,
        })),
      }),
    })

    struk.value = hasil.data
    keranjang.value = []
    dibayar.value = ''
    catatan.value = ''
    await muatMenu()
  } catch (error) {
    pesan.value = error.message
  } finally {
    sedangBayar.value = false
  }
}

onMounted(muatMenu)
</script>

<template>
  <div class="pb-20 lg:pb-0">
    <section
      class="animasi-muncul mb-5 flex flex-col gap-4 rounded-[1.75rem] border border-line bg-card/85 p-4 shadow-kartu backdrop-blur sm:flex-row sm:items-center sm:justify-between sm:p-5"
    >
      <div class="flex items-center gap-3">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-sun/25 text-wood">
          <AppIcon name="toko" :size="22" />
        </span>
        <div>
          <p class="text-[11px] font-semibold tracking-[0.16em] text-clay uppercase">Antrian sekarang</p>
          <h1 class="font-display text-3xl leading-tight sm:text-4xl">Mau jualan apa hari ini?</h1>
        </div>
      </div>

      <div class="flex flex-wrap gap-2 sm:justify-end">
        <span
          class="inline-flex items-center gap-1.5 rounded-full bg-paper px-3 py-1.5 text-xs font-medium text-muted ring-1 ring-line"
        >
          <AppIcon name="menu" :size="14" />
          {{ sedangMuat && menu.length === 0 ? 'Menyiapkan menu...' : `${menu.length} menu siap dijual` }}
        </span>
        <span
          v-if="menuTipis > 0"
          class="inline-flex items-center gap-1.5 rounded-full bg-clay/10 px-3 py-1.5 text-xs font-semibold text-clay"
        >
          <AppIcon name="peringatan" :size="14" />
          {{ menuTipis }} stok tipis
        </span>
      </div>
    </section>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
      <section>
        <div class="flex flex-col gap-3">
          <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 grid w-11 place-items-center text-muted">
              <AppIcon name="cari" :size="17" />
            </span>
            <input
              v-model="cari"
              class="field pl-11"
              type="search"
              placeholder="Cari nasi, kopi, camilan..."
              aria-label="Cari menu"
            />
          </div>

          <div class="tanpa-scrollbar -mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
            <button
              v-for="nama in jenisMenu"
              :key="nama"
              type="button"
              class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-3.5 py-2 text-sm font-medium transition"
              :class="
                jenis === nama
                  ? 'bg-wood text-paper shadow-kartu'
                  : 'bg-card text-muted ring-1 ring-line hover:bg-cream hover:text-ink'
              "
              @click="jenis = nama"
            >
              {{ nama }}
              <span
                class="rounded-full px-1.5 py-0.5 text-[10px] leading-none font-semibold"
                :class="jenis === nama ? 'bg-white/15 text-paper' : 'bg-paper text-muted'"
              >
                {{ hitunganJenis[nama] }}
              </span>
            </button>
          </div>
        </div>

        <p
          v-if="pesan && !struk"
          class="animasi-muncul mt-4 flex items-start gap-2 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-100"
          role="alert"
        >
          <AppIcon name="peringatan" :size="16" class="mt-0.5" />
          <span>{{ pesan }}</span>
        </p>

        <div v-if="sedangMuat && menu.length === 0" class="mt-5 grid gap-3 sm:grid-cols-2">
          <div v-for="n in 4" :key="n" class="rounded-[1.75rem] border border-line bg-card p-5">
            <div class="flex items-center gap-3">
              <div class="skeleton h-10 w-10 rounded-2xl"></div>
              <div class="space-y-2">
                <div class="skeleton h-2.5 w-16 rounded-full"></div>
                <div class="skeleton h-4 w-32 rounded-full"></div>
              </div>
            </div>
            <div class="skeleton mt-4 h-3 w-full rounded-full"></div>
            <div class="skeleton mt-2 h-3 w-2/3 rounded-full"></div>
            <div class="mt-6 flex items-end justify-between">
              <div class="skeleton h-7 w-24 rounded-full"></div>
              <div class="skeleton h-9 w-24 rounded-full"></div>
            </div>
          </div>
        </div>

        <div
          v-else-if="tampilan.length === 0"
          class="animasi-muncul mt-5 rounded-[1.75rem] border border-dashed border-line bg-card/70 px-6 py-10 text-center"
        >
          <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-paper text-muted ring-1 ring-line">
            <AppIcon name="cari" :size="21" />
          </span>
          <p class="mt-3 font-display text-2xl">Nggak ketemu menu yang cocok.</p>
          <p class="mt-1.5 text-sm text-muted">Coba kata kunci lain, atau lihat semua jenis menu lagi.</p>
          <button
            type="button"
            class="mt-4 rounded-full bg-wood px-4 py-2 text-sm font-semibold text-paper transition hover:bg-wood/90"
            @click="resetPencarian"
          >
            Reset pencarian
          </button>
        </div>

        <div v-else class="mt-5 grid gap-3 sm:grid-cols-2">
          <article
            v-for="(item, index) in tampilan"
            :key="item.id"
            class="animasi-kartu group flex flex-col rounded-[1.75rem] border border-line bg-card p-4 transition duration-200 hover:-translate-y-0.5 hover:border-clay/30 hover:shadow-kartu sm:p-5"
            :style="{ '--urut': Math.min(index, 8) }"
          >
            <div class="flex items-start justify-between gap-3">
              <div class="flex min-w-0 items-center gap-2.5">
                <span
                  class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl"
                  :class="gayaKategori(item.category).kotak"
                >
                  <AppIcon :name="gayaKategori(item.category).ikon" :size="19" />
                </span>
                <div class="min-w-0">
                  <p
                    class="text-[11px] font-semibold tracking-[0.14em] uppercase"
                    :class="gayaKategori(item.category).teks"
                  >
                    {{ item.category }}
                  </p>
                  <h2 class="mt-0.5 text-base leading-snug font-semibold sm:text-lg">{{ item.name }}</h2>
                </div>
              </div>
              <span
                class="inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-[11px] font-semibold"
                :class="kelasStok(item)"
              >
                {{ labelStok(item) }}
              </span>
            </div>

            <p class="mt-3 flex-1 text-sm leading-relaxed text-muted">
              {{ item.description || 'Menu andalan warung, siap disajikan.' }}
            </p>

            <div class="mt-4 flex items-end justify-between gap-3">
              <div>
                <p class="font-display text-2xl leading-none font-semibold">{{ rupiah(item.price) }}</p>
                <p v-if="diKeranjang(item) > 0" class="mt-1.5 inline-flex items-center gap-1 text-xs font-medium text-leaf">
                  <AppIcon name="centang" :size="13" />
                  {{ diKeranjang(item) }} di keranjang
                </p>
              </div>
              <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-full bg-clay px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-clay-dark active:scale-95 disabled:cursor-not-allowed disabled:bg-line disabled:text-muted disabled:shadow-none"
                :disabled="sisa(item) <= 0"
                @click="tambah(item)"
              >
                <AppIcon :name="item.quantity <= 0 ? 'tutup' : 'tambah'" :size="15" :stroke-width="2.2" />
                {{ labelTombol(item) }}
              </button>
            </div>
          </article>
        </div>
      </section>

      <aside id="keranjang-pesanan" ref="panelKeranjang" class="scroll-mt-24 lg:sticky lg:top-24">
        <div class="overflow-hidden rounded-[2rem] border border-line bg-card shadow-lembut">
          <div class="flex items-center justify-between gap-3 bg-wood px-5 py-4 text-paper">
            <div class="flex items-center gap-2.5">
              <span class="grid h-9 w-9 place-items-center rounded-2xl bg-white/10 text-sun">
                <AppIcon name="kasir" :size="18" />
              </span>
              <div>
                <p class="text-[10px] font-semibold tracking-[0.16em] text-sun uppercase">Pesanan</p>
                <h2 class="font-display text-2xl leading-none">Keranjang</h2>
              </div>
            </div>
            <span
              class="rounded-full px-2.5 py-1 text-xs font-semibold"
              :class="jumlahItem > 0 ? 'bg-sun text-wood' : 'bg-white/10 text-paper/70'"
            >
              {{ jumlahItem }} item
            </span>
          </div>

          <div class="p-5">
            <div
              v-if="keranjang.length === 0"
              class="rounded-2xl border border-dashed border-line bg-paper/50 px-4 py-6 text-center"
            >
              <span class="mx-auto grid h-11 w-11 place-items-center rounded-full bg-card text-muted ring-1 ring-line">
                <AppIcon name="kasir" :size="20" />
              </span>
              <p class="mt-3 text-sm font-medium">Keranjang masih kosong</p>
              <p class="mt-1 text-xs leading-relaxed text-muted">
                Pilih menu di sebelah, nanti totalnya muncul di sini.
              </p>
            </div>

            <ul v-else class="space-y-2">
              <li
                v-for="item in keranjang"
                :key="item.id"
                class="rounded-2xl bg-paper/70 px-3 py-2.5 ring-1 ring-line/60"
              >
                <div class="flex items-start justify-between gap-2">
                  <div class="min-w-0">
                    <p class="truncate text-sm font-semibold">{{ item.name }}</p>
                    <p class="text-xs text-muted">{{ rupiah(item.price) }} / porsi</p>
                  </div>
                  <p class="shrink-0 text-sm font-semibold">{{ rupiah(item.price * item.qty) }}</p>
                </div>
                <div class="mt-2 flex items-center justify-between gap-2">
                  <div class="inline-flex items-center gap-1 rounded-full bg-card p-1 ring-1 ring-line">
                    <button
                      type="button"
                      class="grid h-7 w-7 place-items-center rounded-full text-muted transition hover:bg-paper hover:text-clay"
                      :aria-label="item.qty === 1 ? 'Hapus dari keranjang' : 'Kurangi jumlah'"
                      @click="kurang(item)"
                    >
                      <AppIcon :name="item.qty === 1 ? 'sampah' : 'kurang'" :size="13" :stroke-width="2.1" />
                    </button>
                    <span class="w-6 text-center text-sm font-semibold">{{ item.qty }}</span>
                    <button
                      type="button"
                      class="grid h-7 w-7 place-items-center rounded-full text-muted transition hover:bg-paper hover:text-leaf disabled:cursor-not-allowed disabled:opacity-35"
                      aria-label="Tambah jumlah"
                      :disabled="!bisaNaik(item)"
                      @click="naik(item)"
                    >
                      <AppIcon name="tambah" :size="13" :stroke-width="2.1" />
                    </button>
                  </div>
                  <span class="text-[11px] text-muted">{{ item.qty }}× {{ rupiah(item.price) }}</span>
                </div>
              </li>
            </ul>

            <div class="mt-4 border-t border-dashed border-line pt-4">
              <div class="flex items-end justify-between gap-3">
                <div>
                  <p class="text-[11px] font-semibold tracking-[0.14em] text-muted uppercase">Total bayar</p>
                  <p class="mt-1 text-xs text-muted">{{ jumlahItem }} item di keranjang</p>
                </div>
                <p class="font-display text-3xl leading-none font-semibold">{{ rupiah(total) }}</p>
              </div>
            </div>

            <label class="mt-4 block text-sm font-medium">
              Uang diterima
              <span class="relative mt-1.5 block">
                <span class="pointer-events-none absolute inset-y-0 left-0 grid w-11 place-items-center text-sm font-semibold text-muted">
                  Rp
                </span>
                <input
                  :value="angkaRibuan(dibayar)"
                  class="field pl-11 text-right font-display text-xl font-semibold"
                  inputmode="numeric"
                  placeholder="0"
                  autocomplete="off"
                  aria-label="Uang diterima"
                  @input="ketikBayar"
                />
              </span>
            </label>

            <div class="mt-2.5 grid grid-cols-2 gap-2">
              <button
                type="button"
                class="rounded-xl bg-wood/5 px-3 py-2 text-xs font-semibold text-wood ring-1 ring-line transition hover:bg-paper disabled:cursor-not-allowed disabled:opacity-40"
                :disabled="keranjang.length === 0"
                @click="dibayar = String(total)"
              >
                Uang pas
              </button>
              <button
                v-for="nominal in uangCepat"
                :key="nominal"
                type="button"
                class="rounded-xl bg-paper px-3 py-2 text-xs font-semibold text-muted ring-1 ring-line transition hover:bg-cream hover:text-ink disabled:cursor-not-allowed disabled:opacity-40"
                :disabled="keranjang.length === 0"
                @click="dibayar = String(nominal)"
              >
                {{ rupiah(nominal) }}
              </button>
            </div>

            <div class="mt-3 rounded-2xl px-4 py-3 text-sm transition" :class="panelKembalian.kelas">
              <div v-if="uang === 0" class="flex items-center gap-2">
                <AppIcon :name="panelKembalian.ikon" :size="16" />
                <span>Kembalian bakal muncul di sini.</span>
              </div>
              <div v-else-if="kembalian < 0" class="flex items-center gap-2 font-medium">
                <AppIcon :name="panelKembalian.ikon" :size="16" />
                <span>Uangnya masih kurang {{ rupiah(-kembalian) }}.</span>
              </div>
              <div v-else class="flex items-center justify-between gap-2 font-medium">
                <span class="inline-flex items-center gap-2">
                  <AppIcon :name="panelKembalian.ikon" :size="16" />
                  Kembalian
                </span>
                <span class="font-display text-lg font-semibold">{{ rupiah(kembalian) }}</span>
              </div>
            </div>

            <label class="mt-3 block text-sm font-medium">
              Catatan <span class="font-normal text-muted">(kalau perlu)</span>
              <input
                v-model="catatan"
                class="field mt-1.5"
                maxlength="200"
                placeholder="Contoh: sambal dipisah"
              />
            </label>

            <button
              class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-full bg-leaf px-4 py-3.5 font-semibold text-white shadow-[0_14px_24px_-14px_rgba(47,107,79,0.9)] transition hover:bg-leaf/90 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-45 disabled:shadow-none"
              type="button"
              :disabled="!bolehBayar"
              @click="bayar"
            >
              <AppIcon
                :name="sedangBayar ? 'segarkan' : 'centang'"
                :size="18"
                :stroke-width="2.1"
                :class="sedangBayar ? 'animate-spin' : ''"
              />
              {{ sedangBayar ? 'Menyimpan...' : 'Simpan & buat struk' }}
            </button>
            <p class="mt-2 text-center text-[11px] text-muted">Struk otomatis muncul setelah transaksi tersimpan.</p>
          </div>
        </div>
      </aside>
    </div>

    <div v-if="keranjang.length > 0" class="fixed inset-x-4 bottom-4 z-10 lg:hidden">
      <button
        type="button"
        class="flex w-full items-center justify-between gap-3 rounded-full bg-wood px-5 py-3 text-paper shadow-2xl ring-1 ring-white/10 transition active:scale-[0.99]"
        @click="gulirKeKeranjang"
      >
        <span class="flex items-center gap-2 text-sm font-semibold">
          <span class="grid h-6 min-w-6 place-items-center rounded-full bg-sun px-1.5 text-xs font-bold text-wood">
            {{ jumlahItem }}
          </span>
          Lihat keranjang
        </span>
        <span class="font-display text-lg font-semibold">{{ rupiah(total) }}</span>
      </button>
    </div>

    <StrukModal v-if="struk" :struk="struk" @tutup="struk = null" />
  </div>
</template>
