<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\UnitStatus;
use Carbon\CarbonInterface;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A booking for exactly one physical unit.
 *
 * @property int $id
 * @property string $order_code
 * @property int $user_id
 * @property int $product_id
 * @property OrderType $fulfillment_method
 * @property string|null $pickup_verification_code
 * @property string|null $shipping_tracking_number
 * @property string $recipient_name
 * @property string $recipient_phone
 * @property string|null $delivery_address
 * @property string $amount
 * @property OrderStatus $payment_status
 * @property string|null $payment_method
 * @property string|null $midtrans_snap_token
 * @property string|null $midtrans_transaction_id
 * @property Carbon|null $booking_verified_at
 * @property int|null $verified_by_admin
 * @property bool $wa_confirmed
 * @property Carbon|null $warranty_valid_until
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'order_code',
    'user_id',
    'product_id',
    'fulfillment_method',
    'pickup_verification_code',
    'shipping_tracking_number',
    'recipient_name',
    'recipient_phone',
    'delivery_address',
    'amount',
    'payment_status',
    'payment_method',
    'midtrans_snap_token',
    'midtrans_transaction_id',
    'booking_verified_at',
    'verified_by_admin',
    'wa_confirmed',
    'warranty_valid_until',
])]
#[Hidden(['midtrans_snap_token'])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * Accessors appended to the model's array and JSON form.
     *
     * @var list<string>
     */
    protected $appends = ['order_number', 'total_amount', 'order_type', 'status', 'expires_at'];

    /**
     * Default attribute values mirroring the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'wa_confirmed' => false,
        'payment_status' => 'PENDING',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'fulfillment_method' => OrderType::class,
            'wa_confirmed' => 'boolean',
            'payment_status' => OrderStatus::class,
            'booking_verified_at' => 'datetime',
            'warranty_valid_until' => 'date:Y-m-d',
        ];
    }

    /**
     * Legacy alias for order_code.
     *
     * @return Attribute<string, string>
     */
    protected function orderNumber(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->order_code ?? '',
            set: fn (string $value): array => ['order_code' => $value],
        );
    }

    /**
     * Legacy alias for amount.
     *
     * @return Attribute<string, mixed>
     */
    protected function totalAmount(): Attribute
    {
        return Attribute::make(
            get: fn (): string => (string) ($this->amount ?? '0'),
            set: fn ($value): array => ['amount' => $value],
        );
    }

    /**
     * Legacy alias for fulfillment_method.
     *
     * A caller that selected only a few columns (the dashboard's fulfillment
     * queue, say) may never have loaded "fulfillment_method" at all, so this
     * must not assume the cast attribute is present.
     *
     * @return Attribute<OrderType, mixed>
     */
    protected function orderType(): Attribute
    {
        return Attribute::make(
            get: fn (): OrderType => $this->fulfillment_method ?? OrderType::StorePickup,
            set: fn ($value): array => [
                'fulfillment_method' => $value instanceof OrderType ? $value : (
                    in_array($value, ['shipping', 'DELIVERY', OrderType::Delivery], true)
                        ? OrderType::Delivery
                        : OrderType::StorePickup
                ),
            ],
        );
    }

    /**
     * Legacy alias for payment_status.
     *
     * Same reasoning as orderType(): a partial column select may never have
     * loaded "payment_status".
     *
     * @return Attribute<OrderStatus, mixed>
     */
    protected function status(): Attribute
    {
        return Attribute::make(
            get: fn (): OrderStatus => $this->payment_status ?? OrderStatus::Pending,
            set: fn ($value): array => [
                'payment_status' => $value instanceof OrderStatus ? $value : (
                    strtoupper((string) $value) === 'UNPAID' ? OrderStatus::Pending : (
                        strtoupper((string) $value) === 'PAID_BOOKED' ? OrderStatus::Paid : (
                            OrderStatus::tryFrom(strtoupper((string) $value)) ?? OrderStatus::Pending
                        )
                    )
                ),
            ],
        );
    }

    /**
     * Legacy alias for shipping_address, built from the real recipient_name /
     * recipient_phone / delivery_address columns. No fabricated placeholder
     * data: a store pickup order simply has no address to show.
     *
     * @return Attribute<array<string, mixed>|null, mixed>
     */
    protected function shippingAddress(): Attribute
    {
        return Attribute::make(
            get: function (): ?array {
                if ($this->fulfillment_method !== OrderType::Delivery) {
                    return null;
                }

                return [
                    'recipient_name' => $this->recipient_name,
                    'phone' => $this->recipient_phone,
                    'address' => $this->delivery_address ?? '',
                ];
            },
            set: fn ($value): array => [
                'recipient_name' => is_array($value) ? ($value['recipient_name'] ?? null) : null,
                'recipient_phone' => is_array($value) ? ($value['phone'] ?? null) : null,
                'delivery_address' => is_array($value) ? ($value['address'] ?? null) : null,
            ],
        );
    }

    /**
     * Legacy alias for expires_at: the hold deadline for an unpaid order.
     *
     * @return Attribute<CarbonInterface, mixed>
     */
    protected function expiresAt(): Attribute
    {
        return Attribute::make(
            get: function (): CarbonInterface {
                $holdMinutes = (int) config('palugada.orders.hold_minutes', 15);

                return ($this->created_at ?? now())->addMinutes($holdMinutes);
            },
        );
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * The admin who verified handover or shipping.
     *
     * @return BelongsTo<Admin, $this>
     */
    public function verifiedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'verified_by_admin');
    }

    /**
     * Orders that still hold their unit out of the catalog.
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    #[Scope]
    protected function holdingUnit(Builder $query): Builder
    {
        return $query->whereIn('payment_status', [OrderStatus::Pending, OrderStatus::Paid]);
    }

    /**
     * Paid bookings still waiting for handover or shipment.
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    #[Scope]
    protected function awaitingFulfillment(Builder $query): Builder
    {
        return $query->where('payment_status', OrderStatus::Paid)
            ->where('wa_confirmed', false);
    }

    /**
     * Pending orders whose hold window has elapsed.
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    #[Scope]
    protected function holdExpired(Builder $query): Builder
    {
        $holdMinutes = (int) config('palugada.orders.hold_minutes', 15);

        return $query->where('payment_status', OrderStatus::Pending)
            ->where(function (Builder $q) use ($holdMinutes) {
                $q->where(function (Builder $sub) use ($holdMinutes) {
                    $sub->whereNull('booking_verified_at')
                        ->where('created_at', '<=', now()->subMinutes($holdMinutes));
                })->orWhere(function (Builder $sub) {
                    $sub->whereNotNull('booking_verified_at')
                        ->where('booking_verified_at', '<=', now());
                });
            });
    }

    /**
     * Determine whether an unpaid order has outlived its hold window.
     */
    public function holdHasLapsed(): bool
    {
        return $this->payment_status === OrderStatus::Pending && $this->expires_at->isPast();
    }

    /**
     * Record a successful payment and keep the unit booked for this buyer.
     *
     * Returns false when the money arrived after the hold was released and
     * the unit has since gone to someone else; the payment details are still
     * stored so the store can refund it.
     */
    public function markPaid(?string $paymentMethod, ?string $transactionId): bool
    {
        $paid = DB::transaction(function () use ($paymentMethod, $transactionId): bool {
            $order = static::query()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($order->payment_status === OrderStatus::Paid) {
                return true;
            }

            $product = Product::query()->whereKey($order->product_id)->lockForUpdate()->first();
            $payment = ['payment_method' => $paymentMethod, 'midtrans_transaction_id' => $transactionId];

            $unitStillOurs = $order->payment_status === OrderStatus::Pending
                || $product?->status === UnitStatus::Available;

            if (! $unitStillOurs) {
                $order->update($payment);

                return false;
            }

            $order->update([...$payment, 'payment_status' => OrderStatus::Paid]);
            $product?->update(['status' => UnitStatus::Booking]);

            return true;
        });

        $this->refresh();

        return $paid;
    }

    /**
     * Close an unpaid order and hand its unit back to the catalog. Does
     * nothing, and returns false, once the order is no longer pending.
     */
    public function release(OrderStatus $status): bool
    {
        $released = DB::transaction(function () use ($status): bool {
            $order = static::query()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($order->payment_status !== OrderStatus::Pending) {
                return false;
            }

            $order->update(['payment_status' => $status, 'booking_verified_at' => null]);

            // Only hand the unit back if this order still owns the hold; an
            // admin may have sold or archived it since.
            $product = Product::query()->whereKey($order->product_id)->lockForUpdate()->first();

            if ($product?->status === UnitStatus::Booking) {
                $product->update(['status' => UnitStatus::Available]);
            }

            return true;
        });

        $this->refresh();

        return $released;
    }

    /**
     * Build an order code that is not yet taken.
     */
    public static function generateOrderCode(): string
    {
        do {
            $code = 'ORD-'.Str::upper(Str::random(8));
        } while (static::query()->where('order_code', $code)->exists());

        return $code;
    }

    /**
     * Build a pickup verification code that is not yet taken, for the buyer
     * to present in store and the admin to check against at handover.
     */
    public static function generatePickupCode(): string
    {
        do {
            $code = 'BOOK-'.random_int(1000, 9999);
        } while (static::query()->where('pickup_verification_code', $code)->exists());

        return $code;
    }

    /**
     * Pre-filled WhatsApp confirmation link. The buyer is required to confirm
     * pickup or delivery through the store's number.
     */
    public function whatsappConfirmationUrl(): string
    {
        $product = $this->product;

        $lines = [
            'Halo Admin '.config('palugada.store.name').', saya telah menyelesaikan pembayaran booking di web.',
            'No Pesanan: '.$this->order_code,
            'Unit: '.$product->name.' (IMEI: '.$product->imei.')',
            'Metode: '.$this->fulfillment_method->label(),
        ];

        if ($this->fulfillment_method === OrderType::StorePickup) {
            $lines[] = 'Kode Booking: '.($this->pickup_verification_code ?? '-');
            $lines[] = 'Mohon dikonfirmasi jadwal pengambilan unit dan ketersediaan staf toko. Terima kasih!';
        } else {
            $lines[] = 'Penerima: '.$this->recipient_name;
            $lines[] = 'Alamat: '.($this->delivery_address ?? '-');
            $lines[] = 'Mohon konfirmasi kelengkapan data pengiriman dan estimasi pengiriman. Terima kasih!';
        }

        return 'https://wa.me/'.config('palugada.store.whatsapp')
            .'?text='.rawurlencode(implode("\n", $lines));
    }

    /**
     * Determine whether the 30 day store warranty is still in force.
     */
    public function isUnderWarranty(): bool
    {
        return $this->warranty_valid_until !== null
            && $this->warranty_valid_until->endOfDay()->isFuture();
    }
}
