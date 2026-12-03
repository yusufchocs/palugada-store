<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\UnitStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

/**
 * An order holding one booked, featured unit.
 *
 * @param  Closure(): Order|null  $order
 * @return array{Order, Product}
 */
function payableOrder(?Closure $order = null): array
{
    $item = OrderItem::factory()
        ->for($order ? $order() : Order::factory()->create())
        ->create(['product_id' => Product::factory()->booking()->featured()]);

    return [$item->order, Product::findOrFail($item->product_id)];
}

/** An order whose proof waits for the cashier. */
function orderInReview(): array
{
    return payableOrder(fn (): Order => Order::factory()->inReview()->create());
}

function proof(string $name = 'bukti.webp'): UploadedFile
{
    return UploadedFile::fake()->create($name, 120, 'image/webp');
}

beforeEach(function () {
    Storage::fake(Order::proofDisk());
    Storage::fake(Product::imagesDisk());
});

it('stores the proof privately and puts the order up for review', function () {
    [$order, $product] = payableOrder();

    $this->actingAs($order->user)
        ->post(route('orders.payment.store', $order), ['method' => 'QRIS', 'proof' => proof()])
        ->assertSessionHasNoErrors();

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::PaymentReview)
        ->and($order->payment_method)->toBe(PaymentMethod::Qris)
        ->and($order->proof_uploaded_at)->not->toBeNull()
        ->and($product->refresh()->status)->toBe(UnitStatus::Booking)
        ->and(Order::proofDisk())->not->toBe(Product::imagesDisk());
    Storage::disk(Order::proofDisk())->assertExists($order->payment_proof);
    Storage::disk(Product::imagesDisk())->assertMissing($order->payment_proof);
});

