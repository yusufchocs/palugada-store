<?php

namespace App\Support;

/**
 * DAFTAR IPHONE RESMI
 *
 * Semua iPhone yang boleh dijual toko, dikelompokkan per seri, lengkap dengan
 * ukuran penyimpanan dan nama warna resmi Apple. Unit Apple WAJIB dipilih dari
 * daftar ini (dicek di ValidatesUnitEntry::checkAppleCatalog), supaya katalog
 * tidak pernah menampilkan model, kapasitas, atau warna yang tidak pernah ada.
 *
 * Seri terbaru di paling atas. Tambahkan seri baru di atas saat Apple merilisnya.
 */
class AppleCatalog
{
    private const PRO_COLORS_18 = ['Burgundy', 'Glacier Blue', 'Silver', 'Black'];

    private const PRO_COLORS_17 = ['Cosmic Orange', 'Deep Blue', 'Silver'];

    private const PRO_COLORS_16 = ['Desert Titanium', 'Natural Titanium', 'White Titanium', 'Black Titanium'];

    private const PRO_COLORS_15 = ['Natural Titanium', 'Blue Titanium', 'White Titanium', 'Black Titanium'];

    private const PRO_COLORS_14 = ['Deep Purple', 'Gold', 'Silver', 'Space Black'];

    private const PRO_COLORS_13 = ['Alpine Green', 'Sierra Blue', 'Gold', 'Silver', 'Graphite'];

    private const PRO_COLORS_12 = ['Pacific Blue', 'Gold', 'Silver', 'Graphite'];

    private const PRO_COLORS_11 = ['Midnight Green', 'Gold', 'Silver', 'Space Gray'];

    private const COLORS_16 = ['Ultramarine', 'Teal', 'Pink', 'White', 'Black'];

    private const COLORS_15 = ['Pink', 'Yellow', 'Green', 'Blue', 'Black'];

    private const COLORS_14 = ['Yellow', 'Blue', 'Purple', 'Midnight', 'Starlight', '(PRODUCT)RED'];

    private const COLORS_13 = ['Green', 'Pink', 'Blue', 'Midnight', 'Starlight', '(PRODUCT)RED'];

    private const COLORS_12 = ['Purple', 'Blue', 'Green', 'White', 'Black', '(PRODUCT)RED'];

    private const COLORS_8 = ['Gold', 'Silver', 'Space Gray', '(PRODUCT)RED'];

