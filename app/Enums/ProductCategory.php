<?php

namespace App\Enums;

/**
 * JENIS PERANGKAT (kolom products.category)
 *
 *  PHONE  : HP. iPhone = HP bermerek Apple, Android = HP merek lain.
 *  WATCH  : smartwatch, misalnya Apple Watch atau Galaxy Watch.
 *  TABLET : tablet. iPad = tablet bermerek Apple.
 *
 * Di alamat katalog ditulis huruf kecil: /products?category=watch
 */
enum ProductCategory: string
{
    case Phone = 'PHONE';
    case Watch = 'WATCH';
    case Tablet = 'TABLET';

    /**
     * Label yang ditampilkan ke pengguna.
     */
    public function label(): string
    {
        return match ($this) {
            self::Phone => 'HP',
            self::Watch => 'Smartwatch',
            self::Tablet => 'Tablet / iPad',
        };
    }

    /**
     * Nilai di alamat katalog, misalnya "watch".
     */
    public function slug(): string
    {
        return strtolower($this->value);
    }

    /**
     * Baca nilai dari alamat katalog ("watch"). Nilai yang tidak dikenal menjadi null.
     */
    public static function fromSlug(string $slug): ?self
    {
        return self::tryFrom(strtoupper(trim($slug)));
    }

    /**
     * Apakah perangkat ini pasti punya IMEI? HP selalu punya. Smartwatch dan
     * tablet versi Wi-Fi tidak punya, jadi boleh diisi nomor seri.
     */
    public function requiresImei(): bool
    {
        return $this === self::Phone;
    }
}