it('rejects an unusable proof', function (array $input, string $field) {
    [$order] = payableOrder();

    $this->actingAs($order->user)
        ->post(route('orders.payment.store', $order), $input)
        ->assertSessionHasErrors($field);

    expect($order->refresh()->status)->toBe(OrderStatus::PendingPayment);
})->with([
    'no method' => [fn () => ['proof' => proof()], 'method'],
    'unknown method' => [fn () => ['method' => 'CASH', 'proof' => proof()], 'method'],
    'no file' => [['method' => 'QRIS'], 'proof'],
    'not a photo' => [fn () => ['method' => 'QRIS', 'proof' => UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf')], 'proof'],
    'svg' => [fn () => ['method' => 'QRIS', 'proof' => UploadedFile::fake()->create('bukti.svg', 5, 'image/svg+xml')], 'proof'],
]);

it('does not take a proof for someone else’s order', function () {
    [$order] = payableOrder();

    $this->actingAs(User::factory()->create())
        ->post(route('orders.payment.store', $order), ['method' => 'QRIS', 'proof' => proof()])
        ->assertNotFound();

    expect($order->refresh()->payment_proof)->toBeNull();
});

it('keeps only the first proof while the order is in review', function () {
    [$order] = orderInReview();
    $first = $order->payment_proof;

    $this->actingAs($order->user)
        ->post(route('orders.payment.store', $order), ['method' => 'QRIS', 'proof' => proof()]);

    expect($order->refresh()->payment_proof)->toBe($first)
        ->and(Storage::disk(Order::proofDisk())->allFiles())->toBe([]);
});

it('shows a proof to its buyer and to the staff only', function (string $viewer, int $status) {
    [$order] = orderInReview();
    Storage::disk(Order::proofDisk())->put($order->payment_proof, 'gambar');

    $user = match ($viewer) {
        'its buyer' => $order->user,
        'another buyer' => User::factory()->create(),
        'cashier' => User::factory()->cashier()->create(),
        'owner' => User::factory()->owner()->create(),
    };

    $this->actingAs($user)->get(route('orders.payment.show', $order))->assertStatus($status);
})->with([
    ['its buyer', 200],
    ['another buyer', 404],
    ['cashier', 200],
    ['owner', 200],
]);

it('asks a guest to sign in before showing a proof', function () {
    [$order] = orderInReview();

    $this->get(route('orders.payment.show', $order))->assertRedirect(route('login'));
});

it('sells the units once the cashier accepts the payment', function () {
    [$order, $product] = orderInReview();
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)
        ->patch(route('cashier.orders.approve', $order), ['proof_key' => $order->proofKey()]);

    expect($order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($order->confirmed_by)->toBe($cashier->id)
        ->and($order->paid_at)->not->toBeNull()
        ->and($product->refresh()->status)->toBe(UnitStatus::Sold)
        ->and($product->is_featured)->toBeFalse();
});

it('does not accept a proof the cashier has not seen', function (string $action) {
    [$order, $product] = orderInReview();

    $this->actingAs(User::factory()->cashier()->create())
        ->patch(route("cashier.orders.{$action}", $order), ['proof_key' => sha1('bukti-lama'), 'reason' => 'Salah.'])
        ->assertSessionHas('status', fn (string $message) => str_contains($message, 'sudah berubah'));

    expect($order->refresh()->status)->toBe(OrderStatus::PaymentReview)
        ->and($product->refresh()->status)->toBe(UnitStatus::Booking);
})->with(['approve', 'reject']);

it('cannot accept a payment that has no proof waiting', function () {
    [$order, $product] = payableOrder();

    $this->actingAs(User::factory()->cashier()->create())
        ->patch(route('cashier.orders.approve', $order), ['proof_key' => 'apa-saja']);

    expect($order->refresh()->status)->toBe(OrderStatus::PendingPayment)
        ->and($product->refresh()->status)->toBe(UnitStatus::Booking);
});

it('does not let a buyer accept or reject a payment or hand over units', function (string $action) {
    [$order] = orderInReview();

    $this->actingAs($order->user)
        ->patch(route("cashier.orders.{$action}", $order), ['proof_key' => $order->proofKey(), 'reason' => 'x'])
        ->assertForbidden();

    expect($order->refresh()->status)->toBe(OrderStatus::PaymentReview);
})->with(['approve', 'reject', 'complete']);

it('returns a rejected order to the buyer with the reason and time to retry', function () {
    $this->freezeSecond();
    [$order, $product] = payableOrder(fn (): Order => Order::factory()->inReview()->create([
        'payment_due_at' => now()->addMinutes(5),
    ]));

    $this->actingAs(User::factory()->cashier()->create())
        ->patch(route('cashier.orders.reject', $order), [
            'proof_key' => $order->proofKey(),
            'reason' => 'Uang belum masuk.',
        ]);

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::PendingPayment)
        ->and($order->rejection_reason)->toBe('Uang belum masuk.')
        ->and($order->payment_due_at->equalTo(now()->addHours(6)))->toBeTrue()
        ->and($product->refresh()->status)->toBe(UnitStatus::Booking);
});

it('never shortens the deadline when rejecting', function () {
    $this->freezeSecond();
    [$order] = orderInReview();
    $due = $order->payment_due_at;

    $order->rejectPayment('Foto buram.', (string) $order->proofKey());

    expect($order->refresh()->payment_due_at->equalTo($due))->toBeTrue();
});

it('needs a reason to reject a proof', function () {
    [$order] = orderInReview();

    $this->actingAs(User::factory()->cashier()->create())
        ->patch(route('cashier.orders.reject', $order), ['proof_key' => $order->proofKey()])
        ->assertSessionHasErrorsIn("reject-{$order->id}", ['reason']);

    expect($order->refresh()->status)->toBe(OrderStatus::PaymentReview);
});

it('replaces a rejected proof with the new one', function () {
    [$order] = orderInReview();
    $old = $order->payment_proof;
    Storage::disk(Order::proofDisk())->put($old, 'gambar lama');
    $order->rejectPayment('Foto buram.', (string) $order->proofKey());

    $this->actingAs($order->user)
        ->post(route('orders.payment.store', $order), ['method' => 'TRANSFER', 'proof' => proof()]);

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::PaymentReview)
        ->and($order->rejection_reason)->toBeNull()
        ->and($order->payment_proof)->not->toBe($old);
    Storage::disk(Order::proofDisk())->assertMissing($old);
});

