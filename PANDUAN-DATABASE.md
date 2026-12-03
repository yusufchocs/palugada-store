# Panduan Pemasangan dan Database Palugada Store

Ini versi e-commerce Palugada: ada harga, keranjang, pesanan, pembayaran QRIS atau transfer yang dikonfirmasi kasir, dan tiga hak akses.

GitHub hanya menyimpan **kode**. Setiap anggota tim membuat database **sendiri** di laptopnya. Tabelnya tidak perlu dibuat satu per satu, karena Laravel yang membuatnya lewat migration.

| Bagian                                                                      | Ikut di GitHub? |
| --------------------------------------------------------------------------- | --------------- |
| Struktur tabel (`database/migrations`)                                      | Ya              |
| Data awal (`database/seeders`): akun pemilik, daftar merek, 6 produk contoh | Ya              |
| Data di MySQL milik anggota tim lain (produk, akun, pesanan)                | Tidak           |
| Foto produk (`storage/app/public/products`)                                 | Tidak           |
| Bukti pembayaran (`storage/app/private/payment-proofs`)                     | Tidak           |
| File `.env`                                                                 | Tidak           |

> **Pakai database sendiri, `palugada_shop`.** Versi pertama web Palugada memakai database `palugada`. Jangan mengarahkan versi ini ke database tersebut, karena migration akan mengubah tabelnya.

## 1. Yang perlu dipasang

- XAMPP (yang dipakai MySQL-nya)
- PHP 8.4.1 atau lebih baru. Cek dengan `php -v`, karena PHP bawaan XAMPP bisa jadi lebih lama.
- Composer
- Node.js 22 atau lebih baru
- Git

## 2. Pasang pertama kali

Semua perintah dijalankan di PowerShell, satu per satu.

**a. Ambil kode.** Minta alamat repo kepada pemilik repo. Kalau repo-nya privat, Anda juga harus ditambahkan sebagai kolaborator. Setelah clone, masuk ke folder proyeknya, lalu:

```powershell
composer install
```

**b. Buat file pengaturan:**

```powershell
Copy-Item .env.example .env
```

```powershell
php artisan key:generate
```

Bagian database di `.env` sudah disiapkan untuk XAMPP bawaan (user `root`, tanpa password). Ubah hanya kalau pengaturan MySQL Anda berbeda.

**c. Buat database kosong.** Nyalakan **MySQL** di XAMPP Control Panel (nyalakan juga **Apache** untuk phpMyAdmin). Buka http://localhost/phpmyadmin, pilih **New**, lalu buat database bernama `palugada_shop`.

**d. Buat tabel dan isi data awal:**

```powershell
php artisan migrate --seed
```

Atau, tanpa perintah di atas: di phpMyAdmin pilih database `palugada_shop`, lalu **Import** file `database/palugada_shop.sql`. Hasilnya sama, yaitu semua tabel, akun pemilik, daftar merek, dan 6 produk contoh. Setelah import, jalankan `php artisan migrate` untuk berjaga-jaga.

```powershell
php artisan storage:link
```

**e. Buat password pemilik.** Perintah ini wajib, karena akun pemilik belum bisa dipakai sebelum password diatur:

```powershell
php artisan admin:password
```

Password minimal 12 karakter. Ketikannya tidak terlihat di layar.

**f. Siapkan tampilan, lalu jalankan:**

```powershell
npm install
```

```powershell
npm run build
```

```powershell
php artisan serve --port=8001
```

Buka http://127.0.0.1:8001. Pakai `127.0.0.1`, bukan `localhost`, supaya login tidak bentrok dengan web Palugada versi pertama kalau keduanya dijalankan di satu laptop.

Produk contoh belum punya foto. Unggah lewat halaman **Produk**, atau pakai bagian 5.

## 3. Tiga hak akses

Semua peran masuk lewat halaman yang sama: http://127.0.0.1:8001/login

| Peran              | Cara punya akun                                       | Halamannya                                                             |
| ------------------ | ----------------------------------------------------- | ---------------------------------------------------------------------- |
| **Pembeli**        | Daftar sendiri lewat tombol **Daftar**                | Katalog, keranjang, checkout, **Akun Saya**                            |
| **Kasir**          | Dibuat pemilik di menu **Akun Kasir**                 | **Meja Kasir**                                                         |
| **Pemilik (root)** | `admin@palugada.test`, password dari `admin:password` | **Dashboard**, **Produk**, **Meja Kasir**, **Laporan**, **Akun Kasir** |

### Alur untuk demo

