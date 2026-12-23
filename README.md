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

| Bagian   | Yang dipakai                                                                    |
| -------- | ------------------------------------------------------------------------------- |
| Backend  | Laravel 12, Laravel Sanctum, PHP 8.5 FPM + Nginx (Docker), PostgreSQL 15, PHPUnit |
| Frontend | Vue 3, Vite 8, Tailwind CSS 4, Vue Router                                       |

Struktur backend ngikutin pola proyek Laravel di folder `be` referensi: controller di `app/Http/Controllers/Api`, validasi lewat Form Request, format respons lewat API Resource, dan route-nya pakai `apiResource`.

## Struktur Folder

```text
GridPOS/
├── .dockerignore
├── .github/workflows/
│   └── deploy.yml           # CI/CD: build ke GHCR, test, deploy ke VPS
├── compose.yaml             # Compose base: php, nginx, db (PostgreSQL 15)
├── compose.dev.yml          # Tambahan buat laptop (mount kode, port dev)
├── compose.prod.yml         # Tambahan buat server (image GHCR + Caddy)
├── docker/
│   ├── Dockerfile           # Satu Dockerfile, target dev, app, web
│   ├── nginx/
│   │   ├── dev.conf         # Nginx buat development
│   │   └── prod.conf        # Nginx buat production (SPA + API + cache)
│   ├── caddy/
│   │   └── Caddyfile        # Caddy HTTPS di port CADDY_PORT
│   └── postgres-init.sql    # Bikin database tambahan buat test (gridpos_test)
├── be/                      # Backend Laravel (API di folder be/)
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
├── fe/                      # Frontend Vue + Vite + Tailwind (folder fe/)
│   ├── src/
│   │   ├── components/            # AppIcon, StrukModal
│   │   ├── layouts/KasirLayout.vue
│   │   ├── pages/                 # Masuk, Kasir, Menu, Riwayat, Ringkasan, NotFound
│   │   ├── api.js                 # Helper fetch + token + unduh berkas
│   │   ├── kategori.js            # Daftar kategori dan ikonnya
│   │   ├── router/index.js
│   │   └── utils.js               # Format rupiah, angka, waktu, tanggal
│   └── .env.example
├── README.md
└── DEMO.md                  # Naskah demo
```

## Yang Perlu Disiapkan

- Docker + Docker Compose
- Node.js 20.19+ atau 22.12+ dan npm
- Port `8080` (Nginx), `5433` (PostgreSQL dari komputer host), dan `5173` (Vite) kosong

PHP, Composer, dan PostgreSQL udah ada di dalam container, jadi nggak perlu install itu di komputer. Extension yang dibutuhin Laravel (`pdo_pgsql`, `pgsql`, `mbstring`, `pdo`) juga udah dipasang lewat `docker/php/Dockerfile`.

## Cara Menjalankan

Jalankan backend lewat Docker di satu terminal, lalu frontend di terminal lain.

### 1. Backend (PHP-FPM + Nginx + PostgreSQL via Docker)

Dari folder root `GridPOS`, nyalakan semua container development:

```bash
docker compose -f compose.yaml -f compose.dev.yml up -d --build
```

> Biar nggak capek ngetik, boleh bikin alias di terminal: `alias dcd='docker compose -f compose.yaml -f compose.dev.yml'`. Setelah itu cukup ketik `dcd up -d --build`, `dcd exec php php artisan test`, dan seterusnya.

Kalau baru pertama kali jalan (folder `be/vendor` atau `be/.env` belum ada), siapin backend sekali aja:

```bash
cp be/.env.example be/.env
docker compose -f compose.yaml -f compose.dev.yml exec php composer install
docker compose -f compose.yaml -f compose.dev.yml exec php php artisan key:generate
docker compose -f compose.yaml -f compose.dev.yml exec php php artisan migrate --seed
```

Backend sekarang bisa diakses lewat Nginx di `http://127.0.0.1:8080`. Alurnya: Nginx di container service `nginx` nerima request di port `8080`, terus meneruskan file PHP ke PHP-FPM di service `php` lewat port `9000`. Folder `be/` di-mount ke `/var/www/html` di dua container itu, jadi perubahan kode langsung kebaca tanpa build ulang.

| Service  | Fungsi                                   | Port di komputer        |
| -------- | ---------------------------------------- | ----------------------- |
| `nginx`  | Web server, nerima request HTTP          | `8080` → `80`           |
| `php`    | PHP 8.5 FPM, tempat jalanin Artisan/test | -                       |
| `db`     | PostgreSQL 15                            | `127.0.0.1:5433` → `5432` |

