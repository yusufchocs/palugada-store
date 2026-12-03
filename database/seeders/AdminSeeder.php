<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * Seed the store owner's account. An account that already exists is left
     * alone, so seeding again never resets a password.
     */
    public function run(): void
    {
        $username = (string) config('palugada.admin.username');

        if (User::query()->where('username', $username)->exists()) {
            return;
        }

        $owner = new User([
            'username' => $username,
            'email' => (string) config('palugada.admin.email'),
            'name' => (string) config('palugada.admin.name'),
            // With no password configured, the account stays locked until
            // "php artisan admin:password" sets one.
            'password' => (string) config('palugada.admin.password') ?: Str::random(40),
        ]);
        $owner->role = UserRole::Owner;
        $owner->save();
    }
}
