<?php

namespace App\Models;

use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * MODEL ORDER ITEM: SALINAN UNIT DI DALAM PESANAN (tabel `order_items`)
 *
 * Saat pesanan dibuat, nama, varian, IMEI yang disamarkan, dan harga unit
 * DISALIN ke sini. Kalau nanti harga produk diubah atau produknya dihapus,
 * riwayat pesanan dan laporan penjualan tetap menunjukkan data saat dibeli.
 *
 * product_id menjadi kosong (null) kalau produk aslinya dihapus.
 *
 * @property int $id
 * @property int $order_id
 * @property int|null $product_id
 * @property string $name
 * @property string $variant
 * @property string $masked_imei
 * @property int $price
 */
#[Fillable(['order_id', 'product_id', 'name', 'variant', 'masked_imei', 'price'])]
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    /**
     * Tabel ini tidak punya kolom created_at dan updated_at.
     */
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['price' => 'integer'];
    }

    /**
     * Pesanan pemilik baris ini.
     *
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
