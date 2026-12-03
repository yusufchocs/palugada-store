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
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method', 10)->nullable()->after('total');
            // A path on the private disk; a proof shows bank details.
            $table->string('payment_proof')->nullable()->after('payment_method');
            $table->timestamp('proof_uploaded_at')->nullable()->after('payment_proof');
            $table->string('rejection_reason')->nullable()->after('proof_uploaded_at');
            $table->foreignId('confirmed_by')->nullable()->after('rejection_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable()->after('confirmed_by');
            $table->timestamp('completed_at')->nullable()->after('paid_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('confirmed_by');
            $table->dropColumn([
                'payment_method', 'payment_proof', 'proof_uploaded_at',
                'rejection_reason', 'paid_at', 'completed_at',
            ]);
        });
    }
};
