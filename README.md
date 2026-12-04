# Palugada Store

Website toko gadget bekas untuk HP, smartwatch, dan tablet/iPad. Pembeli bisa melihat katalog, memesan, dan membayar lewat QRIS atau transfer. Kasir memeriksa pembayaran. Pemilik mengelola produk, akun kasir, dan laporan penjualan.

Berbeda dari toko online biasa, **setiap produk adalah satu unit fisik**. Setiap unit punya IMEI atau nomor seri, kondisi, dan foto sendiri, jadi tidak ada "stok 10 buah". Sebelum membeli, pembeli bisa melihat hasil inspeksi setiap unit: battery health, status iCloud, kondisi fisik, kelengkapan, dan checklist QC.

## Fitur

**Pembeli**

- Katalog dengan pencarian dan filter: jenis perangkat (HP, Smartwatch, Tablet / iPad), brand, kapasitas penyimpanan, dan "hanya yang ready".
- Halaman detail unit: foto, harga, hasil inspeksi, garansi toko, IMEI yang disensor, dan tombol tanya lewat WhatsApp.
- Keranjang, checkout, dan pembayaran QRIS atau transfer bank dengan mengunggah bukti bayar.
- Halaman pesanan untuk memantau status, dan halaman **Akun Saya**.

**Kasir** (menu **Meja Kasir**)

- Memeriksa bukti bayar, lalu menerima atau menolaknya dengan alasan.
- Menandai pesanan yang unitnya sudah diambil di toko.
- Membatalkan pesanan yang belum dibayar.

**Pemilik**

- **Dashboard**: ringkasan toko dan daftar unit yang sedang di-booking.
- **Produk**: tambah, ubah, arsipkan, dan hapus unit. Pemilik juga mengunggah foto, mengisi checklist QC, menandai unit unggulan, dan mengubah status unit menjadi Tersedia, Booking, atau Terjual. Model iPhone dipilih dari daftar resmi, sehingga pilihan storage dan warnanya tidak bisa salah.
- **Akun Kasir**: membuat akun kasir, menonaktifkan akun, dan mengganti password.
- **Laporan**: laporan penjualan.
- Pemilik juga bisa membuka **Meja Kasir**.

**Aturan yang berjalan otomatis**

- Unit dikunci saat pesanan dibuat, bukan saat masuk keranjang. Checkout memakai transaksi database dan penguncian baris, jadi dua pembeli tidak bisa membeli unit yang sama.
- Pesanan yang belum dibayar **batal otomatis setelah 24 jam**, dan unitnya kembali Ready.
- Setelah bukti bayar ditolak, pembeli punya waktu paling sedikit 6 jam untuk mengunggah ulang.
- Satu pembeli maksimal punya 3 pesanan yang belum lunas.
- Akun kasir yang dinonaktifkan langsung dikeluarkan, walaupun sedang login.
- Login dibatasi 5 kali gagal per menit, pendaftaran 6 kali per menit, dan unggah bukti 10 kali per menit.

Batas waktu dan jumlah pesanan di atas bisa diubah di `config/palugada.php`.

## Teknologi