Semua perintah Artisan, Composer, dan test dijalankan lewat service `php`, contohnya `docker compose -f compose.yaml -f compose.dev.yml exec php php artisan ...` dari folder root. Koneksi database dari dalam container pakai host `db` port `5432` (sesuai `be/.env`); kalau mau connect dari aplikasi lain di komputer, pakai `127.0.0.1` port `5433`.

| Bagian             | Nilai                                    |
| ------------------ | ---------------------------------------- |
| Host (dari container) | `db`                                  |
| Host (dari komputer)  | `127.0.0.1`                           |
| Port (dari container) | `5432`                                |
| Port (dari komputer)  | `5433`                                |
| Database           | `gridpos`                                |
| Database test      | `gridpos_test` (dibuat otomatis buat `php artisan test`) |
| User               | `gridpos`                                |
| Password           | `gridpos`                                |

Data disimpan di volume Docker `gridpos_pgdata`, jadi nggak hilang walau container dimatikan atau di-restart. Cek statusnya pakai `docker compose -f compose.yaml -f compose.dev.yml ps`.

> Kalau `be/.env` sudah ada dan `APP_KEY`-nya sudah terisi (misalnya dari clone lokal yang sudah pernah disiapkan), langkah `cp` dan `key:generate` boleh dilewati. Cukup jalankan `docker compose -f compose.yaml -f compose.dev.yml up -d --build` lalu `docker compose -f compose.yaml -f compose.dev.yml exec php php artisan migrate --seed`.

File Docker-nya juga udah dipisah rapi: `compose.yaml` isinya yang sama buat dev dan prod, `compose.dev.yml` tambahan buat laptop, `compose.prod.yml` tambahan buat server. Satu `docker/Dockerfile` punya beberapa target: `dev` (PHP buat laptop), `app` (PHP + kode + dependency buat server), dan `web` (Nginx + hasil build frontend buat server). Nginx development pakai `docker/nginx/dev.conf`, Nginx production pakai `docker/nginx/prod.conf`.

### 2. Frontend (Vue + Vite + Tailwind)

```bash
cd fe
npm install
cp .env.example .env
npm run dev
```

Buka `http://localhost:5173` di browser. Di mode development, `VITE_API_URL` di `fe/.env` isinya `/api` dan Vite meneruskan request `/api/*` ke `http://127.0.0.1:8080` (Nginx) lewat proxy di `fe/vite.config.js`, jadi browser nggak perlu urusan CORS. Kalau backend-nya beda alamat (misalnya mau ditembak langsung atau buat build produksi), ganti `VITE_API_URL` jadi alamat lengkap seperti `http://127.0.0.1:8080/api`.

## Akun Demo

Seeder sudah nyiapin satu akun kasir dan 11 menu contoh. Form login juga sudah terisi otomatis, jadi tinggal klik **Masuk ke kasir**.

| Email                 | Kata sandi |
| --------------------- | ---------- |
| `kasir@gridpos.test`  | `password` |

Mau mulai dari data bersih lagi? Jalankan perintah ini dari folder root `GridPOS`:

```bash
docker compose -f compose.yaml -f compose.dev.yml exec php php artisan migrate:fresh --seed
```

Semua transaksi dan perubahan menu bakal dihapus, lalu database diisi ulang dengan menu contoh. Kalau lupa alias, perintah `docker compose -f compose.yaml -f compose.dev.yml` bisa disingkat `dcd` setelah bikin alias di atas.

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

Pastikan semua container development sudah jalan (`docker compose -f compose.yaml -f compose.dev.yml up -d` dari folder root), soalnya test backend dijalankan di service `php` dan pakai database `gridpos_test` di PostgreSQL yang sama.

```bash
docker compose -f compose.yaml -f compose.dev.yml exec php php artisan test
cd fe && npm run build
```

Test backend mencakup login, proteksi endpoint, checkout (stok berkurang dan kembalian pas), penolakan saat stok kurang, CRUD menu, riwayat yang aman walau menu dihapus, filter riwayat, ekspor CSV sesuai filter, dan ringkasan penjualan. Totalnya ada 12 test.

## Cara Deploy ke VPS (GitHub Actions + Cloudflare)

Bagian ini disiapin buat VPS kelas (`177.202.255.203`, user `murid3`, port Caddy `8443`) dan domain `gridpos.my.id`. Alurnya pendek:

