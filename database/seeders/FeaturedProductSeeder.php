<?php

namespace Database\Seeders;

use App\Enums\UnitStatus;
use App\Models\Admin;
use App\Models\Brand;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class FeaturedProductSeeder extends Seeder
{
    /**
     * Seed a handful of QC-passed demo units, most of them flagged as featured
     * so the home page featured section has something to render.
     */
    public function run(): void
    {
        $brandIds = Brand::pluck('id', 'slug');

        if ($brandIds->isEmpty()) {
            throw new RuntimeException('Run BrandSeeder before FeaturedProductSeeder.');
        }

        $adminId = Admin::value('id');

        foreach ($this->units() as $unit) {
            $slug = Str::slug(implode(' ', [
                $unit['name'],
                $unit['variant'],
                Str::substr($unit['imei'], -4),
            ]));

            Product::firstOrCreate(
                ['imei' => $unit['imei']],
                [
                    'brand_id' => $brandIds[$unit['brand']],
                    'name' => $unit['name'],
                    'slug' => $slug,
                    'variant' => $unit['variant'],
                    'battery_health' => $unit['battery_health'],
                    'completeness' => $unit['completeness'],
                    'qc_passed' => true,
                    'qc_notes' => $unit['qc_notes'],
                    'warranty_days' => 30,
                    'cost_price' => $unit['cost_price'],
                    'price_min' => $unit['price_min'],
                    'price_max' => $unit['price_max'],
                    'is_featured' => $unit['is_featured'],
                    'status' => UnitStatus::Available,
                    'main_image' => $unit['main_image'],
                    'gallery_images' => $unit['gallery_images'],
                    'created_by_admin' => $adminId,
                ],
            );
        }
    }

    /**
     * @return array<int, array{
     *     brand: string,
     *     name: string,
     *     imei: string,
     *     variant: string,
     *     battery_health: int,
     *     completeness: string,
     *     qc_notes: string,
     *     cost_price: int,
     *     price_min: int,
     *     price_max: int,
     *     is_featured: bool,
     *     main_image: string|null,
     *     gallery_images: array<int, string>
     * }>
     */
    private function units(): array
    {
        return [
            [
                'brand' => 'apple',
                'name' => 'iPhone 11',
                'imei' => '356789102345671',
                'variant' => '128 GB · Black',
                'battery_health' => 89,
                'completeness' => 'Fullset Original',
                'qc_notes' => 'Layar mulus tanpa dead pixel, Face ID normal, kamera depan-belakang jernih, sinyal stabil, True Tone aktif.',
                'cost_price' => 3650000,
                'price_min' => 4350000,
                'price_max' => 4650000,
                'is_featured' => true,
                'main_image' => null,
                'gallery_images' => [],
            ],
            [
                'brand' => 'apple',
                'name' => 'iPhone 13 Pro',
                'imei' => '356789102345672',
                'variant' => '256 GB · Sierra Blue',
                'battery_health' => 92,
                'completeness' => 'Unit + Charger',
                'qc_notes' => 'Body mulus 95 persen, Face ID normal, ProMotion 120Hz normal, speaker jernih, baterai sehat.',
                'cost_price' => 8900000,
                'price_min' => 10250000,
                'price_max' => 10550000,
                'is_featured' => true,
                'main_image' => null,
                'gallery_images' => [],
            ],
            [
                'brand' => 'samsung',
                'name' => 'Samsung Galaxy S22 Ultra',
                'imei' => '356789102345673',
                'variant' => '256 GB · Phantom Black',
                'battery_health' => 90,
                'completeness' => 'Fullset Original',
                'qc_notes' => 'S-Pen normal, fingerprint ultrasonic responsif, layar AMOLED tanpa shadow, kamera 108MP normal.',
                'cost_price' => 7100000,
                'price_min' => 8450000,
                'price_max' => 8750000,
                'is_featured' => true,
                'main_image' => null,
                'gallery_images' => [],
            ],
            [
                'brand' => 'xiaomi',
                'name' => 'Xiaomi Redmi Note 12 Pro',
                'imei' => '356789102345674',
                'variant' => '256 GB · Glacier Blue',
                'battery_health' => 95,
                'completeness' => 'Fullset Original',
                'qc_notes' => 'Fisik mulus, fast charging 67W normal, kamera 50MP OIS normal, jaringan 5G terbaca.',
                'cost_price' => 2150000,
                'price_min' => 2650000,
                'price_max' => 2950000,
                'is_featured' => true,
                'main_image' => null,
                'gallery_images' => [],
            ],
            [
                'brand' => 'oppo',
                'name' => 'Oppo Reno 8 5G',
                'imei' => '356789102345675',
                'variant' => '256 GB · Shimmer Gold',
                'battery_health' => 93,
                'completeness' => 'Unit Only',
                'qc_notes' => 'Layar normal, fingerprint in-display normal, speaker dan mikrofon jernih, minus lecet halus di frame.',
                'cost_price' => 2950000,
                'price_min' => 3500000,
                'price_max' => 3800000,
                'is_featured' => false,
                'main_image' => null,
                'gallery_images' => [],
            ],
            [
                'brand' => 'vivo',
                'name' => 'Vivo V25 5G',
                'imei' => '356789102345676',
                'variant' => '128 GB · Sunrise Gold',
                'battery_health' => 91,
                'completeness' => 'Unit + Charger',
                'qc_notes' => 'Semua fungsi normal (layar, kamera, speaker, sinyal), baterai sehat, siap pakai.',
                'cost_price' => 2600000,
                'price_min' => 3150000,
                'price_max' => 3450000,
                'is_featured' => false,
                'main_image' => null,
                'gallery_images' => [],
            ],
        ];
    }
}