| Bagian                          | Teknologi                                                  |
| ------------------------------- | ---------------------------------------------------------- |
| Backend                         | [Laravel 13](https://laravel.com) (PHP)                    |
| Frontend                        | React 19 + TypeScript                                      |
| Penghubung backend dan frontend | [Inertia.js](https://inertiajs.com) v3, tanpa API terpisah |
| Tampilan                        | Tailwind CSS v4                                            |
| Alamat halaman di frontend      | Laravel Wayfinder                                          |
| Build tampilan                  | Vite (Vite+)                                               |
| Database                        | MySQL/MariaDB di laptop, PostgreSQL (Supabase) di hosting  |
| Tes dan pemeriksaan kode        | Pest, PHPStan (Larastan), Pint                             |

## Kebutuhan

- **PHP 8.4.1 atau lebih baru.** Cek dengan `php -v`. PHP bawaan XAMPP bisa jadi lebih lama.
- **Composer** 2
- **Node.js 22** atau lebih baru, beserta npm
- **MySQL atau MariaDB**, misalnya lewat XAMPP
- **Git**

## Cara memasang

**1. Ambil kode dan pasang paketnya:**

```bash
git clone https://github.com/yusufchocs/palugada-store.git
cd palugada-store
composer install
npm install
```

**2. Buat file pengaturan:**

```bash
cp .env.example .env
php artisan key:generate
```

Di Windows PowerShell, ganti `cp` dengan `Copy-Item .env.example .env`.

**3. Buat database kosong** bernama `palugada_shop` dengan collation `utf8mb4_unicode_ci`. Contohnya lewat phpMyAdmin di http://localhost/phpmyadmin.

Pengaturan database di `.env` sudah disiapkan untuk XAMPP bawaan: user `root` tanpa password. Ubah `DB_USERNAME` dan `DB_PASSWORD` kalau pengaturan MySQL Anda berbeda.

**4. Buat tabel dan isi data awal:**

```bash
php artisan migrate --seed
```

Perintah ini membuat semua tabel, akun pemilik, 8 brand, dan 6 produk contoh tanpa foto.

Cara lain tanpa perintah di atas: import file `database/palugada_shop.sql` lewat phpMyAdmin, lalu jalankan `php artisan migrate`.

**5. Siapkan folder foto dan password pemilik:**

```bash
php artisan storage:link
php artisan admin:password
```

Akun pemilik belum bisa dipakai sebelum password diatur. Password minimal 12 karakter, dan ketikannya tidak terlihat di layar.

**6. Siapkan tampilan, lalu jalankan:**

```bash
npm run build
php artisan serve --port=8001
```

Buka http://127.0.0.1:8001, lalu masuk lewat halaman `/login` dengan email `admin@palugada.test` dan password dari langkah 5.

## Akun dan hak akses

Semua peran masuk lewat halaman yang sama, yaitu `/login`.

| Peran       | Cara punya akun                                                   | Halaman yang bisa dibuka                                               |
| ----------- | ----------------------------------------------------------------- | ---------------------------------------------------------------------- |
| **Pembeli** | Daftar sendiri lewat tombol **Daftar**                            | Katalog, keranjang, checkout, pesanan, **Akun Saya**                   |
| **Kasir**   | Dibuat pemilik di menu **Akun Kasir**                             | **Meja Kasir**                                                         |
| **Pemilik** | `admin@palugada.test`, password dari `php artisan admin:password` | **Dashboard**, **Produk**, **Meja Kasir**, **Laporan**, **Akun Kasir** |

## Mencoba alur belanja

1. Pemilik membuat satu akun kasir di **Akun Kasir**, lalu menambah unit lewat **Produk** → **Tambah Unit**.
2. Pembeli mendaftar, menekan **Tambah ke Keranjang**, checkout, lalu menekan **Buat Pesanan**.
3. Pembeli memilih QRIS atau transfer, menekan **Kirim Bukti** setelah memilih foto bukti bayar, lalu menekan **Chat Kasir**.
4. Kasir membuka **Meja Kasir**, lalu menekan **Terima pembayaran** atau **Tolak**.
5. Setelah unit diserahkan di toko, kasir menekan **Tandai sudah diambil**.
6. Pemilik melihat hasilnya di **Laporan**.

Untuk menjalankan dua peran bersamaan, pakai dua browser berbeda, atau satu jendela biasa dan satu jendela penyamaran.

## Alur status pesanan

```mermaid
stateDiagram-v2
    direction LR
    [*] --> PENDING_PAYMENT: Buat Pesanan
    PENDING_PAYMENT --> PAYMENT_REVIEW: pembeli kirim bukti
    PAYMENT_REVIEW --> PAID: kasir terima
    PAYMENT_REVIEW --> PENDING_PAYMENT: kasir tolak
    PAID --> COMPLETED: unit diambil
    PENDING_PAYMENT --> CANCELLED: dibatalkan atau lewat 24 jam
```

Status unit ikut berubah:

- `AVAILABLE` (di admin tertulis Tersedia, di toko tertulis Ready) menjadi `BOOKING` saat pesanan dibuat.
- `BOOKING` menjadi `SOLD` saat pembayaran diterima.
- Kalau pesanan batal, unit kembali menjadi `AVAILABLE`.

Pemilik juga bisa mengubah status unit secara manual di halaman **Produk**.

Hanya pesanan yang belum dibayar yang bisa dibatalkan. Pesanan yang buktinya sedang diperiksa harus diterima atau ditolak dulu oleh kasir.

## Pengaturan toko di `.env`

| Isian                                                                                 | Kegunaan                                                                                                                                       |
| ------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------- |
| `STORE_NAME`, `STORE_TAGLINE`, `STORE_ADDRESS`, `STORE_OPENING_HOURS`                 | Identitas toko yang tampil di web                                                                                                              |
| `STORE_WHATSAPP`                                                                      | Nomor WhatsApp kasir, diawali `62`. Bawaannya nomor contoh                                                                                     |
| `STORE_INSTAGRAM`, `STORE_EMAIL`, `STORE_YOUTUBE`, `STORE_TIKTOK`                     | Tautan di footer                                                                                                                               |
| `STORE_MAPS_URL`, `STORE_MAPS_EMBED_URL`                                              | Tombol petunjuk arah dan peta di beranda                                                                                                       |
| `STORE_TIMEZONE`                                                                      | Zona waktu laporan. Bawaannya `Asia/Makassar` (WITA)                                                                                           |
| `PAYMENT_BANK_1_NAME`, `PAYMENT_BANK_1_ACCOUNT_NUMBER`, `PAYMENT_BANK_1_ACCOUNT_NAME` | Rekening tujuan transfer. Ganti angka `1` dengan `2` atau `3` untuk rekening berikutnya. Satu rekening baru tampil kalau ketiga isiannya diisi |
| `PAYMENT_QRIS_IMAGE`                                                                  | Lokasi gambar QRIS di dalam folder `public`, misalnya `images/qris.png`                                                                        |
| `ADMIN_EMAIL`, `ADMIN_NAME`, `ADMIN_USERNAME`                                         | Data akun pemilik yang dibuat oleh seeder                                                                                                      |
| `PRODUCT_IMAGES_DISK`, `PAYMENT_PROOF_DISK`                                           | Tempat menyimpan foto unit dan bukti bayar. Di laptop `public` dan `local`, di hosting `supabase` dan `supabase_private`                       |

Selama rekening dan QRIS belum diisi, halaman bayar menampilkan data **contoh** beserta peringatan agar tidak mengirim uang sungguhan.

## Mode pengembangan

Saat mengubah tampilan, jalankan:

```bash
composer run dev
```

Perintah ini menyalakan server Laravel di http://127.0.0.1:8000 sekaligus Vite. Setiap file yang disimpan langsung terlihat di browser tanpa refresh. Kalau tidak memakai mode ini, jalankan `npm run build` lagi setiap selesai mengubah tampilan.

## Struktur folder

```
app/
├── Http/Controllers/   # "otak" setiap halaman: Admin/, Cashier/, Auth/, dan lainnya
├── Http/Requests/      # aturan isian form (validasi)
├── Http/Middleware/    # penjaga: hak akses, akun nonaktif, pembatalan otomatis
├── Models/             # User, Brand, Product, Order, OrderItem
├── Enums/              # pilihan tetap: status pesanan, status unit, peran, jenis perangkat
└── Support/            # logika panjang: keranjang, checkout, laporan, daftar iPhone
config/palugada.php     # pengaturan toko, pembayaran, dan aturan pesanan
database/
├── migrations/         # struktur tabel
├── seeders/            # data awal: akun pemilik, brand, produk contoh
└── palugada_shop.sql   # pengganti "migrate --seed" untuk impor lewat phpMyAdmin
resources/js/
├── pages/              # satu file = satu halaman (React)
├── components/         # potongan tampilan yang dipakai berulang
└── layouts/            # kerangka halaman: toko, admin, login
routes/
├── web.php             # alamat halaman toko, akun, keranjang, pesanan, kasir
└── admin.php           # alamat halaman pemilik (/admin/...)
tests/                  # tes otomatis (Pest)
Dockerfile, docker/     # resep server untuk hosting di Render (lihat HOSTING.md)
```

Setiap fitur hampir selalu melewati tiga bagian: **route → controller → page**. Contohnya, alamat `/products` diatur di `routes/web.php`, diproses oleh `app/Http/Controllers/CatalogController.php`, lalu ditampilkan oleh `resources/js/pages/products/index.tsx`.

Folder `resources/js/actions`, `resources/js/routes`, dan `resources/js/wayfinder` dibuat otomatis oleh Wayfinder saat `npm run build` atau `composer run dev`. Jangan diedit.

## Database

| Tabel         | Isi                                                              |
| ------------- | ---------------------------------------------------------------- |
| `users`       | Semua akun. Kolom `role` berisi `BUYER`, `CASHIER`, atau `OWNER` |
| `brands`      | Daftar merek                                                     |
| `products`    | Unit gadget. Satu baris = satu unit fisik                        |
| `cart_items`  | Isi keranjang pembeli                                            |
| `orders`      | Pesanan: status, total, batas bayar, dan data pembayaran         |
| `order_items` | Salinan unit dan harga saat dipesan                              |

Tabel bawaan Laravel: `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, dan `migrations`.

```mermaid
erDiagram
    users ||--o{ orders : "memesan"
    users ||--o{ cart_items : "menyimpan"
    brands ||--o{ products : "punya"
    products ||--o{ cart_items : "masuk ke"
    products ||--o{ order_items : "dipesan di"
    orders ||--|{ order_items : "berisi"
```

File tidak disimpan di database, hanya lokasinya:

- Foto produk ada di `storage/app/public/products/{id}/`.
- Bukti pembayaran disimpan privat di `storage/app/private/payment-proofs/{id}/`.

## Tes

```bash
php artisan test
```

Tes memakai database SQLite sementara di memori, jadi database Anda tidak tersentuh.

Untuk menjalankan semua pemeriksaan sekaligus (format, lint, tipe TypeScript, PHPStan, dan semua tes), jalankan perintah di bawah. GitHub Actions menjalankan pemeriksaan yang sama setiap kali ada push.

```bash
composer ci:check
```

## Menjalankan di server

Website ini butuh hosting yang bisa menjalankan **PHP 8.4.1 atau lebih baru**. Hosting statis tidak bisa dipakai.

**Gratis dengan Render + Supabase:** ikuti [HOSTING.md](HOSTING.md). Render menjalankan program lewat `Dockerfile`. Supabase menyimpan database PostgreSQL, foto unit, dan bukti bayar.

**Hosting PHP biasa (cPanel atau VPS) dengan MySQL atau MariaDB:**

1. Arahkan document root ke folder `public/`.
2. Di `.env`, isi `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` dengan alamat web Anda.
3. Jalankan:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan db:seed --class=AdminSeeder --force
php artisan db:seed --class=BrandSeeder --force
php artisan admin:password
php artisan storage:link
php artisan optimize
```

Dua perintah `db:seed` di atas hanya membuat akun pemilik dan daftar brand, tanpa produk contoh.

## Kalau ada masalah

| Pesan atau gejala                        | Penyebab dan solusi                                                                                                                                              |
| ---------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `Connection refused` atau error `2002`   | MySQL belum menyala                                                                                                                                              |
| `Unknown database 'palugada_shop'`       | Database belum dibuat (langkah 3)                                                                                                                                |
| `Access denied for user`                 | `DB_USERNAME` atau `DB_PASSWORD` di `.env` salah                                                                                                                 |
| `Unable to locate file in Vite manifest` | Jalankan `npm run build`                                                                                                                                         |
| Perubahan tampilan tidak muncul          | Jalankan `npm run build`, atau pakai `composer run dev`                                                                                                          |
| Foto produk tidak muncul                 | Jalankan `php artisan storage:link`. Kalau folder proyek disalin dari laptop lain, ganti nama folder `public/storage` yang lama, lalu jalankan perintah itu lagi |
| Pemilik tidak bisa login                 | Jalankan `php artisan admin:password`                                                                                                                            |
| Kasir tidak bisa login                   | Pemilik mengecek akunnya di **Akun Kasir**: apakah aktif, atau perlu ganti password                                                                              |
| Produk tidak bisa dibeli                 | Harga belum diisi, atau unit sedang tidak Ready                                                                                                                  |
| Email lupa password tidak masuk          | Bawaannya email tidak dikirim sungguhan (`MAIL_MAILER=log`). Isinya tercatat di `storage/logs/laravel.log`                                                       |

## Catatan untuk pengembang

- Ubah struktur tabel lewat **migration baru** (`php artisan make:migration nama_perubahan`). Jangan mengedit migration lama yang sudah dibagikan.
- Migration dan query harus jalan di MySQL/MariaDB (laptop), PostgreSQL (hosting), dan SQLite (tes). Hindari SQL khusus satu database.
- Untuk kolom waktu yang wajib diisi, pakai `dateTime()`, bukan `timestamp()`. MariaDB bisa menimpa kolom `timestamp` yang wajib setiap kali barisnya diubah. Tes `tests/Feature/MigrationColumnTest.php` memeriksa aturan ini.
- `migrate:fresh`, `migrate:refresh`, dan `db:wipe` **menghapus semua data**. Jangan jalankan pada database yang datanya ingin disimpan.
- Jangan commit `.env`, file `.sql` hasil export database sendiri, atau bukti pembayaran. File-file itu bisa berisi data pribadi.
- Setelah mengubah migration atau seeder, buat ulang `database/palugada_shop.sql` dari database kosong yang baru di-`migrate --seed`.
- Jalankan `composer ci:check` sebelum push.
