<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * "midtrans_transaction_id" was doing triple duty as the pickup code, the
     * courier tracking number and (eventually) the real Midtrans transaction
     * id. These need their own columns: a buyer presents the pickup code at
     * the store, a tracking number ships with the courier, and neither should
     * collide with the payment gateway's own reference.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('pickup_verification_code', 10)->nullable()->unique()->after('fulfillment_method');
            $table->string('shipping_tracking_number', 100)->nullable()->after('pickup_verification_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['pickup_verification_code', 'shipping_tracking_number']);
        });
    }
};