1. Pemilik membuat satu akun kasir, dan memastikan produk sudah punya harga.
2. Pembeli mendaftar, memasukkan unit ke keranjang, checkout, lalu **Buat Pesanan**.
3. Pembeli memilih QRIS atau transfer, mengunggah bukti, lalu menekan **Chat Kasir**.
4. Kasir membuka **Meja Kasir**, mengecek uang masuk, lalu menekan **Terima pembayaran** atau **Tolak**.
5. Setelah unit diserahkan di toko, kasir menekan **Tandai sudah diambil**.
6. Pemilik melihat hasilnya di **Laporan**.

Untuk menjalankan dua peran bersamaan, pakai dua browser berbeda, atau satu jendela biasa dan satu jendela penyamaran.

### Aturan pesanan

- Satu produk adalah satu unit. Unit baru dikunci saat pesanan dibuat, bukan saat masuk keranjang.
- Pesanan yang belum dibayar **batal otomatis setelah 24 jam**. Pemeriksaannya berjalan saat ada yang membuka web.
- Pesanan yang buktinya sedang diperiksa tidak batal otomatis.
- Setelah bukti ditolak, pembeli punya waktu paling sedikit 6 jam untuk mengunggah ulang.
- Satu pembeli maksimal punya 3 pesanan yang belum lunas.
- Pesanan yang sudah lunas tidak bisa dibatalkan lewat web.

Angka-angka itu bisa diubah di `config/palugada.php`.

## 4. Pengaturan toko di `.env`

| Isian                                                                                 | Kegunaan                                                                                                                              |
| ------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------- |
| `STORE_WHATSAPP`                                                                      | Nomor kasir, diawali 62. **Bawaannya nomor contoh**                                                                                   |
| `PAYMENT_BANK_1_NAME`, `PAYMENT_BANK_1_ACCOUNT_NUMBER`, `PAYMENT_BANK_1_ACCOUNT_NAME` | Rekening tujuan. Ganti angka `1` dengan `2` atau `3` untuk rekening berikutnya. Satu rekening baru tampil kalau ketiga isiannya diisi |
| `PAYMENT_QRIS_IMAGE`                                                                  | Gambar QRIS di dalam folder `public`, misalnya `images/qris.png`                                                                      |
| `STORE_TIMEZONE`                                                                      | Zona waktu untuk laporan, bawaannya `Asia/Makassar` (WITA)                                                                            |

Selama rekening atau QRIS dikosongkan, halaman bayar menampilkan data **contoh** dengan peringatan agar tidak mengirim uang sungguhan.

## 5. Setelah `git pull`

```powershell
git pull
```

```powershell
composer install
```

```powershell
php artisan migrate
```

```powershell
npm install
```

```powershell
npm run build
```

## 6. Kalau ingin datanya sama persis (opsional)

Database setiap orang terpisah. Produk yang ditambahkan satu orang **tidak** muncul di laptop orang lain. Untuk menyalin data, pemilik data mengirim ini **secara pribadi** (misalnya Google Drive yang aksesnya terbatas):

1. File `.sql`: di phpMyAdmin pilih database `palugada_shop`, lalu **Export**.
2. Folder `storage/app/public/products`, berisi foto produk.
3. Folder `storage/app/private/payment-proofs`, hanya kalau pesanan beserta buktinya memang perlu ikut.

Penerima:

1. Membuat database `palugada_shop` yang **kosong**. Kalau sudah ada isinya, cadangkan dulu karena akan diganti.
2. Memilih database itu di phpMyAdmin, lalu **Import** file `.sql`. Langkah `php artisan migrate --seed` dilewati.
3. Menyalin folder foto (dan bukti) ke lokasi yang sama.
4. Menjalankan `php artisan migrate`, `php artisan storage:link`, lalu `php artisan admin:password`.

File `.sql` berisi akun, nomor HP pembeli, data sesi login, dan IMEI. Bukti pembayaran bisa berisi data rekening. **Jangan** memasukkannya ke GitHub atau membagikannya di grup terbuka.

## 7. Daftar tabel

