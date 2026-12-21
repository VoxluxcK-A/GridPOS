<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import { minta } from '../api'
import { KATEGORI, gayaKategori } from '../kategori'
import { angkaRibuan, hanyaAngka, rupiah } from '../utils'

const jenisMenu = ['Semua', ...KATEGORI]

const menu = ref([])
const sedangMuat = ref(true)
const pesan = ref('')
const kabar = ref('')
const cari = ref('')
const jenis = ref('Semua')
const status = ref('semua')

const modalForm = ref(false)
const itemDiubah = ref(null)
const sedangSimpan = ref(false)
const galatForm = ref('')
const form = reactive({
  product_name: '',
  category: 'Makanan',
  price: '',
  quantity: '',
  product_description: '',
  is_active: true,
})

const akanDihapus = ref(null)
const sedangHapus = ref(false)
const galatHapus = ref('')
const sedangUbahStatus = ref(null)

const tampilan = computed(() => {
  const kata = cari.value.trim().toLowerCase()

  return menu.value.filter((item) => {
    const cocokJenis = jenis.value === 'Semua' || item.category === jenis.value
    const cocokCari =
      !kata ||
      item.name.toLowerCase().includes(kata) ||
      (item.description || '').toLowerCase().includes(kata)
    const cocokStatus =
      status.value === 'semua' || (status.value === 'aktif' ? item.is_active : !item.is_active)

    return cocokJenis && cocokCari && cocokStatus
  })
})

const hitunganJenis = computed(() => {
  const hitung = { Semua: menu.value.length }
  for (const nama of KATEGORI) {
    hitung[nama] = menu.value.filter((item) => item.category === nama).length
  }
  return hitung
})

const jumlahAktif = computed(() => menu.value.filter((item) => item.is_active).length)
const jumlahNonaktif = computed(() => menu.value.length - jumlahAktif.value)
const jumlahMenipis = computed(
  () => menu.value.filter((item) => item.is_active && item.quantity <= 5).length,
)

function tampilkanKabar(teks) {
  kabar.value = teks
  window.setTimeout(() => {
    if (kabar.value === teks) kabar.value = ''
  }, 3500)
}

function labelStok(item) {
  if (item.quantity <= 0) return 'Stok habis'
  if (item.quantity <= 5) return `Stok tipis · ${item.quantity}`
  return `Stok ${item.quantity}`
}

function kelasStok(item) {
  if (item.quantity <= 0) return 'text-red-700'
  if (item.quantity <= 5) return 'text-clay'
  return 'text-muted'
}

function aturUlangFilter() {
  cari.value = ''
  jenis.value = 'Semua'
  status.value = 'semua'
}

function isiHarga(event) {
  form.price = hanyaAngka(event.target.value).slice(0, 10)
}

function isiStok(event) {
  form.quantity = hanyaAngka(event.target.value).slice(0, 6)
}

function bukaTambah() {
  itemDiubah.value = null
  Object.assign(form, {
    product_name: '',
    category: 'Makanan',
    price: '',
    quantity: '',
    product_description: '',
    is_active: true,
  })
  galatForm.value = ''
  modalForm.value = true
}

function bukaUbah(item) {
  itemDiubah.value = item
  Object.assign(form, {
    product_name: item.name,
    category: item.category,
    price: String(item.price),
    quantity: String(item.quantity),
    product_description: item.description || '',
    is_active: item.is_active,
  })
  galatForm.value = ''
  modalForm.value = true
}

function tutupForm() {
  if (sedangSimpan.value) return
  modalForm.value = false
}

function bukaHapus(item) {
  akanDihapus.value = item
  galatHapus.value = ''
}

function tutupHapus() {
  if (sedangHapus.value) return
  akanDihapus.value = null
  galatHapus.value = ''
}

function tombolEsc(event) {
  if (event.key !== 'Escape') return
  if (akanDihapus.value) tutupHapus()
  else if (modalForm.value) tutupForm()
}

async function muatMenu() {
  sedangMuat.value = true
  pesan.value = ''

  try {
    const hasil = await minta('/products')
    menu.value = hasil.data
  } catch (error) {
    pesan.value = error.message
  } finally {
    sedangMuat.value = false
  }
}

