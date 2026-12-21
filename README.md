# GridPOS

GridPOS itu aplikasi kasir (POS) sederhana buat warung, kedai, atau gerai kecil. Catat pesanan, hitung kembalian, kurangi stok, sampai cetak struk bisa dilakukan dari satu layar. Nggak perlu mesin kasir mahal, cukup buka lewat browser.

## Fitur

- **Login kasir** pakai email dan kata sandi, sesinya diamankan dengan Laravel Sanctum.
- **Kasir** — cari dan saring menu berdasarkan jenis, masukkan ke keranjang, lihat stok tersisa, hitung uang kembalian, tambah catatan pesanan, lalu simpan transaksi dan tampilkan struk yang siap dicetak. Keranjang disimpan di browser, jadi nggak hilang kalau halaman ke-reload atau ditutup sebentar.
- **Kelola menu** — tambah menu baru, ubah nama/jenis/harga/stok/deskripsi, sembunyikan menu yang lagi nggak dijual, atau hapus menu. Ada penanda stok tipis dan stok habis.
- **Riwayat transaksi** — cari berdasarkan kode struk, nama kasir, atau catatan, saring per tanggal (ada tombol cepat **Hari ini**), buka lagi struk lama, unduh riwayat yang sudah disaring ke CSV, dan pindah halaman kalau datanya sudah banyak.
- **Ringkasan penjualan** — omzet hari ini, jumlah transaksi, item terjual, rata-rata per transaksi, grafik omzet 7 hari terakhir, daftar stok menipis, dan transaksi terbaru.
- **Tampilan** — responsif buat HP, tablet, dan desktop; ada animasi halus, status kosong yang ramah, serta halaman 404 buat alamat yang salah ketik.

## Teknologi

| Bagian   | Yang dipakai                                                               |
| -------- | -------------------------------------------------------------------------- |
| Backend  | Laravel 12, Laravel Sanctum, SQLite, PHPUnit                               |
| Frontend | Vue 3, Vite 8, Tailwind CSS 4, Vue Router                                  |

Struktur backend ngikutin pola proyek Laravel di folder `be` referensi: controller di `app/Http/Controllers/Api`, validasi lewat Form Request, format respons lewat API Resource, dan route-nya pakai `apiResource`.

## Struktur Folder

```text
GridPOS/
├── be/                      # Backend Laravel (API)
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/   # AuthController, ProductController, SaleController
│   │   │   ├── Requests/          # Validasi form
│   │   │   └── Resources/         # Format JSON
│   │   └── Models/                # User, Product, Sale, SaleItem
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/               # Akun demo + 11 menu contoh
│   ├── routes/api.php
│   └── tests/Feature/             # Test login, checkout, menu, ringkasan
├── fe/                      # Frontend Vue + Vite + Tailwind
│   ├── src/
│   │   ├── components/            # AppIcon, StrukModal
│   │   ├── layouts/KasirLayout.vue
│   │   ├── pages/                 # Masuk, Kasir, Menu, Riwayat, Ringkasan, NotFound
│   │   ├── api.js                 # Helper fetch + token + unduh berkas
│   │   ├── kategori.js            # Daftar kategori dan ikonnya
│   │   ├── router/index.js
│   │   └── utils.js               # Format rupiah, angka, waktu, tanggal
│   └── .env.example
└── README.md
```

## Yang Perlu Disiapkan

- PHP 8.2 atau lebih baru (extension `pdo_sqlite`, `mbstring`, `openssl` aktif)
- Composer 2
- Node.js 20.19+ atau 22.12+ dan npm

## Cara Menjalankan

Jalankan backend dan frontend di dua terminal yang berbeda.

### 1. Backend (Laravel)

```bash
cd be
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Backend bakal jalan di `http://127.0.0.1:8001` (port diatur lewat `SERVER_PORT=8001` di `be/.env`). Port `8000` sengaja nggak dipakai biar nggak bentrok sama aplikasi lain yang mungkin sudah jalan di situ.

> Kalau file `.env` dan `database/database.sqlite` sudah ada (misalnya dari clone lokal yang sudah pernah disiapkan), langkah `cp`, `key:generate`, dan `touch` boleh dilewati. Cukup jalankan `php artisan migrate --seed` lalu `php artisan serve`.

### 2. Frontend (Vue + Vite + Tailwind)

```bash
cd fe
npm install
cp .env.example .env
npm run dev
```

Buka `http://localhost:5173` di browser. Di mode development, `VITE_API_URL` di `fe/.env` isinya `/api` dan Vite meneruskan request `/api/*` ke `http://127.0.0.1:8001` lewat proxy di `fe/vite.config.js`, jadi browser nggak perlu urusan CORS. Kalau backend-nya beda alamat (misalnya mau ditembak langsung atau buat build produksi), ganti `VITE_API_URL` jadi alamat lengkap seperti `http://127.0.0.1:8001/api`.

