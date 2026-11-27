<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('admin:password {email? : Email of the admin account}')]
#[Description('Set a new password for a store administrator')]
class SetAdminPassword extends Command
{
    /**
     * Ask for the password without showing it, so it never lands in the shell
     * history or in a file.
     */
    public function handle(): int
    {
        $email = (string) ($this->argument('email') ?: config('palugada.admin.email'));
        $admin = Admin::query()->where('email', $email)->first();

        if ($admin === null) {
            $this->error("Tidak ada akun admin dengan email {$email}.");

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

        // Replacing the remember token signs out "remember me" sessions.
        $admin->forceFill([
            'password' => $password,
            'remember_token' => Str::random(60),
        ])->save();

        $this->info("Password admin {$email} sudah diganti.");

        return self::SUCCESS;
    }
}
