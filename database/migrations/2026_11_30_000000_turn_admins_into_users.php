<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The store now has buyers, cashiers and an owner, who all sign in through
     * the same page. The admin table is renamed rather than rebuilt, so the
     * existing accounts keep their ids and passwords.
     */
    public function up(): void
    {
        Schema::rename('admins', 'users');

        Schema::table('users', function (Blueprint $table) {
            // Only the seeded owner has a username.
            $table->string('username', 50)->nullable()->change();
            $table->string('phone', 30)->nullable()->after('email');
            // The least privileged role is the default.
            $table->string('role', 20)->default('BUYER')->index()->after('password');
            $table->boolean('is_active')->default(true)->after('role');
        });

        // Every account that existed until now ran the store.
        DB::table('users')->update(['role' => 'OWNER']);
    }

    /**
     * Going back would turn every account into a store administrator, so it is
     * refused while buyer or cashier accounts exist.
     */
    public function down(): void
    {
        if (DB::table('users')->where('role', '!=', 'OWNER')->exists()) {
            throw new RuntimeException('Akun pembeli atau kasir masih ada; migration ini tidak bisa dibatalkan.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['phone', 'role', 'is_active']);
        });

        Schema::rename('users', 'admins');
    }
};