| Tabel                                | Isinya                                                     |
| ------------------------------------ | ---------------------------------------------------------- |
| `users`                              | Semua akun. Kolom `role`: `BUYER`, `CASHIER`, atau `OWNER` |
| `products`                           | Unit HP dan harganya. Satu baris = satu unit fisik (IMEI)  |
| `brands`                             | Merek                                                      |
| `cart_items`                         | Isi keranjang pembeli                                      |
| `orders`                             | Pesanan: status, total, batas bayar, data pembayaran       |
| `order_items`                        | Salinan unit dan harga saat dipesan                        |
| `sessions`                           | Sesi login                                                 |
| `password_reset_tokens`              | Token untuk lupa password                                  |
| `cache`, `cache_locks`               | Data sementara Laravel                                     |
| `jobs`, `job_batches`, `failed_jobs` | Antrean bawaan Laravel (saat ini belum dipakai)            |
| `migrations`                         | Catatan migration yang sudah dijalankan                    |

Hubungan antartabel:

- `orders.user_id` → `users.id` (pembeli). Akun yang punya pesanan tidak bisa dihapus.
- `orders.confirmed_by` → `users.id` (yang menerima pembayaran).
- `order_items.order_id` → `orders.id`. `order_items.product_id` → `products.id`, dan menjadi kosong kalau produknya dihapus. Nama dan harganya tetap tersimpan.
- `cart_items` → `users.id` dan `products.id`.
- `products.brand_id` → `brands.id`. Menghapus merek dari database **ikut menghapus semua produknya**.
- `products.created_by_admin` → `users.id` (yang memasukkan unit).

Status unit: `AVAILABLE` (Ready, bisa dibeli), `BOOKING` (Tidak Ready), `SOLD` (tidak tampil di katalog).

Status pesanan: `PENDING_PAYMENT` → `PAYMENT_REVIEW` → `PAID` → `COMPLETED`, atau `CANCELLED`.

Foto produk disimpan di `storage/app/public/products/{id}/`. Bukti pembayaran disimpan privat di `storage/app/private/payment-proofs/{id}/`. Database hanya menyimpan lokasinya.

## 8. Aturan kerja tim

- **Mengubah struktur tabel harus lewat migration baru** (`php artisan make:migration nama_perubahan`). Jangan mengubahnya langsung di phpMyAdmin, karena anggota lain tidak akan mendapat perubahannya.
- **Jangan mengedit migration lama** yang sudah dibagikan. Laravel tidak akan menjalankannya lagi.
- **Untuk waktu yang wajib diisi, pakai `dateTime()`, bukan `timestamp()`.** MariaDB bawaan XAMPP bisa menimpa kolom `timestamp` yang wajib setiap kali barisnya diubah. Tes otomatis memeriksa aturan ini.
- **Jangan menjalankan `migrate:fresh`, `migrate:refresh`, atau `db:wipe`** pada database yang datanya ingin disimpan. Semuanya menghapus data.
- **Jangan commit** `.env`, file `.sql` hasil export database sendiri, bukti pembayaran, atau password. Satu-satunya file `.sql` di repo adalah `database/palugada_shop.sql`, yang dibuat dari migration dan seeder sehingga tidak berisi data pribadi.
- Setelah menambah migration atau mengubah seeder, buat ulang `database/palugada_shop.sql` dari database kosong yang baru di-`migrate --seed`, bukan dari database yang sudah dipakai.
- `php artisan db:seed` aman dijalankan ulang: password pemilik yang sudah ada tidak diubah, dan produk contoh yang sudah ada tidak digandakan.
- Sebelum push, jalankan `composer ci:check`. Tesnya memakai database sementara di memori, jadi database Anda tidak tersentuh.

## 9. Kalau ada masalah

| Pesan atau gejala                        | Penyebab dan solusi                                                         |
| ---------------------------------------- | --------------------------------------------------------------------------- |
| `Connection refused` atau error `2002`   | MySQL belum menyala                                                         |
| `Unknown database 'palugada_shop'`       | Database belum dibuat (langkah 2c)                                          |
| `Access denied for user`                 | `DB_USERNAME` atau `DB_PASSWORD` di `.env` salah                            |
| Foto tidak muncul                        | Jalankan `php artisan storage:link`, dan pastikan folder foto sudah disalin |
| `Unable to locate file in Vite manifest` | Jalankan `npm run build`                                                    |
| Pemilik tidak bisa login                 | Jalankan `php artisan admin:password`                                       |
| Kasir tidak bisa login                   | Pemilik mengecek akunnya di **Akun Kasir** (aktif, atau ganti password)     |
| Produk tidak bisa dibeli                 | Harga belum diisi, atau unit sedang Tidak Ready                             |
| Email lupa password tidak masuk          | Email belum dikirim sungguhan; isinya tercatat di `storage/logs`            |

Matikan MySQL lewat tombol **Stop** di XAMPP sebelum mematikan laptop, supaya database tidak rusak.