1. Push ke branch `main` → GitHub Actions jalan tiga tahap: **build** (bikin image `app` dan `web` ke GHCR), **test** (test backend + build frontend), **deploy** (SSH ke VPS, tarik image, `docker compose up -d`).
2. Di VPS, Caddy dengerin HTTPS di port `8443` dan nerusin request ke Nginx di stack Docker.
3. Cloudflare jadi pintu depan: DNS `gridpos.my.id` diarahkan ke IP VPS (proxied), SSL/TLS mode **Full**, lalu Origin Rule mengarahkan traffic ke port `8443`.

### 1. Isi Secrets dan Variables GitHub

Buka repo GitHub → **Settings → Secrets and variables → Actions**.

Tab **Secrets**, tambah 1 secret:

| Name | Value |
| --- | --- |
| `SSH_PRIVATE_KEY` | isi file kunci deploy (`~/.ssh/deploy_gridpos`), disalin dari baris `-----BEGIN` sampai `-----END` |

Tab **Variables**, tambah 6 variable:

| Name | Value |
| --- | --- |
| `SSH_HOST` | `177.202.255.203` |
| `SSH_USER` | `murid3` |
| `SSH_KNOWN_HOSTS` | satu baris hasil `ssh-keyscan -t ed25519 177.202.255.203` |
| `STUDENT_ID` | `murid3` |
| `APP_DOMAIN` | `gridpos.my.id` |
| `CADDY_PORT` | `8443` |

Kunci deploy itu terpisah dari kunci SSH pribadi (`id_ed25519`). Kunci publiknya dipasang di `~/.ssh/authorized_keys` VPS, sedangkan kunci privatnya cuma disimpan di GitHub Secrets. Jangan pernah kirim kunci privat ke chat atau commit ke Git.

### 2. Siapkan `.env` production di VPS (sekali aja)

File `.env` production sengaja **tidak** ikut Git. Bikin langsung di server:

```bash
ssh murid3@177.202.255.203
mkdir -p ~/app
nano ~/app/.env
```

Isinya (ganti bagian huruf besar):

```env
APP_NAME=GridPOS
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:ISI_APP_KEY
APP_URL=https://gridpos.my.id
APP_TIMEZONE=Asia/Jakarta
LOG_CHANNEL=stderr
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
DB_PASSWORD=ISI_PASSWORD_DATABASE
POSTGRES_PASSWORD=ISI_PASSWORD_DATABASE
SEED_EMAIL=kasir@gridpos.test
SEED_PASSWORD=ISI_PASSWORD_KASIR
```

- `APP_KEY` bisa didapat dari `docker compose -f compose.yaml -f compose.dev.yml exec php php artisan key:generate --show` di laptop.
- `DB_PASSWORD` dan `POSTGRES_PASSWORD` harus sama persis. Password database cuma dibaca saat volume database pertama kali dibuat.
- `SEED_PASSWORD` dipakai waktu seeding pertama, jadi akun kasir di production nggak pakai password demo `password` lagi.

Simpan, lalu kunci izinnya:

```bash
chmod 600 ~/app/.env
ls -l ~/app/.env
```

### 3. Arahkan domain lewat Cloudflare

1. Daftarkan `gridpos.my.id` di Cloudflare (paket Free), lalu ganti nameserver domain di panel Cloudhost dengan dua nameserver dari Cloudflare. Tunggu status **Active**.
2. Di Cloudflare → **DNS → Records**, tambah record:
   - Type: `A`
   - Name: `@` (buat domain utama `gridpos.my.id`; kalau mau subdomain `app.gridpos.my.id`, isi `app` dan sesuaikan `APP_DOMAIN` + Origin Rule)
   - IPv4 address: `177.202.255.203`
   - Proxy status: **Proxied** (awan oranye)
   - TTL: Auto
3. Buka **SSL/TLS → Overview**, pilih mode **Full** (jangan Flexible atau Full strict).
4. Buka **Rules → Origin Rules → Create rule**:
   - Rule name: `port Caddy`
   - When incoming requests match: **Hostname** `equals` `gridpos.my.id`
   - Then: **Destination Port** `Rewrite to` `8443`
   - Klik **Deploy**.
5. Cek `dig +short gridpos.my.id`: hasilnya harus IP milik Cloudflare, bukan langsung `177.202.255.203`. Sebelum deploy pertama, buka domain bisa muncul error `521`—itu wajar karena Caddy belum jalan.

### 4. Deploy pertama dan migrasi database

Setelah GitHub Secrets/Variables terisi dan `.env` server siap, push ke `main`. Di tab **Actions**, tunggu `build` (dua kotak: app dan web), `test`, lalu `deploy` hijau.

