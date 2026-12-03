<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * MariaDB, as XAMPP configures it, gives the first required TIMESTAMP
     * column "ON UPDATE CURRENT_TIMESTAMP". That rewrote the payment deadline
     * each time an order changed. A DATETIME column is left alone.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dateTime('payment_due_at')->change();
        });
    }

    /**
     * The faulty column type is not worth restoring.
     */
    public function down(): void
    {
        //
    }
};
