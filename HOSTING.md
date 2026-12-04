# Hosting: Render + Supabase

Panduan ini membuat Palugada Store bisa dibuka dari internet secara gratis.

Laravel butuh server yang menjalankan PHP. Supabase tidak bisa menjalankan PHP, jadi tugasnya dibagi dua:

| Layanan                          | Tugas                                                               |
| -------------------------------- | ------------------------------------------------------------------- |
| [Render](https://render.com)     | Menjalankan program Laravel, dibuat dari `Dockerfile` di proyek ini |
| [Supabase](https://supabase.com) | Database PostgreSQL, serta penyimpanan foto unit dan bukti bayar    |

## Batas paket gratis

- **Render** mematikan server setelah 15 menit tanpa pengunjung. Pengunjung berikutnya menunggu sekitar 1 menit sampai server menyala lagi. RAM servernya 512 MB.
- **Supabase** menghentikan sementara (pause) project yang 7 hari tidak dipakai. Aktifkan lagi dari dashboard Supabase. Kapasitasnya database 500 MB dan file 1 GB, tanpa backup otomatis.
- Email "lupa password" tidak terkirim sungguhan (`MAIL_MAILER=log`). Pemilik tetap bisa mengganti password kasir dari halaman **Akun Kasir**.

Paket gratis cocok untuk demo dan tugas. Untuk toko sungguhan, pakai paket berbayar supaya web tidak tidur dan database ikut di-backup.

## Langkah 1. Buat project Supabase

1. Daftar di [supabase.com](https://supabase.com), lalu klik **New project**.
2. Isi **Name** (misalnya `palugada-store`). Pada **Database Password**, klik **Generate a password**, lalu simpan password itu di tempat aman.
3. Pilih **Region: Southeast Asia (Singapore)**, supaya dekat dengan server Render nanti.
4. Tunggu beberapa menit sampai project siap.

## Langkah 2. Catat data koneksi database

1. Klik tombol **Connect** di bagian atas dashboard project.
2. Pilih **Session pooler**. Jangan pilih Direct connection: jalurnya IPv6, dan Render tidak bisa memakainya.
3. Alamatnya berbentuk seperti ini:

    ```
    postgresql://postgres.abcdefghijklmnopqrst:[YOUR-PASSWORD]@aws-0-ap-southeast-1.pooler.supabase.com:5432/postgres
    ```

    Catat **username** (`postgres.abcdefghijklmnopqrst`) dan **host** (`aws-0-ap-southeast-1.pooler.supabase.com`). Kode `abcdefghijklmnopqrst` adalah _project ref_ Anda.

## Langkah 3. Siapkan Supabase Storage

1. Buka menu **Storage**, lalu buat dua bucket lewat **New bucket**:
    - `produk`, dengan **Public bucket** dinyalakan. Foto unit harus bisa dilihat semua pengunjung.
    - `bukti-bayar`, dengan **Public bucket** dimatikan. Bukti bayar memuat data rekening, jadi hanya bisa dibuka lewat web setelah hak aksesnya dicek.
2. Masih di **Storage**, buka **Settings** (bagian S3). Pastikan koneksi S3 aktif, lalu catat **Endpoint** dan **Region**.
3. Di bagian **S3 Access Keys**, klik **New access key**. Catat **Access key ID** dan **Secret access key**. Secret key hanya ditampilkan sekali.
4. Buka **Project Settings → Data API**, lalu catat **Project URL** (`https://abcdefghijklmnopqrst.supabase.co`).

Nama menu di dashboard Supabase kadang sedikit berubah. Kalau tidak ketemu, cari kata kunci "S3" atau "Project URL" di dashboard.

## Langkah 4. Isi file `.env.production` di laptop

Jalankan di folder proyek:

```powershell
Copy-Item .env.production.example .env.production
```

```powershell
php artisan key:generate --show
```

Buka `.env.production`, lalu isi setiap baris yang masih kosong. Petunjuknya ada di atas setiap baris:

| Isian                                        | Diambil dari                                                           |
| -------------------------------------------- | ---------------------------------------------------------------------- |
| `APP_KEY`                                    | Hasil perintah `key:generate --show` di atas, lengkap dengan `base64:` |
| `APP_URL`                                    | Alamat dari Render, misalnya `https://palugada-store.onrender.com`     |
| `DB_HOST`, `DB_USERNAME`                     | Langkah 2                                                              |
| `DB_PASSWORD`                                | Password database dari langkah 1                                       |
| `SUPABASE_URL`                               | Project URL dari langkah 3                                             |
| `SUPABASE_S3_ENDPOINT`, `SUPABASE_S3_REGION` | Endpoint dan Region dari langkah 3                                     |
| `SUPABASE_S3_KEY`, `SUPABASE_S3_SECRET`      | Access key ID dan Secret access key dari langkah 3                     |
| `ADMIN_EMAIL`                                | Email untuk login pemilik toko                                         |

`APP_URL` berasal dari nama layanan yang Anda pilih di langkah 5. Kalau alamatnya ternyata berbeda, ubah nanti di Render.

File `.env.production` berisi rahasia dan sudah masuk `.gitignore`, jadi tidak ikut ke GitHub. Jangan kirim isinya lewat chat atau tangkapan layar.

## Langkah 5. Buat web service di Render

1. Pastikan versi terbaru proyek, termasuk `Dockerfile`, sudah di-push ke GitHub.
2. Daftar di [render.com](https://render.com) memakai akun GitHub.
3. Klik **New → Web Service**, lalu pilih repository `palugada-store`.
4. Isi pengaturannya:
    - **Name**: `palugada-store`. Nama ini menjadi alamat web: `https://palugada-store.onrender.com`.
    - **Language**: Docker
    - **Branch**: `main`
    - **Region**: Singapore
    - **Instance Type**: Free
5. Pada **Environment Variables**, klik **Add from .env**, lalu tempel seluruh isi `.env.production`.
6. Buka **Advanced**, lalu isi **Health Check Path** dengan `/up`.
7. Klik **Deploy Web Service**. Build pertama memakan waktu sekitar 5–10 menit. Prosesnya terlihat di tab **Logs**.

Setiap kali server menyala, `docker/start.sh` otomatis:

1. Membuat cache pengaturan.
2. Menjalankan migration untuk membuat atau memperbarui tabel di Supabase.
3. Membuat akun pemilik dan daftar merek kalau belum ada.

## Langkah 6. Atur password pemilik dari laptop

Server Render gratis tidak punya terminal. Password pemilik diatur dari laptop, langsung ke database Supabase. Perintah di bawah membaca `.env.production`:

```powershell
php artisan config:clear
```

```powershell
php artisan admin:password --env=production
```

Ketik password baru dua kali, minimal 12 karakter. Campurkan huruf besar, huruf kecil, angka, dan simbol supaya sulit ditebak. Setelah itu login di `/login` memakai `ADMIN_EMAIL`.

## Langkah 7. Coba websitenya

1. Login sebagai pemilik, lalu tambah satu unit beserta fotonya. Foto harus tampil, dan alamat fotonya berawalan `https://…supabase.co/storage/v1/object/public/produk/`.
2. Daftar akun pembeli di jendela samaran (incognito), masukkan unit ke keranjang, checkout, lalu unggah bukti bayar.
3. Login sebagai pemilik atau kasir, lalu buka bukti bayarnya dan terima pembayarannya.

## Mengubah program setelah online

Push perubahan ke GitHub. Render otomatis build dan deploy ulang. Migration baru ikut dijalankan saat server menyala.

Database di hosting mulai kosong. `database/palugada_shop.sql` berformat MySQL dan tidak bisa diimpor ke PostgreSQL. Akun pemilik dan daftar merek dibuat otomatis. Unit ditambahkan lewat halaman admin.

## Kalau ada masalah

Pesan error terlihat di tab **Logs** di Render.

| Gejala                                                   | Penyebab dan solusi                                                                                        |
| -------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------- |
| Build gagal                                              | Baca bagian akhir log build. Kirim potongan errornya kalau perlu bantuan, tanpa menyertakan password       |
| `Network is unreachable` atau `could not translate host` | `DB_HOST` harus host **Session pooler**, bukan Direct connection                                           |
| `password authentication failed`                         | `DB_USERNAME` harus berbentuk `postgres.<project-ref>`, dan `DB_PASSWORD` harus password database Supabase |
| `No application encryption key has been specified`       | `APP_KEY` kosong. Isi dengan hasil `php artisan key:generate --show`                                       |
| Tampilan berantakan, tanpa warna dan tata letak          | `TRUSTED_PROXIES=*` belum diisi di Render                                                                  |
| Error 500 saat menyimpan foto atau bukti bayar           | Periksa semua `SUPABASE_S3_...` dan nama kedua bucket                                                      |
| Foto tersimpan tetapi tidak tampil                       | Bucket `produk` belum diset **Public**, atau `SUPABASE_URL` salah                                          |
| Web lama terbuka setelah tidak dipakai                   | Normal untuk Render gratis: server sedang menyala dari tidur                                               |
| Database tidak bisa dihubungi setelah lama tidak dipakai | Project Supabase sedang di-pause. Buka dashboard Supabase dan aktifkan lagi                                |

## Keamanan

- Password database, `APP_KEY`, dan secret key Supabase hanya boleh ada di `.env.production` (laptop) dan di Render.
- Kalau ada yang bocor, buat yang baru di Supabase: reset password database atau hapus access key lama. Lalu perbarui isiannya di Render dan di `.env.production`.
- Jangan nyalakan `APP_DEBUG=true` di hosting. Halaman error akan memperlihatkan pengaturan rahasia.