Kalau deploy gagal dengan pesan `unauthorized` atau `pull access denied`, image GHCR masih privat. Buka profil GitHub → **Packages** → pilih package `GridPOS-app` dan `GridPOS-web` → **Package settings → Change visibility → Public**, lalu **Re-run failed jobs**.

Setelah deploy pertama sukses, masuk ke server dan siapin alias `dcp` sekali aja:

```bash
ssh murid3@177.202.255.203
echo "alias dcp='docker compose --env-file \$HOME/app/deploy.env -f \$HOME/app/compose.yaml -f \$HOME/app/compose.prod.yml'" >> ~/.bashrc
source ~/.bashrc
dcp ps
```

Harusnya ada 4 container jalan: `php`, `nginx`, `db`, dan `caddy`. Lalu jalankan migrasi + seeder sekali:

```bash
dcp exec php php artisan migrate --seed --force
```

Cek dari server:

```bash
curl -kI --resolve gridpos.my.id:8443:127.0.0.1 https://gridpos.my.id:8443
```

Kalau jawabannya `HTTP/2 200` (atau `302`) dan `https://gridpos.my.id` udah kebuka dengan ikon gembok, berarti selesai. Untuk deploy berikutnya cukup `git push origin main`; kalau ada perubahan skema database, jalankan `dcp exec php php artisan migrate --force`.

## Catatan

- Backend dan database jalan di Docker: Nginx, PHP-FPM, dan PostgreSQL. Database yang dipakai cuma PostgreSQL, nggak ada SQLite lagi.
- Mau matiin semua container development? Jalankan `docker compose -f compose.yaml -f compose.dev.yml down` dari root. Data tetap aman di volume `gridpos_pgdata`; jangan tambah `-v` kalau nggak mau database-nya ikut kehapus. Kalau mau lihat log, pakai `docker compose -f compose.yaml -f compose.dev.yml logs -f nginx php`.
- Di production, folder yang dipakai di server cuma `~/app` yang isinya `compose.yaml`, `compose.prod.yml`, `deploy.env` (dibuat otomatis workflow), `Caddyfile`, dan `.env` rahasia. Image `app` dan `web` ditarik dari GHCR setiap deploy.
- Frontend di production di-build jadi file statis di dalam image `web` (lewat target `assets` di `docker/Dockerfile`), terus dilayani Nginx bareng API Laravel di origin yang sama. Jadi nggak perlu jalanin Vite di server.
- Kunci privat deploy, password database, dan `.env` production nggak boleh masuk Git, chat, atau screenshot.
- Zona waktu backend pakai `Asia/Jakarta` lewat `APP_TIMEZONE` di `be/.env`. Kalau warungmu di zona waktu lain, tinggal ganti nilainya.
- Stok dikurangi di dalam transaksi database. Kalau ada menu yang stoknya kurang atau sedang disembunyikan, checkout dibatalkan dan stok nggak berubah setengah jalan.
- Item transaksi nyimpen nama dan harga menu saat terjual, jadi riwayat dan struk lama tetap utuh walaupun menunya diubah atau dihapus.
- Tombol **Cetak** di struk cuma mencetak area struk, bukan seluruh halaman.
- Keranjang kasir disimpan di `localStorage` browser (`gridpos_keranjang`). Pas halaman dibuka lagi, isinya dicocokkan dengan menu yang masih aktif dan stok yang tersedia; setelah transaksi berhasil, keranjang dikosongkan.
- CSV riwayat pakai UTF-8 dengan BOM biar huruf dan angka nggak berantakan waktu dibuka di Excel. Isinya ngikutin filter yang lagi aktif di halaman riwayat.
- Kalau port Nginx development mau diganti, ubah mapping `8080:80` di `compose.dev.yml`, lalu sesuaikan target proxy di `fe/vite.config.js` (atau ganti `VITE_API_URL` di `fe/.env` ke alamat lengkap). Setelah itu jalankan ulang `docker compose -f compose.yaml -f compose.dev.yml up -d` dan restart `npm run dev`. Kode backend di-mount ke container, jadi perubahan di folder `be/` langsung kebaca tanpa restart.

## Ide Kalau Mau Dikembangin Lagi

- Metode pembayaran lain (QRIS, kartu debit/kredit) dan diskon/pajak.
- Export laporan ke Excel atau PDF dengan format yang lebih rapi (CSV-nya sudah ada).
- Beberapa akun kasir dengan peran admin dan kasir.
