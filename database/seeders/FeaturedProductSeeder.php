<?php

namespace Database\Seeders;

use App\Enums\UnitStatus;
use App\Enums\UserRole;
use App\Models\Brand;
use App\Models\Product;
use App\Models\User;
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

        $ownerId = User::query()->where('role', UserRole::Owner)->value('id');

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
                    'price' => $unit['price'],
                    'battery_health' => $unit['battery_health'],
                    'completeness' => $unit['completeness'],
                    'qc_passed' => true,
                    'qc_notes' => $unit['qc_notes'],
                    'warranty_days' => 30,
                    'is_featured' => $unit['is_featured'],
                    'status' => UnitStatus::Available,
                    'main_image' => $unit['main_image'],
                    'gallery_images' => $unit['gallery_images'],
                    'created_by_admin' => $ownerId,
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
     *     price: int,
     *     battery_health: int,
     *     completeness: string,
     *     qc_notes: string,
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
                'price' => 3500000,
                'variant' => '128 GB · Black',
                'battery_health' => 89,
                'completeness' => 'Fullset Original',
                'qc_notes' => 'Layar mulus tanpa dead pixel, Face ID normal, kamera depan-belakang jernih, sinyal stabil, True Tone aktif.',
                'is_featured' => true,
                'main_image' => null,
                'gallery_images' => [],
            ],
            [
                'brand' => 'apple',
                'name' => 'iPhone 13 Pro',
                'imei' => '356789102345672',
                'price' => 8500000,
                'variant' => '256 GB · Sierra Blue',
                'battery_health' => 92,
                'completeness' => 'Unit + Charger',
                'qc_notes' => 'Body mulus 95 persen, Face ID normal, ProMotion 120Hz normal, speaker jernih, baterai sehat.',
                'is_featured' => true,
                'main_image' => null,
                'gallery_images' => [],
            ],
            [
                'brand' => 'samsung',
                'name' => 'Samsung Galaxy S22 Ultra',
                'imei' => '356789102345673',
                'price' => 7500000,
                'variant' => '256 GB · Phantom Black',
                'battery_health' => 90,
                'completeness' => 'Fullset Original',
                'qc_notes' => 'S-Pen normal, fingerprint ultrasonic responsif, layar AMOLED tanpa shadow, kamera 108MP normal.',
                'is_featured' => true,
                'main_image' => null,
                'gallery_images' => [],
            ],
            [
                'brand' => 'xiaomi',
                'name' => 'Xiaomi Redmi Note 12 Pro',
                'imei' => '356789102345674',
                'price' => 2400000,
                'variant' => '256 GB · Glacier Blue',
                'battery_health' => 95,
                'completeness' => 'Fullset Original',
                'qc_notes' => 'Fisik mulus, fast charging 67W normal, kamera 50MP OIS normal, jaringan 5G terbaca.',
                'is_featured' => true,
                'main_image' => null,
                'gallery_images' => [],
            ],
            [
                'brand' => 'oppo',
                'name' => 'Oppo Reno 8 5G',
                'imei' => '356789102345675',
                'price' => 3000000,
                'variant' => '256 GB · Shimmer Gold',
                'battery_health' => 93,
                'completeness' => 'Unit Only',
                'qc_notes' => 'Layar normal, fingerprint in-display normal, speaker dan mikrofon jernih, minus lecet halus di frame.',
                'is_featured' => false,
                'main_image' => null,
                'gallery_images' => [],
            ],
            [
                'brand' => 'vivo',
                'name' => 'Vivo V25 5G',
                'imei' => '356789102345676',
                'price' => 2700000,
                'variant' => '128 GB · Sunrise Gold',
                'battery_health' => 91,
                'completeness' => 'Unit + Charger',
                'qc_notes' => 'Semua fungsi normal (layar, kamera, speaker, sinyal), baterai sehat, siap pakai.',
                'is_featured' => false,
                'main_image' => null,
                'gallery_images' => [],
            ],
        ];
    }
}
