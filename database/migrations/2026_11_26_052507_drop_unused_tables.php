<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buyer accounts, orders and passkeys are no longer part of the store.
     * Tables that point at "users" go first.
     */
    public function up(): void
    {
        Schema::dropIfExists('orders');
        Schema::dropIfExists('passkeys');
        Schema::dropIfExists('users');
    }

    /**
     * The tables held data of removed features and are not recreated.
     */
    public function down(): void
    {
        //
    }
};