async function simpanMenu() {
  galatForm.value = ''
  const nama = form.product_name.trim()

  if (!nama) {
    galatForm.value = 'Nama menu wajib diisi dulu.'
    return
  }

  if (form.price === '') {
    galatForm.value = 'Harga menu wajib diisi.'
    return
  }

  if (form.quantity === '') {
    galatForm.value = 'Stok menu wajib diisi.'
    return
  }

  const data = {
    product_name: nama,
    product_description: form.product_description.trim() || null,
    category: form.category,
    price: Number(form.price),
    quantity: Number(form.quantity),
    is_active: form.is_active,
  }

  sedangSimpan.value = true

  try {
    if (itemDiubah.value) {
      await minta(`/products/${itemDiubah.value.id}`, {
        method: 'PUT',
        body: JSON.stringify(data),
      })
      tampilkanKabar(`Menu "${nama}" berhasil diperbarui.`)
    } else {
      await minta('/products', {
        method: 'POST',
        body: JSON.stringify(data),
      })
      tampilkanKabar(`Menu "${nama}" berhasil ditambahkan.`)
    }

    modalForm.value = false
    await muatMenu()
  } catch (error) {
    galatForm.value = error.message
  } finally {
    sedangSimpan.value = false
  }
}

async function ubahStatus(item) {
  if (sedangUbahStatus.value) return

  sedangUbahStatus.value = item.id
  pesan.value = ''

  try {
    const hasil = await minta(`/products/${item.id}`, {
      method: 'PATCH',
      body: JSON.stringify({ is_active: !item.is_active }),
    })

    const index = menu.value.findIndex((baris) => baris.id === item.id)
    if (index !== -1) menu.value[index] = hasil.data

    tampilkanKabar(
      hasil.data.is_active
        ? `"${item.name}" siap dijual lagi di kasir.`
        : `"${item.name}" disembunyikan dari kasir.`,
    )
  } catch (error) {
    pesan.value = error.message
  } finally {
    sedangUbahStatus.value = null
  }
}

async function hapusMenu() {
  if (!akanDihapus.value) return

  sedangHapus.value = true
  galatHapus.value = ''

  try {
    const nama = akanDihapus.value.name
    await minta(`/products/${akanDihapus.value.id}`, { method: 'DELETE' })
    akanDihapus.value = null
    tampilkanKabar(`Menu "${nama}" sudah dihapus.`)
    await muatMenu()
  } catch (error) {
    galatHapus.value = error.message
  } finally {
    sedangHapus.value = false
  }
}

onMounted(() => {
  window.addEventListener('keydown', tombolEsc)
  muatMenu()
})

onUnmounted(() => window.removeEventListener('keydown', tombolEsc))
</script>

