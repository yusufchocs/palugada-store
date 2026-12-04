<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 50)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->enum('fulfillment_method', ['STORE_PICKUP', 'DELIVERY'])->default('STORE_PICKUP');
            $table->string('recipient_name', 100);
            $table->string('recipient_phone', 30);
            $table->text('delivery_address')->nullable();
            $table->decimal('amount', 12, 2);
            $table->enum('payment_status', ['PENDING', 'PAID', 'EXPIRED', 'FAILED', 'CANCELLED'])->default('PENDING');
            $table->string('payment_method', 50)->nullable();
            $table->string('midtrans_snap_token')->nullable();
            $table->string('midtrans_transaction_id')->nullable();
            $table->timestamp('booking_verified_at')->nullable();
            $table->foreignId('verified_by_admin')->nullable()->constrained('admins')->nullOnDelete();
            $table->boolean('wa_confirmed')->default(false);
            $table->date('warranty_valid_until')->nullable();
            // PostgreSQL (Supabase) tidak bisa memberi indeks unik pada kolom
            // "virtual", jadi di sana kolom ini disimpan (stored). Tabel lama
            // ini dihapus lagi oleh migration 2026_11_26_052507.
            $activeHold = "CASE WHEN payment_status IN ('PENDING', 'PAID') THEN product_id ELSE NULL END";
            $column = $table->unsignedBigInteger('active_hold')->nullable();
            Schema::getConnection()->getDriverName() === 'pgsql'
                ? $column->storedAs($activeHold)
                : $column->virtualAs($activeHold);
            $table->timestamps();

            $table->unique('active_hold');
            $table->index('payment_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