it('does not cancel an order while its proof waits for the cashier', function () {
    [$order, $product] = orderInReview();

    $this->travelTo($order->payment_due_at->addDay());
    $this->actingAs($order->user)->patch(route('orders.cancel', $order));
    $this->actingAs(User::factory()->cashier()->create())->patch(route('cashier.orders.cancel', $order));

    expect($order->refresh()->status)->toBe(OrderStatus::PaymentReview)
        ->and($product->refresh()->status)->toBe(UnitStatus::Booking);
});

it('completes a paid order when the units are collected, and only a paid one', function () {
    [$order] = orderInReview();
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)->patch(route('cashier.orders.complete', $order));
    expect($order->refresh()->status)->toBe(OrderStatus::PaymentReview);

    $order->approvePayment($cashier, (string) $order->proofKey());
    $this->actingAs($cashier)->patch(route('cashier.orders.complete', $order));

    expect($order->refresh()->status)->toBe(OrderStatus::Completed)
        ->and($order->completed_at)->not->toBeNull();
});

it('keeps a paid unit locked until it is collected', function () {
    [$order, $product] = orderInReview();
    $owner = User::factory()->owner()->create();
    $order->approvePayment($owner, (string) $order->proofKey());

    $this->actingAs($owner)->patch(route('admin.products.status', $product->id), ['status' => 'AVAILABLE']);
    expect($product->refresh()->status)->toBe(UnitStatus::Sold);

    // After collection the unit is an ordinary sold one again.
    $order->complete();
    $this->actingAs($owner)->patch(route('admin.products.status', $product->id), ['status' => 'AVAILABLE']);
    expect($product->refresh()->status)->toBe(UnitStatus::Available);
});

it('counts a proof in review towards the unpaid order limit', function () {
    $buyer = User::factory()->create();
    Order::factory()->count(3)->inReview()->for($buyer)->create();
    $product = Product::factory()->create(['price' => 3_000_000]);
    $buyer->cart()->attach($product);

    $this->actingAs($buyer)->post(route('checkout.store'), ['total' => 3_000_000])
        ->assertSessionHasErrors('cart');
});

it('sorts the cashier desk by what needs doing', function () {
    [$review] = orderInReview();
    [$waiting] = payableOrder();
    [$paid] = orderInReview();
    $cashier = User::factory()->cashier()->create();
    $paid->approvePayment($cashier, (string) $paid->proofKey());

    $this->actingAs($cashier)->get(route('cashier.dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('review.0.code', $review->code)
            ->where('review.0.proof_key', $review->proofKey())
            ->missing('review.0.payment_proof')
            ->where('pending.0.code', $waiting->code)
            ->where('ready.0.code', $paid->code)
            ->where('ready.0.confirmed_by', $cashier->name)
            ->has('history', 0)
        );
});

it('marks example payment details until the store sets its own', function () {
    [$order] = payableOrder();
    config(['palugada.payment.banks' => [], 'palugada.payment.qris_image' => null]);

    $this->actingAs($order->user)->get(route('orders.show', $order))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('payment.bank_is_example', true)
            ->where('payment.qris_is_example', true)
            ->has('payment.banks', 1)
            ->where('payment.banks.0.account_number', '0000000000')
        );

    config([
        'palugada.payment.banks' => [
            ['name' => 'Bank Toko', 'account_number' => '1234567890', 'account_name' => 'Toko Palugada'],
        ],
        'palugada.payment.qris_image' => 'images/qris.png',
    ]);

    $this->actingAs($order->user)->get(route('orders.show', $order))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('payment.bank_is_example', false)
            ->where('payment.qris_is_example', false)
            ->has('payment.banks', 1)
            ->where('payment.banks.0.account_number', '1234567890')
        );
});

it('lists every bank account the store has filled in completely', function () {
    [$order] = payableOrder();
    config(['palugada.payment.banks' => [
        ['name' => 'BCA', 'account_number' => '1111111111', 'account_name' => 'Toko Palugada'],
        ['name' => 'BRI', 'account_number' => '', 'account_name' => 'Toko Palugada'],
        ['name' => 'Mandiri', 'account_number' => '3333333333', 'account_name' => 'Toko Palugada'],
    ]]);

    $this->actingAs($order->user)->get(route('orders.show', $order))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('payment.bank_is_example', false)
            ->has('payment.banks', 2)
            ->where('payment.banks.0.name', 'BCA')
            ->where('payment.banks.1.name', 'Mandiri')
        );
});