<template>
  <div>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-sm font-semibold text-clay">Rak & stok</p>
        <h1 class="font-display text-4xl">Kelola menu</h1>
        <p class="mt-1 max-w-xl text-sm text-muted">
          Tambah menu baru, ubah harga, atau atur stok biar kasir nggak salah catat.
        </p>
      </div>
      <button
        class="inline-flex w-fit items-center gap-1.5 rounded-full bg-clay px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-clay-dark active:scale-95"
        type="button"
        @click="bukaTambah"
      >
        <AppIcon name="tambah" :size="16" :stroke-width="2.2" />
        Tambah menu
      </button>
    </div>

    <div class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
      <div class="rounded-[1.75rem] border border-line bg-card p-4 shadow-kartu">
        <div class="flex items-center justify-between gap-2">
          <p class="text-[11px] font-semibold tracking-[0.12em] text-muted uppercase">Total menu</p>
          <span class="grid h-9 w-9 place-items-center rounded-xl bg-wood/5 text-wood">
            <AppIcon name="menu" :size="17" />
          </span>
        </div>
        <p class="mt-2 font-display text-3xl leading-none">{{ menu.length }}</p>
        <p class="mt-1.5 text-xs text-muted">semua kategori</p>
      </div>

      <div class="rounded-[1.75rem] border border-line bg-card p-4 shadow-kartu">
        <div class="flex items-center justify-between gap-2">
          <p class="text-[11px] font-semibold tracking-[0.12em] text-muted uppercase">Aktif dijual</p>
          <span class="grid h-9 w-9 place-items-center rounded-xl bg-leaf/10 text-leaf">
            <AppIcon name="centang" :size="17" />
          </span>
        </div>
        <p class="mt-2 font-display text-3xl leading-none text-leaf">{{ jumlahAktif }}</p>
        <p class="mt-1.5 text-xs text-muted">tampil di kasir</p>
      </div>

      <div class="rounded-[1.75rem] border border-line bg-card p-4 shadow-kartu">
        <div class="flex items-center justify-between gap-2">
          <p class="text-[11px] font-semibold tracking-[0.12em] text-muted uppercase">Stok menipis</p>
          <span class="grid h-9 w-9 place-items-center rounded-xl bg-clay/10 text-clay">
            <AppIcon name="peringatan" :size="17" />
          </span>
        </div>
        <p class="mt-2 font-display text-3xl leading-none" :class="jumlahMenipis > 0 ? 'text-clay' : 'text-ink'">
          {{ jumlahMenipis }}
        </p>
        <p class="mt-1.5 text-xs text-muted">sisa 5 ke bawah</p>
      </div>

      <div class="rounded-[1.75rem] border border-line bg-card p-4 shadow-kartu">
        <div class="flex items-center justify-between gap-2">
          <p class="text-[11px] font-semibold tracking-[0.12em] text-muted uppercase">Disembunyikan</p>
          <span class="grid h-9 w-9 place-items-center rounded-xl bg-paper text-muted ring-1 ring-line">
            <AppIcon name="tutup" :size="17" />
          </span>
        </div>
        <p class="mt-2 font-display text-3xl leading-none text-muted">{{ jumlahNonaktif }}</p>
        <p class="mt-1.5 text-xs text-muted">nggak dijual</p>
      </div>
    </div>

    <p
      v-if="kabar"
      class="animasi-muncul mt-4 flex items-center gap-2 rounded-2xl bg-leaf/10 px-4 py-3 text-sm font-medium text-leaf ring-1 ring-leaf/15"
      role="status"
    >
      <AppIcon name="centang" :size="16" :stroke-width="2.2" />
      {{ kabar }}
    </p>
    <p
      v-if="pesan"
      class="animasi-muncul mt-4 flex items-center gap-2 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-100"
      role="alert"
    >
      <AppIcon name="peringatan" :size="16" />
      {{ pesan }}
    </p>

    <div
      class="mt-5 flex flex-col gap-3 rounded-[1.75rem] border border-line bg-card p-4 shadow-kartu lg:flex-row lg:items-center"
    >
      <div class="relative lg:flex-1">
        <span class="pointer-events-none absolute inset-y-0 left-0 grid w-11 place-items-center text-muted">
          <AppIcon name="cari" :size="17" />
        </span>
        <input
          v-model="cari"
          class="field pl-11"
          type="search"
          placeholder="Cari nama atau deskripsi menu..."
          aria-label="Cari menu"
        />
      </div>

      <div class="tanpa-scrollbar -mx-1 flex gap-2 overflow-x-auto px-1 lg:mx-0 lg:px-0">
        <button
          v-for="nama in jenisMenu"
          :key="nama"
          type="button"
          class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-3.5 py-2 text-sm font-medium transition"
          :class="
            jenis === nama
              ? 'bg-wood text-paper shadow-kartu'
              : 'bg-paper text-muted ring-1 ring-line hover:bg-cream hover:text-ink'
          "
          @click="jenis = nama"
        >
          {{ nama }}
          <span
            class="rounded-full px-1.5 py-0.5 text-[10px] leading-none font-semibold"
            :class="jenis === nama ? 'bg-white/15 text-paper' : 'bg-card text-muted'"
          >
            {{ hitunganJenis[nama] }}
          </span>
        </button>
      </div>

      <div class="lg:w-48">
        <select v-model="status" class="field" aria-label="Saring status menu">
          <option value="semua">Semua status</option>
          <option value="aktif">Aktif dijual</option>
          <option value="nonaktif">Disembunyikan</option>
        </select>
      </div>
    </div>

    <div v-if="sedangMuat && menu.length === 0" class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
      <div v-for="n in 6" :key="n" class="rounded-[1.75rem] border border-line bg-card p-5">
        <div class="flex items-center justify-between gap-2">
          <div class="flex items-center gap-2.5">
            <div class="skeleton h-10 w-10 rounded-2xl"></div>
            <div class="skeleton h-3 w-16 rounded-full"></div>
          </div>
          <div class="skeleton h-5 w-16 rounded-full"></div>
        </div>
        <div class="skeleton mt-4 h-5 w-2/3 rounded-full"></div>
        <div class="skeleton mt-2.5 h-3 w-full rounded-full"></div>
        <div class="skeleton mt-1.5 h-3 w-4/5 rounded-full"></div>
        <div class="mt-5 flex items-end justify-between border-t border-dashed border-line pt-4">
          <div class="space-y-2">
            <div class="skeleton h-6 w-24 rounded-full"></div>
            <div class="skeleton h-3 w-16 rounded-full"></div>
          </div>
          <div class="flex gap-1.5">
            <div class="skeleton h-8 w-16 rounded-full"></div>
            <div class="skeleton h-8 w-16 rounded-full"></div>
          </div>
        </div>
      </div>
    </div>

    <div
      v-else-if="tampilan.length === 0"
      class="animasi-muncul mt-5 rounded-[1.75rem] border border-dashed border-line bg-card/70 px-6 py-10 text-center"
    >
      <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-paper text-muted ring-1 ring-line">
        <AppIcon :name="menu.length === 0 ? 'kotak' : 'cari'" :size="22" />
      </span>
      <p class="mt-3 font-display text-2xl">
        {{ menu.length === 0 ? 'Belum ada menu nih.' : 'Nggak ada menu yang cocok.' }}
      </p>
      <p class="mt-1.5 text-sm text-muted">
        {{
          menu.length === 0
            ? 'Mulai dari satu menu andalan warungmu.'
            : 'Coba ganti kata kuncinya atau reset filternya.'
        }}
      </p>
      <button
        v-if="menu.length === 0"
        class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-clay px-4 py-2 text-sm font-semibold text-white transition hover:bg-clay-dark"
        type="button"
        @click="bukaTambah"
      >
        <AppIcon name="tambah" :size="15" :stroke-width="2.2" />
        Tambah menu pertama
      </button>
      <button
        v-else
        class="mt-4 rounded-full bg-wood px-4 py-2 text-sm font-semibold text-paper transition hover:bg-wood/90"
        type="button"
        @click="aturUlangFilter"
      >
        Reset filter
      </button>
    </div>

    <div v-else class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
      <article
        v-for="(item, index) in tampilan"
        :key="item.id"
        class="animasi-kartu group flex flex-col rounded-[1.75rem] border border-line bg-card p-5 transition duration-200 hover:-translate-y-0.5 hover:border-clay/30 hover:shadow-kartu"
        :class="item.is_active ? '' : 'bg-card/55'"
        :style="{ '--urut': Math.min(index, 8) }"
      >
        <div class="flex items-start justify-between gap-2">
          <div class="flex items-center gap-2.5">
            <span
              class="grid h-10 w-10 place-items-center rounded-2xl"
              :class="gayaKategori(item.category).kotak"
            >
              <AppIcon :name="gayaKategori(item.category).ikon" :size="19" />
            </span>
            <p
              class="text-[11px] font-semibold tracking-[0.14em] uppercase"
              :class="item.is_active ? gayaKategori(item.category).teks : 'text-muted'"
            >
              {{ item.category }}
            </p>
          </div>

          <button
            type="button"
            role="switch"
            :aria-checked="item.is_active"
            class="inline-flex items-center gap-2 rounded-full py-1 pr-0.5 pl-2 text-[11px] font-semibold transition disabled:cursor-not-allowed disabled:opacity-50"
            :class="item.is_active ? 'text-leaf' : 'text-muted hover:text-ink'"
            :disabled="sedangUbahStatus === item.id"
            :title="item.is_active ? 'Klik buat sembunyikan dari kasir' : 'Klik buat jual lagi'"
            @click="ubahStatus(item)"
          >
            <span>{{ item.is_active ? 'Dijual' : 'Disembunyikan' }}</span>
            <span
              class="relative h-5 w-9 rounded-full transition-colors"
              :class="item.is_active ? 'bg-leaf' : 'bg-line'"
            >
              <span
                class="absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all"
                :class="item.is_active ? 'left-[18px]' : 'left-0.5'"
              ></span>
            </span>
          </button>
        </div>

        <h2 class="mt-3 font-display text-xl leading-snug" :class="item.is_active ? '' : 'text-muted'">
          {{ item.name }}
        </h2>
        <p class="mt-1.5 flex-1 text-sm leading-relaxed text-muted">
          {{ item.description || 'Belum ada deskripsi.' }}
        </p>

        <div class="mt-4 flex items-end justify-between gap-3 border-t border-dashed border-line pt-4">
          <div>
            <p class="font-display text-2xl leading-none font-semibold">{{ rupiah(item.price) }}</p>
            <p class="mt-1.5 inline-flex items-center gap-1 text-xs font-medium" :class="kelasStok(item)">
              <AppIcon v-if="item.quantity <= 5" name="peringatan" :size="13" />
              {{ labelStok(item) }}
            </p>
          </div>
          <div class="flex gap-1.5">
            <button
              type="button"
              class="inline-flex items-center gap-1.5 rounded-full bg-paper px-3 py-2 text-xs font-semibold text-ink ring-1 ring-line transition hover:bg-cream"
              @click="bukaUbah(item)"
            >
              <AppIcon name="edit" :size="14" />
              Ubah
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-1.5 rounded-full px-3 py-2 text-xs font-semibold text-red-700 ring-1 ring-red-200 transition hover:bg-red-50"
              @click="bukaHapus(item)"
            >
              <AppIcon name="sampah" :size="14" />
              Hapus
            </button>
          </div>
        </div>
      </article>
    </div>

    <div
      v-if="modalForm"
      class="animasi-pudar fixed inset-0 z-30 grid place-items-center overflow-y-auto bg-wood/55 px-4 py-6 backdrop-blur-sm"
      role="dialog"
      aria-modal="true"
      aria-labelledby="judul-form-menu"
      @click.self="tutupForm"
    >
      <form
        class="animasi-pop relative w-full max-w-lg rounded-[2rem] border border-line bg-card p-6 shadow-2xl sm:p-7"
        @submit.prevent="simpanMenu"
      >
        <button
          type="button"
          class="absolute top-4 right-4 grid h-9 w-9 place-items-center rounded-full bg-paper text-muted ring-1 ring-line transition hover:text-ink disabled:opacity-50"
          aria-label="Tutup form"
          :disabled="sedangSimpan"
          @click="tutupForm"
        >
          <AppIcon name="tutup" :size="16" />
        </button>

        <p class="text-sm font-semibold text-clay">{{ itemDiubah ? 'Ubah menu' : 'Menu baru' }}</p>
        <h2 id="judul-form-menu" class="mt-1 pr-10 font-display text-3xl">
          {{ itemDiubah ? 'Perbarui menu' : 'Tambah menu' }}
        </h2>
        <p class="mt-1 text-sm text-muted">Isi yang perlu aja. Deskripsi boleh dikosongin.</p>

        <label class="mt-5 block text-sm font-medium">
          Nama menu
          <input
            v-model="form.product_name"
            class="field mt-1.5"
            type="text"
            maxlength="255"
            placeholder="Contoh: Nasi goreng kampung"
            required
          />
        </label>

        <div class="mt-4 grid gap-3 sm:grid-cols-2">
          <label class="block text-sm font-medium">
            Jenis menu
            <select v-model="form.category" class="field mt-1.5">
              <option v-for="nama in KATEGORI" :key="nama" :value="nama">{{ nama }}</option>
            </select>
          </label>
          <label class="block text-sm font-medium">
            Harga
            <span class="relative mt-1.5 block">
              <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center text-sm font-semibold text-muted">
                Rp
              </span>
              <input
                :value="angkaRibuan(form.price)"
                class="field pl-10"
                type="text"
                inputmode="numeric"
                placeholder="0"
                autocomplete="off"
                required
                @input="isiHarga"
              />
            </span>
          </label>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-2">
          <label class="block text-sm font-medium">
            Stok tersedia
            <input
              :value="angkaRibuan(form.quantity)"
              class="field mt-1.5"
              type="text"
              inputmode="numeric"
              placeholder="0"
              autocomplete="off"
              required
              @input="isiStok"
            />
          </label>
          <label class="block text-sm font-medium">
            Deskripsi <span class="font-normal text-muted">(opsional)</span>
            <input
              v-model="form.product_description"
              class="field mt-1.5"
              type="text"
              placeholder="Contoh: Pedas, pakai telur"
            />
          </label>
        </div>

        <label
          class="mt-4 flex cursor-pointer items-start gap-3 rounded-2xl bg-paper/70 px-4 py-3 text-sm ring-1 ring-line"
        >
          <input v-model="form.is_active" class="mt-0.5 h-4 w-4 accent-clay" type="checkbox" />
          <span>
            <span class="block font-medium">Langsung dijual di kasir</span>
            <span class="text-xs text-muted">Matikan kalau menunya lagi nggak tersedia.</span>
          </span>
        </label>

        <p
          v-if="galatForm"
          class="mt-4 flex items-start gap-2 rounded-2xl bg-red-50 px-3.5 py-3 text-sm text-red-700 ring-1 ring-red-100"
          role="alert"
        >
          <AppIcon name="peringatan" :size="16" class="mt-0.5" />
          <span>{{ galatForm }}</span>
        </p>

        <div class="mt-5 flex gap-2">
          <button
            class="flex-1 rounded-full bg-paper px-4 py-2.5 text-sm font-medium ring-1 ring-line transition hover:bg-cream disabled:opacity-50"
            type="button"
            :disabled="sedangSimpan"
            @click="tutupForm"
          >
            Batal
          </button>
          <button
            class="flex-1 rounded-full bg-clay px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-clay-dark disabled:opacity-50"
            type="submit"
            :disabled="sedangSimpan"
          >
            {{ sedangSimpan ? 'Menyimpan...' : itemDiubah ? 'Simpan perubahan' : 'Tambah menu' }}
          </button>
        </div>
      </form>
    </div>

    <div
      v-if="akanDihapus"
      class="animasi-pudar fixed inset-0 z-30 grid place-items-center overflow-y-auto bg-wood/55 px-4 py-6 backdrop-blur-sm"
      role="dialog"
      aria-modal="true"
      aria-labelledby="judul-hapus-menu"
      @click.self="tutupHapus"
    >
      <div class="animasi-pop relative w-full max-w-sm rounded-[2rem] border border-line bg-card p-6 shadow-2xl">
        <button
          type="button"
          class="absolute top-4 right-4 grid h-9 w-9 place-items-center rounded-full bg-paper text-muted ring-1 ring-line transition hover:text-ink disabled:opacity-50"
          aria-label="Tutup dialog"
          :disabled="sedangHapus"
          @click="tutupHapus"
        >
          <AppIcon name="tutup" :size="16" />
        </button>

        <span class="grid h-11 w-11 place-items-center rounded-2xl bg-red-50 text-red-700">
          <AppIcon name="sampah" :size="20" />
        </span>
        <p class="mt-4 text-sm font-semibold text-clay">Hapus menu</p>
        <h2 id="judul-hapus-menu" class="mt-1 pr-8 font-display text-3xl">Yakin mau hapus?</h2>
        <p class="mt-2 text-sm leading-relaxed text-muted">
          <span class="font-semibold text-ink">{{ akanDihapus.name }}</span> bakal hilang dari daftar menu.
          Riwayat penjualan yang sudah tercatat tetap aman.
        </p>

        <p
          v-if="galatHapus"
          class="mt-4 flex items-start gap-2 rounded-2xl bg-red-50 px-3.5 py-3 text-sm text-red-700 ring-1 ring-red-100"
          role="alert"
        >
          <AppIcon name="peringatan" :size="16" class="mt-0.5" />
          <span>{{ galatHapus }}</span>
        </p>

        <div class="mt-5 flex gap-2">
          <button
            class="flex-1 rounded-full bg-paper px-4 py-2.5 text-sm font-medium ring-1 ring-line transition hover:bg-cream disabled:opacity-50"
            type="button"
            :disabled="sedangHapus"
            @click="tutupHapus"
          >
            Batal
          </button>
          <button
            class="flex-1 rounded-full bg-red-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-800 disabled:opacity-50"
            type="button"
            :disabled="sedangHapus"
            @click="hapusMenu"
          >
            {{ sedangHapus ? 'Menghapus...' : 'Hapus menu' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
