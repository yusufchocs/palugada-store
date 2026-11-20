<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Seed the pre-configured PALUGADA store administrator.
     */
    public function run(): void
    {
        Admin::updateOrCreate(
            ['username' => (string) config('palugada.admin.username')],
            [
                'email' => (string) config('palugada.admin.email'),
                'name' => (string) config('palugada.admin.name'),
                'password' => (string) config('palugada.admin.password'),
            ],
        );
    }
}
