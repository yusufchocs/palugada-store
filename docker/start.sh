#!/bin/sh
# Dijalankan setiap kali server hosting menyala (setelah deploy, dan setelah
# server gratis Render "bangun" dari tidur). Kalau satu langkah gagal, server
# berhenti dan pesan errornya terlihat di tab Logs di Render.
set -e

cd /var/www/html

# Folder kerja Laravel harus ada walaupun kosong.
mkdir -p storage/framework/cache/data storage/framework/sessions \
    storage/framework/views storage/logs bootstrap/cache

# 1. Simpan pengaturan, daftar alamat (routes), dan tampilan ke cache supaya
#    web lebih cepat. Dibuat di sini, bukan saat build, karena pengaturan dari
#    Render (Environment) baru tersedia saat server berjalan.
php artisan optimize

# 2. Buat atau perbarui tabel di database Supabase. Migration yang sudah pernah
#    dijalankan dilewati, jadi aman dijalankan berulang kali.
php artisan migrate --force

# 3. Akun pemilik dan daftar merek. Keduanya dilewati kalau sudah ada, jadi
#    password pemilik tidak pernah tertimpa.
php artisan db:seed --class=AdminSeeder --force
php artisan db:seed --class=BrandSeeder --force

# File cache di atas dibuat oleh root, sedangkan Apache berjalan sebagai
# www-data.
chown -R www-data:www-data storage bootstrap/cache

# 4. Jalankan web server.
exec apache2-foreground
