# Panduan Database untuk Tim Palugada

GitHub hanya menyimpan **kode**. Setiap anggota tim membuat database **sendiri** di laptopnya. Tabelnya tidak perlu dibuat satu per satu, karena Laravel yang membuatnya lewat migration.

| Bagian                                                                    | Ikut di GitHub? |
| ------------------------------------------------------------------------- | --------------- |
| Struktur tabel (`database/migrations`)                                    | Ya              |
| Data awal (`database/seeders`): akun admin, daftar merek, 6 produk contoh | Ya              |
| Data di MySQL milik anggota tim lain                                      | Tidak           |
| Foto produk (`storage/app/public/products`)                               | Tidak           |
| File `.env`                                                               | Tidak           |

## 1. Yang perlu dipasang

- XAMPP (yang dipakai MySQL-nya)
- PHP 8.4.1 atau lebih baru. Cek dengan `php -v`, karena PHP bawaan XAMPP bisa jadi lebih lama.
- Composer
- Node.js 22 atau lebih baru
- Git

## 2. Pasang pertama kali

Semua perintah dijalankan di PowerShell, satu per satu.

**a. Ambil kode** (repo privat, jadi pemilik repo harus menambahkan Anda sebagai kolaborator dulu):

```powershell
git clone https://github.com/yusufchocs/palugada.git
```

```powershell
cd palugada
```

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

**c. Buat database kosong.** Nyalakan **MySQL** di XAMPP Control Panel (nyalakan juga **Apache** untuk phpMyAdmin). Buka http://localhost/phpmyadmin, pilih **New**, lalu buat database bernama `palugada`.

**d. Buat tabel dan isi data awal:**

```powershell
php artisan migrate --seed
```

```powershell
php artisan storage:link
```

**e. Buat password admin Anda sendiri.** Perintah ini wajib, karena akun admin belum bisa dipakai sebelum password diatur:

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
php artisan serve
```

- Toko: http://localhost:8000
- Admin: http://localhost:8000/adminlogin, dengan email `admin@palugada.test`

Produk contoh belum punya foto. Unggah lewat halaman admin, atau pakai bagian 4.

## 3. Setelah `git pull`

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

> **Peringatan untuk yang sudah memasang versi lama (sebelum November 2026 akhir).** `php artisan migrate` akan **menghapus** kolom harga serta tabel `orders`, `users`, dan `passkeys`, beserta isinya. Fitur-fitur itu sudah tidak ada. Kalau datanya masih dibutuhkan, ekspor database lewat phpMyAdmin dulu.

## 4. Kalau ingin datanya sama persis (opsional)

Database setiap orang terpisah. Produk yang ditambahkan satu orang **tidak** muncul di laptop orang lain. Untuk menyalin data, pemilik data mengirim dua hal **secara pribadi** (misalnya Google Drive yang aksesnya terbatas):

1. File `.sql`: di phpMyAdmin pilih database `palugada`, lalu **Export**.
2. Folder `storage/app/public/products`, berisi foto produk.

Penerima:

1. Membuat database `palugada` yang **kosong**. Kalau sudah ada isinya, cadangkan dulu karena akan diganti.
2. Memilih database itu di phpMyAdmin, lalu **Import** file `.sql`. Langkah `php artisan migrate --seed` dilewati.
3. Menyalin folder foto ke lokasi yang sama.
4. Menjalankan `php artisan migrate`, `php artisan storage:link`, lalu `php artisan admin:password`.

File `.sql` berisi akun admin, data sesi login, dan IMEI. **Jangan** memasukkannya ke GitHub atau membagikannya di grup terbuka.

## 5. Daftar tabel

| Tabel                                | Isinya                                                     |
| ------------------------------------ | ---------------------------------------------------------- |
| `products`                           | Unit HP. Satu baris = satu unit fisik, dibedakan oleh IMEI |
| `brands`                             | Merek                                                      |
| `admins`                             | Akun pengelola toko (password disimpan sebagai hash)       |
| `sessions`                           | Sesi login                                                 |
| `password_reset_tokens`              | Token untuk lupa password                                  |
| `cache`, `cache_locks`               | Data sementara Laravel                                     |
| `jobs`, `job_batches`, `failed_jobs` | Antrean bawaan Laravel (saat ini belum dipakai)            |
| `migrations`                         | Catatan migration yang sudah dijalankan                    |

Hubungan antartabel:

- `products.brand_id` menunjuk ke `brands.id`. Menghapus merek dari database **ikut menghapus semua produknya**.
- `products.created_by_admin` menunjuk ke `admins.id`. Kalau admin dihapus, kolom ini menjadi kosong.

Status unit: `AVAILABLE` (tampil, Ready), `BOOKING` (tampil, Tidak Ready), `SOLD` (tidak tampil di katalog).

Foto disimpan sebagai file di `storage/app/public/products/{id}/`. Database hanya menyimpan lokasinya.

## 6. Aturan kerja tim

- **Mengubah struktur tabel harus lewat migration baru** (`php artisan make:migration nama_perubahan`). Jangan mengubahnya langsung di phpMyAdmin, karena anggota lain tidak akan mendapat perubahannya.
- **Jangan mengedit migration lama** yang sudah dijalankan. Laravel tidak akan menjalankannya lagi.
- **Jangan menjalankan `migrate:fresh`, `migrate:refresh`, atau `db:wipe`** pada database yang datanya ingin disimpan. Semuanya menghapus data.
- **Jangan commit** `.env`, file `.sql`, atau password.
- `php artisan db:seed` aman dijalankan ulang: password admin yang sudah ada tidak diubah, dan produk contoh yang sudah ada tidak digandakan.
- Sebelum push, jalankan `composer ci:check`.

## 7. Kalau ada masalah

| Pesan atau gejala                        | Penyebab dan solusi                                                         |
| ---------------------------------------- | --------------------------------------------------------------------------- |
| `Connection refused` atau error `2002`   | MySQL belum menyala                                                         |
| `Unknown database 'palugada'`            | Database belum dibuat (langkah 2c)                                          |
| `Access denied for user`                 | `DB_USERNAME` atau `DB_PASSWORD` di `.env` salah                            |
| Foto tidak muncul                        | Jalankan `php artisan storage:link`, dan pastikan folder foto sudah disalin |
| `Unable to locate file in Vite manifest` | Jalankan `npm run build`                                                    |
| Tidak bisa login admin                   | Jalankan `php artisan admin:password`                                       |

Matikan MySQL lewat tombol **Stop** di XAMPP sebelum mematikan laptop, supaya database tidak rusak.
