<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('admin:password {email? : Email of the owner account}')]
#[Description('Set a new password for the store owner')]
/**
 * PERINTAH: php artisan admin:password
 *
 * Mengatur atau mengganti password akun pemilik toko. Akun pemilik dari seeder
 * terkunci (password acak) sampai perintah ini dijalankan, jadi password
 * pemilik tidak pernah tertulis di kode, file SQL, atau GitHub.
 */
class SetAdminPassword extends Command
{
    /**
     * Alur:
     *  1. Cari akun pemilik berdasarkan email (argumen, atau email bawaan di config).
     *  2. Minta password dua kali tanpa ditampilkan di layar, supaya tidak
     *     tersimpan di riwayat terminal.
     *  3. Periksa: minimal 12 karakter, kedua ketikan sama, dan bukan password bawaan.
     *  4. Simpan (otomatis di-hash oleh model User), lalu ganti token "ingat saya".
     */
    public function handle(): int
    {
        $email = (string) ($this->argument('email') ?: config('palugada.admin.email'));
        $owner = User::query()->where('email', $email)->where('role', UserRole::Owner)->first();

        if ($owner === null) {
            $this->error("Tidak ada akun pemilik dengan email {$email}.");

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password baru (minimal 12 karakter, tidak terlihat saat diketik)');
        $confirmation = (string) $this->secret('Ulangi password baru');

        $validator = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirmation],
            ['password' => ['required', 'string', 'min:12', 'confirmed']],
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        if ($password === config('palugada.admin.password')) {
            $this->error('Password itu sama dengan password bawaan. Pilih yang lain.');

            return self::FAILURE;
        }

        // Mengganti token "ingat saya" membuat login "ingat saya" yang lama tidak berlaku.
        $owner->forceFill([
            'password' => $password,
            'remember_token' => Str::random(60),
        ])->save();

        $this->info("Password pemilik {$email} sudah diganti.");

        return self::SUCCESS;
    }
}
