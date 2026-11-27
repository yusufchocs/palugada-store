<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * Seed the pre-configured PALUGADA store administrator. An account that
     * already exists is left alone, so seeding again never resets a password.
     */
    public function run(): void
    {
        Admin::firstOrCreate(
            ['username' => (string) config('palugada.admin.username')],
            [
                'email' => (string) config('palugada.admin.email'),
                'name' => (string) config('palugada.admin.name'),
                // With no password configured, the account stays locked until
                // "php artisan admin:password" sets one.
                'password' => (string) config('palugada.admin.password') ?: Str::random(40),
            ],
        );
    }
}
