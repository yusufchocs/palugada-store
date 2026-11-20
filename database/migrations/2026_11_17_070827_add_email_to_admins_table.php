<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Admins sign in through the shared login page with an email address, so
     * every existing account needs one before the column can be required.
     */
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->string('email', 150)->nullable()->unique()->after('username');
        });

        $seededUsername = (string) config('palugada.admin.username');
        $seededEmail = (string) config('palugada.admin.email');

        foreach (DB::table('admins')->get(['id', 'username']) as $admin) {
            DB::table('admins')->where('id', $admin->id)->update([
                'email' => $admin->username === $seededUsername
                    ? $seededEmail
                    : $admin->username.'@palugada.test',
            ]);
        }

        Schema::table('admins', function (Blueprint $table) {
            $table->string('email', 150)->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropColumn('email');
        });
    }
};
