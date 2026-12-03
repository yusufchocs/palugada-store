<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * PENYIMPANAN FOTO UNIT HP
 *
 * Setiap unit punya folder foto sendiri: storage/app/public/products/{id}/
 * Database (kolom main_image dan gallery_images) hanya menyimpan LOKASI file,
 * bukan fotonya.
 *
 * Dipakai oleh Admin\ProductController saat menambah, mengubah, dan menghapus unit.
 */
class ProductPhotos
{
    /**
     * Simpan foto-foto yang diunggah ke folder milik unit.
     * Nama file dibuat acak (UUID) supaya tidak pernah bentrok.
     *
     * @param  array<int, UploadedFile>  $uploads
     * @return list<string> Lokasi file yang tersimpan, sesuai urutan unggahan.
     */
    public static function store(array $uploads, Product $product): array
    {
        $disk = Storage::disk(Product::imagesDisk());

        return array_map(
            fn (UploadedFile $upload): string => (string) $disk->putFileAs(
                $product->imagesDirectory(),
                $upload,
                Str::uuid7()->toString().'.'.($upload->extension() ?: 'webp'),
            ),
            array_values($uploads),
        );
    }

    /**
     * Hapus file-file foto tertentu.
     *
     * @param  array<int, string>  $paths
     */
    public static function delete(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        Storage::disk(Product::imagesDisk())->delete($paths);
    }

    /**
     * Hapus seluruh folder foto milik satu unit.
     */
    public static function deleteFolder(Product $product): void
    {
        Storage::disk(Product::imagesDisk())->deleteDirectory($product->imagesDirectory());
    }
}
