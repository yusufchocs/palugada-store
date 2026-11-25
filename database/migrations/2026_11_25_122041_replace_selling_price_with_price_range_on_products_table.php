<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Prices are negotiated over WhatsApp, so a unit advertises a range
     * instead of one price. Existing units start with both ends equal to the
     * old price until an admin widens the range.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->renameColumn('selling_price', 'price_min');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->decimal('price_max', 12, 2)->default(0)->after('price_min');
        });

        DB::table('products')->update(['price_max' => DB::raw('price_min')]);
    }

    /**
     * Reverse the migrations. Only the lower end of each range survives.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('price_max');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->renameColumn('price_min', 'selling_price');
        });
    }
};