    /**
     * @var list<array{name: string, models: list<array{name: string, storages: list<string>, colors: list<string>}>}>
     */
    private const SERIES = [
        [
            'name' => 'iPhone 18 Series',
            'models' => [
                ['name' => 'iPhone 18 Pro Max', 'storages' => ['256 GB', '512 GB', '1 TB', '2 TB'], 'colors' => self::PRO_COLORS_18],
                ['name' => 'iPhone 18 Pro', 'storages' => ['256 GB', '512 GB', '1 TB'], 'colors' => self::PRO_COLORS_18],
            ],
        ],
        [
            'name' => 'iPhone 17 Series',
            'models' => [
                ['name' => 'iPhone 17 Pro Max', 'storages' => ['256 GB', '512 GB', '1 TB', '2 TB'], 'colors' => self::PRO_COLORS_17],
                ['name' => 'iPhone 17 Pro', 'storages' => ['256 GB', '512 GB', '1 TB'], 'colors' => self::PRO_COLORS_17],
                ['name' => 'iPhone Air', 'storages' => ['256 GB', '512 GB', '1 TB'], 'colors' => ['Sky Blue', 'Light Gold', 'Cloud White', 'Space Black']],
                ['name' => 'iPhone 17', 'storages' => ['256 GB', '512 GB'], 'colors' => ['Lavender', 'Sage', 'Mist Blue', 'White', 'Black']],
                ['name' => 'iPhone 17e', 'storages' => ['256 GB', '512 GB'], 'colors' => ['Soft Pink', 'White', 'Black']],
            ],
        ],
        [
            'name' => 'iPhone 16 Series',
            'models' => [
                ['name' => 'iPhone 16 Pro Max', 'storages' => ['256 GB', '512 GB', '1 TB'], 'colors' => self::PRO_COLORS_16],
                ['name' => 'iPhone 16 Pro', 'storages' => ['128 GB', '256 GB', '512 GB', '1 TB'], 'colors' => self::PRO_COLORS_16],
                ['name' => 'iPhone 16 Plus', 'storages' => ['128 GB', '256 GB', '512 GB'], 'colors' => self::COLORS_16],
                ['name' => 'iPhone 16', 'storages' => ['128 GB', '256 GB', '512 GB'], 'colors' => self::COLORS_16],
                ['name' => 'iPhone 16e', 'storages' => ['128 GB', '256 GB', '512 GB'], 'colors' => ['White', 'Black']],
            ],
        ],
        [
            'name' => 'iPhone 15 Series',
            'models' => [
                ['name' => 'iPhone 15 Pro Max', 'storages' => ['256 GB', '512 GB', '1 TB'], 'colors' => self::PRO_COLORS_15],
                ['name' => 'iPhone 15 Pro', 'storages' => ['128 GB', '256 GB', '512 GB', '1 TB'], 'colors' => self::PRO_COLORS_15],
                ['name' => 'iPhone 15 Plus', 'storages' => ['128 GB', '256 GB', '512 GB'], 'colors' => self::COLORS_15],
                ['name' => 'iPhone 15', 'storages' => ['128 GB', '256 GB', '512 GB'], 'colors' => self::COLORS_15],
            ],
        ],
        [
            'name' => 'iPhone 14 Series',
            'models' => [
                ['name' => 'iPhone 14 Pro Max', 'storages' => ['128 GB', '256 GB', '512 GB', '1 TB'], 'colors' => self::PRO_COLORS_14],
                ['name' => 'iPhone 14 Pro', 'storages' => ['128 GB', '256 GB', '512 GB', '1 TB'], 'colors' => self::PRO_COLORS_14],
                ['name' => 'iPhone 14 Plus', 'storages' => ['128 GB', '256 GB', '512 GB'], 'colors' => self::COLORS_14],
                ['name' => 'iPhone 14', 'storages' => ['128 GB', '256 GB', '512 GB'], 'colors' => self::COLORS_14],
            ],
        ],
        [
            'name' => 'iPhone 13 Series',
            'models' => [
                ['name' => 'iPhone 13 Pro Max', 'storages' => ['128 GB', '256 GB', '512 GB', '1 TB'], 'colors' => self::PRO_COLORS_13],
                ['name' => 'iPhone 13 Pro', 'storages' => ['128 GB', '256 GB', '512 GB', '1 TB'], 'colors' => self::PRO_COLORS_13],
                ['name' => 'iPhone 13', 'storages' => ['128 GB', '256 GB', '512 GB'], 'colors' => self::COLORS_13],
                ['name' => 'iPhone 13 mini', 'storages' => ['128 GB', '256 GB', '512 GB'], 'colors' => self::COLORS_13],
            ],
        ],
        [
            'name' => 'iPhone 12 Series',
            'models' => [
                ['name' => 'iPhone 12 Pro Max', 'storages' => ['128 GB', '256 GB', '512 GB'], 'colors' => self::PRO_COLORS_12],
                ['name' => 'iPhone 12 Pro', 'storages' => ['128 GB', '256 GB', '512 GB'], 'colors' => self::PRO_COLORS_12],
                ['name' => 'iPhone 12', 'storages' => ['64 GB', '128 GB', '256 GB'], 'colors' => self::COLORS_12],
                ['name' => 'iPhone 12 mini', 'storages' => ['64 GB', '128 GB', '256 GB'], 'colors' => self::COLORS_12],
            ],
        ],
        [
            'name' => 'iPhone 11 Series',
            'models' => [
                ['name' => 'iPhone 11 Pro Max', 'storages' => ['64 GB', '256 GB', '512 GB'], 'colors' => self::PRO_COLORS_11],
                ['name' => 'iPhone 11 Pro', 'storages' => ['64 GB', '256 GB', '512 GB'], 'colors' => self::PRO_COLORS_11],
                ['name' => 'iPhone 11', 'storages' => ['64 GB', '128 GB', '256 GB'], 'colors' => ['Purple', 'Yellow', 'Green', 'Black', 'White', '(PRODUCT)RED']],
            ],
        ],
        [
            'name' => 'iPhone SE Series',
            'models' => [
                ['name' => 'iPhone SE (3rd generation)', 'storages' => ['64 GB', '128 GB', '256 GB'], 'colors' => ['Midnight', 'Starlight', '(PRODUCT)RED']],
                ['name' => 'iPhone SE (2nd generation)', 'storages' => ['64 GB', '128 GB', '256 GB'], 'colors' => ['Black', 'White', '(PRODUCT)RED']],
            ],
        ],
        [
            'name' => 'iPhone X Series',
            'models' => [
                ['name' => 'iPhone XS Max', 'storages' => ['64 GB', '256 GB', '512 GB'], 'colors' => ['Gold', 'Silver', 'Space Gray']],
                ['name' => 'iPhone XS', 'storages' => ['64 GB', '256 GB', '512 GB'], 'colors' => ['Gold', 'Silver', 'Space Gray']],
                ['name' => 'iPhone XR', 'storages' => ['64 GB', '128 GB', '256 GB'], 'colors' => ['Black', 'White', 'Blue', 'Yellow', 'Coral', '(PRODUCT)RED']],
                ['name' => 'iPhone X', 'storages' => ['64 GB', '256 GB'], 'colors' => ['Silver', 'Space Gray']],
            ],
        ],
        [
            'name' => 'iPhone 8 Series',
            'models' => [
                ['name' => 'iPhone 8 Plus', 'storages' => ['64 GB', '128 GB', '256 GB'], 'colors' => self::COLORS_8],
                ['name' => 'iPhone 8', 'storages' => ['64 GB', '128 GB', '256 GB'], 'colors' => self::COLORS_8],
            ],
        ],
    ];

    /**
     * Pemisah antara penyimpanan dan warna di teks varian, misalnya "128 GB · Black".
     */
    public const VARIANT_SEPARATOR = ' · ';

    /**
     * @return list<array{name: string, models: list<array{name: string, storages: list<string>, colors: list<string>}>}>
     */
    public static function series(): array
    {
        return self::SERIES;
    }

    /**
     * Cari satu model berdasarkan nama persisnya, atau null kalau tidak ada.
     *
     * @return array{name: string, storages: list<string>, colors: list<string>}|null
     */
    public static function model(string $name): ?array
    {
        foreach (self::SERIES as $series) {
            foreach ($series['models'] as $model) {
                if ($model['name'] === $name) {
                    return $model;
                }
            }
        }

        return null;
    }

    /**
     * Apakah kombinasi "penyimpanan · warna" itu resmi ada untuk model ini?
     */
    public static function hasVariant(string $modelName, string $variant): bool
    {
        $model = self::model($modelName);

        if ($model === null) {
            return false;
        }

        $parts = explode(self::VARIANT_SEPARATOR, $variant, 2);

        return count($parts) === 2
            && in_array($parts[0], $model['storages'], true)
            && in_array($parts[1], $model['colors'], true);
    }
}