## Akun Demo

Seeder sudah nyiapin satu akun kasir dan 11 menu contoh. Form login juga sudah terisi otomatis, jadi tinggal klik **Masuk ke kasir**.

| Email                 | Kata sandi |
| --------------------- | ---------- |
| `kasir@gridpos.test`  | `password` |

Mau mulai dari data bersih lagi? Jalankan perintah ini dari folder `be`:

```bash
php artisan migrate:fresh --seed
```

Semua transaksi dan perubahan menu bakal dihapus, lalu database diisi ulang dengan menu contoh.

## Daftar Endpoint API

Semua endpoint di bawah `/api` butuh header `Authorization: Bearer <token>`, kecuali `POST /api/login`.

| Method             | Endpoint              | Keterangan                                                                 |
| ------------------ | --------------------- | -------------------------------------------------------------------------- |
| `POST`             | `/api/login`          | Masuk, dapat token + data user                                             |
| `GET`              | `/api/me`             | Data kasir yang sedang masuk                                               |
| `POST`             | `/api/logout`         | Keluar dan hapus token aktif                                               |
| `GET`              | `/api/products`       | Daftar menu; bisa pakai `?aktif_saja=1` dan `?cari=kopi`                   |
| `POST`             | `/api/products`       | Tambah menu                                                                |
| `GET`              | `/api/products/{id}`  | Detail satu menu                                                           |
| `PUT` / `PATCH`    | `/api/products/{id}`  | Ubah menu (bisa sebagian, misalnya cuma `is_active`)                       |
| `DELETE`           | `/api/products/{id}`  | Hapus menu                                                                 |
| `GET`              | `/api/sales`          | Riwayat transaksi (10 per halaman); bisa pakai `?cari=`, `?tanggal=YYYY-MM-DD`, `?page=` |
| `GET`              | `/api/sales/export`   | Unduh riwayat sebagai CSV; filter `?cari=` dan `?tanggal=` sama kayak riwayat         |
| `POST`             | `/api/sales`          | Simpan transaksi, kurangi stok, hitung kembalian                           |
| `GET`              | `/api/sales/{id}`     | Detail satu transaksi                                                      |
| `GET`              | `/api/ringkasan`      | Ringkasan hari ini, stok menipis, dan tren omzet 7 hari                    |

Contoh body checkout:

```json
{
  "paid": 50000,
  "note": "Sambal dipisah",
  "items": [
    { "product_id": 1, "quantity": 1 },
    { "product_id": 5, "quantity": 2 }
  ]
}
```

## Ngetes

```bash
cd be && php artisan test
cd fe && npm run build
```

Test backend mencakup login, proteksi endpoint, checkout (stok berkurang dan kembalian pas), penolakan saat stok kurang, CRUD menu, riwayat yang aman walau menu dihapus, filter riwayat, ekspor CSV sesuai filter, dan ringkasan penjualan. Totalnya ada 12 test.

## Catatan

- Zona waktu backend pakai `Asia/Jakarta` lewat `APP_TIMEZONE` di `be/.env`. Kalau warungmu di zona waktu lain, tinggal ganti nilainya.
- Stok dikurangi di dalam transaksi database. Kalau ada menu yang stoknya kurang atau sedang disembunyikan, checkout dibatalkan dan stok nggak berubah setengah jalan.
- Item transaksi nyimpen nama dan harga menu saat terjual, jadi riwayat dan struk lama tetap utuh walaupun menunya diubah atau dihapus.
- Tombol **Cetak** di struk cuma mencetak area struk, bukan seluruh halaman.
- Keranjang kasir disimpan di `localStorage` browser (`gridpos_keranjang`). Pas halaman dibuka lagi, isinya dicocokkan dengan menu yang masih aktif dan stok yang tersedia; setelah transaksi berhasil, keranjang dikosongkan.
- CSV riwayat pakai UTF-8 dengan BOM biar huruf dan angka nggak berantakan waktu dibuka di Excel. Isinya ngikutin filter yang lagi aktif di halaman riwayat.
- Kalau backend dipindah port atau domain, sesuaikan `SERVER_PORT` di `be/.env` dan target proxy di `fe/vite.config.js` (atau ganti `VITE_API_URL` di `fe/.env` ke alamat lengkap), lalu restart `php artisan serve` dan `npm run dev`.

## Ide Kalau Mau Dikembangin Lagi

- Metode pembayaran lain (QRIS, kartu debit/kredit) dan diskon/pajak.
- Export laporan ke Excel atau PDF dengan format yang lebih rapi (CSV-nya sudah ada).
- Beberapa akun kasir dengan peran admin dan kasir.
