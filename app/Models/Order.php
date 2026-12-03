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
 * One checkout by a buyer. Until it is collected or cancelled, its units are
 * kept for them.
 *
 * Every change of state goes through a method here, which locks the order and
 * checks the state it starts from, so two people acting at once cannot both
 * succeed.
 *
 * @property int $id
 * @property string $code
 * @property int $user_id
 * @property OrderStatus $status
 * @property int $total Whole rupiah.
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

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The staff member who accepted the payment.
     *
     * @return BelongsTo<User, $this>
     */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * A code the buyer can read out, dated by the store's own calendar.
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
     * The order keeping a unit off the shelf, if there is one.
     */
    public static function holding(Product $product): ?self
    {
        return self::query()
            ->whereIn('status', OrderStatus::holdingStock())
            ->whereHas('items', fn (Builder $items) => $items->where('product_id', $product->id))
            ->first();
    }

    /**
     * Attach the buyer's proof of payment for the cashier to check. Returns
     * false when the order no longer waits for one.
     */
    public function submitProof(PaymentMethod $method, string $path): bool
    {
        $previous = $this->payment_proof;

        $submitted = $this->transition(OrderStatus::PendingPayment, fn (): array => [
            'status' => OrderStatus::PaymentReview,
            'payment_method' => $method,
            'payment_proof' => $path,
            'proof_uploaded_at' => now(),
            'rejection_reason' => null,
        ]);

        // A rejected proof is replaced by the new one.
        if ($submitted && $previous !== null && $previous !== $path) {
            Storage::disk(self::proofDisk())->delete($previous);
        }

        return $submitted;
    }

    /**
     * The money arrived: the units are sold. The key names the proof the
     * cashier looked at, so a newer one is never accepted unseen.
     */
    public function approvePayment(User $staff, string $proofKey): bool
    {
        return $this->transition(OrderStatus::PaymentReview, function (self $order) use ($staff, $proofKey): ?array {
            if ($order->proofKey() !== $proofKey) {
                return null;
            }

            $this->updateUnits($order, ['status' => UnitStatus::Sold, 'is_featured' => false]);

            return ['status' => OrderStatus::Paid, 'paid_at' => now(), 'confirmed_by' => $staff->id];
        });
    }

    /**
     * The proof does not hold up. The buyer gets time to send another.
     */
    public function rejectPayment(string $reason, string $proofKey): bool
    {
        return $this->transition(OrderStatus::PaymentReview, function (self $order) use ($reason, $proofKey): ?array {
            if ($order->proofKey() !== $proofKey) {
                return null;
            }

            $retry = now()->addHours((int) config('palugada.orders.retry_hours'));

            return [
                'status' => OrderStatus::PendingPayment,
                'rejection_reason' => $reason,
                // Never shorter than what was left.
                'payment_due_at' => $order->payment_due_at->greaterThan($retry) ? $order->payment_due_at : $retry,
            ];
        });
    }

    /**
     * The buyer collected the units.
     */
    public function complete(): bool
    {
        return $this->transition(OrderStatus::Paid, fn (): array => [
            'status' => OrderStatus::Completed,
            'completed_at' => now(),
        ]);
    }

    /**
     * Cancel an order that still waits for payment and put its units back on
     * sale. Returns false when it can no longer be cancelled.
     */
    public function cancel(OrderCanceller $by): bool
    {
        return $this->transition(OrderStatus::PendingPayment, function (self $order) use ($by): array {
            $this->updateUnits($order, ['status' => UnitStatus::Available], UnitStatus::Booking);

            return ['status' => OrderStatus::Cancelled, 'cancelled_at' => now(), 'cancelled_by' => $by];
        });
    }

    /**
     * Cancel every order whose payment deadline has passed. One with a proof
     * waiting is left for the cashier to decide.
     */
    public static function cancelOverdue(): void
    {
        self::query()
            ->where('status', OrderStatus::PendingPayment)
            ->where('payment_due_at', '<=', now())
            ->get()
            ->each(fn (self $order) => $order->cancel(OrderCanceller::System));
    }

    /**
     * Identifies the current proof without revealing where it is stored.
     */
    public function proofKey(): ?string
    {
        return $this->payment_proof === null ? null : sha1($this->payment_proof);
    }

    public static function proofDisk(): string
    {
        return (string) config('palugada.payment.proof_disk');
    }

    /**
     * What the pages show about an order.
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

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /**
     * Move the order from one state to the next while its row is locked. The
     * callback returns the changes, or null to leave the order alone.
     *
     * @param  Closure(self): (array<string, mixed>|null)  $changes
     */
    private function transition(OrderStatus $from, Closure $changes): bool
    {
        return DB::transaction(function () use ($from, $changes): bool {
            $order = self::query()->lockForUpdate()->findOrFail($this->id);

            if ($order->status !== $from || ($update = $changes($order)) === null) {
                return false;
            }

            $order->update($update);
            $this->setRawAttributes($order->getAttributes(), true);

            return true;
        });
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function updateUnits(self $order, array $values, ?UnitStatus $onlyFrom = null): void
    {
        Product::query()
            ->whereIn('id', $order->items()->whereNotNull('product_id')->pluck('product_id'))
            ->when($onlyFrom, fn (Builder $query) => $query->where('status', $onlyFrom))
            ->update($values);
    }
}
