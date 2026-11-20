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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('slug', 180)->unique();
            $table->string('variant', 100)->comment('Contoh: 128 GB · Hitam');
            $table->string('imei', 50)->unique();
            $table->decimal('cost_price', 12, 2)->default(0.00);
            $table->decimal('selling_price', 12, 2);
            $table->unsignedInteger('battery_health')->nullable();
            $table->string('icloud_status', 100)->default('Aman · sudah logout');
            $table->string('region', 100)->default('Indonesia (PA/A)');
            $table->enum('true_tone', ['Berfungsi', 'Tidak Berfungsi', 'Tidak Ada'])->default('Berfungsi');
            $table->enum('face_id', ['Berfungsi', 'Tidak Berfungsi', 'Tidak Ada'])->default('Berfungsi');
            $table->string('physical_condition')->default('Sangat baik, mulus');
            $table->string('completeness')->default('Unit, kabel charger, box');
            $table->string('service_history')->default('Belum pernah servis');
            $table->unsignedInteger('warranty_days')->default(30);
            $table->enum('status', ['AVAILABLE', 'BOOKING', 'SOLD'])->default('AVAILABLE');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_hidden')->default(false);
            $table->boolean('qc_passed')->default(true);
            $table->text('qc_notes')->nullable();
            $table->string('main_image')->nullable();
            $table->json('gallery_images')->nullable();
            $table->foreignId('created_by_admin')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('is_featured');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
