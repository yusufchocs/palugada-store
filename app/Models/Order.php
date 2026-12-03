<?php

namespace App\Models;

use App\Enums\OrderCanceller;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\UnitStatus;
use App\Support\SalesReport;
use Closure;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * MODEL ORDER: SATU PESANAN PEMBELI (tabel `orders`)
 *
 * Perjalanan status pesanan:
 *
 *   PENDING_PAYMENT ──submitProof()──▶ PAYMENT_REVIEW ──approvePayment()──▶ PAID ──complete()──▶ COMPLETED
 *   (menunggu bayar)                   (bukti dicek kasir)                   (lunas)             (sudah diambil)
 *          ▲                                   │
 *          └─────────rejectPayment()───────────┘
 *
 *   PENDING_PAYMENT ──cancel()──▶ CANCELLED   (oleh pembeli, kasir, atau otomatis setelah lewat batas waktu)
 *
 * PRINSIP PENTING: status pesanan HANYA boleh diubah lewat method di file ini.
 * Setiap perubahan lewat transition(), yang mengunci baris pesanan di
 * database lalu memastikan status awalnya benar. Akibatnya, kalau dua orang
 * bertindak bersamaan (misalnya kasir menekan "Terima" tepat saat pembeli
 * menekan "Batalkan"), hanya satu yang berhasil.
 *
 * @property int $id
 * @property string $code
 * @property int $user_id
 * @property OrderStatus $status
 * @property int $total Rupiah bulat.
 * @property PaymentMethod|null $payment_method
 * @property string|null $payment_proof
 * @property Carbon|null $proof_uploaded_at
 * @property string|null $rejection_reason
 * @property int|null $confirmed_by
 * @property Carbon|null $paid_at
 * @property Carbon|null $completed_at
 * @property Carbon $payment_due_at
 * @property Carbon|null $cancelled_at
 * @property OrderCanceller|null $cancelled_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'code', 'user_id', 'status', 'total', 'payment_method', 'payment_proof', 'proof_uploaded_at',
    'rejection_reason', 'confirmed_by', 'paid_at', 'completed_at', 'payment_due_at',
    'cancelled_at', 'cancelled_by',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * Konversi otomatis isi kolom ke tipe PHP (teks → enum, tanggal → Carbon).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'total' => 'integer',
            'payment_method' => PaymentMethod::class,
            'proof_uploaded_at' => 'datetime',
            'paid_at' => 'datetime',
            'completed_at' => 'datetime',
            'payment_due_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'cancelled_by' => OrderCanceller::class,
        ];
    }

    // ---------------------------------------------------------------------
    // RELASI
    // ---------------------------------------------------------------------

    /**
     * Pembeli pemilik pesanan (orders.user_id → users.id).
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Kasir atau pemilik yang menerima pembayaran (orders.confirmed_by → users.id).
     *
     * @return BelongsTo<User, $this>
     */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /**
     * Unit-unit di dalam pesanan (salinan saat dipesan).
     *
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    // ---------------------------------------------------------------------
    // TAHAP 1: PEMBELI MENGUNGGAH BUKTI BAYAR
    // ---------------------------------------------------------------------

    /**
     * PENDING_PAYMENT → PAYMENT_REVIEW
     *
     * Simpan cara bayar dan lokasi file bukti, lalu pesanan menunggu dicek kasir.
     * Kalau sebelumnya ada bukti yang ditolak, file lamanya dihapus.
     *
     * @return bool false kalau pesanan sudah tidak menunggu pembayaran.
     */
    public function submitProof(PaymentMethod $method, string $path): bool
    {
        $previousProof = $this->payment_proof;

        $submitted = $this->transition(OrderStatus::PendingPayment, fn (): array => [
            'status' => OrderStatus::PaymentReview,
            'payment_method' => $method,
            'payment_proof' => $path,
            'proof_uploaded_at' => now(),
            'rejection_reason' => null,
        ]);

        if ($submitted && $previousProof !== null && $previousProof !== $path) {
            Storage::disk(self::proofDisk())->delete($previousProof);
        }

        return $submitted;
    }

    // ---------------------------------------------------------------------
    // TAHAP 2: KASIR MEMERIKSA BUKTI (terima atau tolak)
    //
    // $proofKey adalah sidik bukti yang DILIHAT kasir di layarnya. Kalau
    // pembeli mengunggah bukti baru saat kasir masih melihat bukti lama,
    // sidiknya tidak cocok dan aksi kasir ditolak. Jadi bukti yang belum
    // pernah dilihat kasir tidak mungkin ikut diterima.
    // ---------------------------------------------------------------------

    /**
     * PAYMENT_REVIEW → PAID
     *
     * Uang sudah masuk. Semua unit di pesanan menjadi SOLD (terjual), dicopot
     * dari unggulan, dan nama kasir yang menerima dicatat.
     */
    public function approvePayment(User $staff, string $proofKey): bool
    {
        return $this->transition(OrderStatus::PaymentReview, function (self $order) use ($staff, $proofKey): ?array {
            if ($order->proofKey() !== $proofKey) {
                return null;
            }

            $this->updateUnits($order, ['status' => UnitStatus::Sold, 'is_featured' => false]);

            return [
                'status' => OrderStatus::Paid,
                'paid_at' => now(),
                'confirmed_by' => $staff->id,
            ];
        });
    }

    /**
     * PAYMENT_REVIEW → PENDING_PAYMENT
     *
     * Bukti tidak valid. Alasannya disimpan supaya pembeli tahu yang harus
     * diperbaiki, dan batas bayar diperpanjang supaya pembeli sempat
     * mengunggah ulang (minimal 6 jam, lihat config/palugada.php).
     */
    public function rejectPayment(string $reason, string $proofKey): bool
    {
        return $this->transition(OrderStatus::PaymentReview, function (self $order) use ($reason, $proofKey): ?array {
            if ($order->proofKey() !== $proofKey) {
                return null;
            }

            $retryDeadline = now()->addHours((int) config('palugada.orders.retry_hours'));

            return [
                'status' => OrderStatus::PendingPayment,
                'rejection_reason' => $reason,
                // Pakai yang lebih lama: sisa waktu lama atau batas baru.
                'payment_due_at' => $order->payment_due_at->greaterThan($retryDeadline)
                    ? $order->payment_due_at
                    : $retryDeadline,
            ];
        });
    }

    // ---------------------------------------------------------------------
    // TAHAP 3: PEMBELI MENGAMBIL UNIT DI TOKO
    // ---------------------------------------------------------------------

    /**
     * PAID → COMPLETED
     */
    public function complete(): bool
    {
        return $this->transition(OrderStatus::Paid, fn (): array => [
            'status' => OrderStatus::Completed,
            'completed_at' => now(),
        ]);
    }

    // ---------------------------------------------------------------------
    // PEMBATALAN
    // ---------------------------------------------------------------------

    /**
     * PENDING_PAYMENT → CANCELLED
     *
     * Hanya pesanan yang BELUM membayar yang bisa dibatalkan. Unit-unitnya
     * kembali Ready (AVAILABLE) dan bisa dibeli orang lain.
     *
     * @param  OrderCanceller  $by  Siapa yang membatalkan: pembeli, toko, atau sistem.
     */
    public function cancel(OrderCanceller $by): bool
    {
        return $this->transition(OrderStatus::PendingPayment, function (self $order) use ($by): array {
            $this->updateUnits($order, ['status' => UnitStatus::Available], onlyFrom: UnitStatus::Booking);

            return [
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $by,
            ];
        });
    }

    /**
     * Batalkan otomatis semua pesanan yang lewat batas waktu bayar.
     *
     * Dipanggil oleh middleware CancelOverdueOrders setiap kali web dibuka
     * (XAMPP tidak punya penjadwal tugas). Pesanan yang buktinya sedang dicek
     * kasir (PAYMENT_REVIEW) tidak ikut dibatalkan.
     */
    public static function cancelOverdue(): void
    {
        self::query()
            ->where('status', OrderStatus::PendingPayment)
            ->where('payment_due_at', '<=', now())
            ->get()
            ->each(fn (self $order) => $order->cancel(OrderCanceller::System));
    }

    // ---------------------------------------------------------------------
    // FUNGSI BANTU
    // ---------------------------------------------------------------------

    /**
     * Buat kode pesanan yang mudah dibacakan, misalnya "PLG-261203-AB3XK"
     * (tanggal menurut jam toko + 5 huruf acak). Diulang kalau kebetulan sudah dipakai.
     */
    public static function newCode(): string
    {
        $date = now(SalesReport::timezone())->format('ymd');

        do {
            $code = "PLG-{$date}-".Str::upper(Str::random(5));
        } while (self::query()->where('code', $code)->exists());

        return $code;
    }

    /**
     * Pesanan yang sedang "memegang" sebuah unit (belum selesai dan belum batal),
     * atau null kalau tidak ada.
     */
    public static function holding(Product $product): ?self
    {
        return self::query()
            ->whereIn('status', OrderStatus::holdingStock())
            ->whereHas('items', fn (Builder $items) => $items->where('product_id', $product->id))
            ->first();
    }

    /**
     * Sidik bukti bayar saat ini (hash dari lokasi file), tanpa membocorkan
     * lokasi file aslinya ke browser.
     */
    public function proofKey(): ?string
    {
        return $this->payment_proof === null ? null : sha1($this->payment_proof);
    }

    /**
     * Nama "disk" penyimpanan bukti bayar. Bukti disimpan PRIVAT karena bisa
     * memuat data rekening.
     */
    public static function proofDisk(): string
    {
        return (string) config('palugada.payment.proof_disk');
    }

    /**
     * Data pesanan yang dikirim ke halaman React.
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        return [
            'code' => $this->code,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'cancel_reason' => $this->cancelled_by?->label(),
            'rejection_reason' => $this->rejection_reason,
            'payment_method' => $this->payment_method?->label(),
            'proof_key' => $this->proofKey(),
            'total' => $this->total,
            'created_at' => $this->created_at?->toIso8601String(),
            'payment_due_at' => $this->payment_due_at->toIso8601String(),
            'proof_uploaded_at' => $this->proof_uploaded_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'items' => $this->items->map(fn (OrderItem $item): array => $item->only([
                'id', 'name', 'variant', 'masked_imei', 'price',
            ]))->all(),
        ];
    }

    /**
     * URL pesanan memakai kode, bukan id: /pesanan/PLG-261203-AB3XK.
     * Nomor urut pesanan tidak bisa ditebak dari URL.
     */
    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /**
     * MESIN PERUBAHAN STATUS. Semua tahap di atas lewat sini.
     *
     * Alur:
     *  1. Buka transaksi database.
     *  2. Baca ulang pesanan sambil MENGUNCI barisnya (lockForUpdate). Orang
     *     lain yang ingin mengubah pesanan yang sama harus menunggu.
     *  3. Kalau statusnya bukan $from (sudah diubah orang lain), batalkan → false.
     *  4. Jalankan $changes untuk mendapat kolom yang diubah. Kalau hasilnya
     *     null, batalkan → false.
     *  5. Simpan perubahan, lalu samakan objek ini dengan data terbaru → true.
     *
     * @param  OrderStatus  $from  Status yang WAJIB dimiliki pesanan sebelum diubah.
     * @param  Closure(self): (array<string, mixed>|null)  $changes  Mengembalikan kolom yang diubah, atau null untuk membatalkan.
     */
    private function transition(OrderStatus $from, Closure $changes): bool
    {
        return DB::transaction(function () use ($from, $changes): bool {
            $order = self::query()->lockForUpdate()->findOrFail($this->id);

            if ($order->status !== $from) {
                return false;
            }

            $update = $changes($order);

            if ($update === null) {
                return false;
            }

            $order->update($update);
            $this->setRawAttributes($order->getAttributes(), true);

            return true;
        });
    }

    /**
     * Ubah kolom semua unit (products) yang ada di pesanan ini.
     *
     * @param  array<string, mixed>  $values  Kolom yang diubah.
     * @param  UnitStatus|null  $onlyFrom  Kalau diisi, hanya unit dengan status ini yang diubah.
     */
    private function updateUnits(self $order, array $values, ?UnitStatus $onlyFrom = null): void
    {
        $productIds = $order->items()->whereNotNull('product_id')->pluck('product_id');

        Product::query()
            ->whereIn('id', $productIds)
            ->when($onlyFrom, fn (Builder $query) => $query->where('status', $onlyFrom))
            ->update($values);
    }
}
